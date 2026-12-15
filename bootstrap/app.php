<?php

use App\Enums\TipoAviso;
use App\Excepciones\AuditoriaNoRegistrada;
use App\Models\User;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            // Catálogo de componentes: solo en local, con o sin modo demo (FR-030).
            if (app()->environment('local')) {
                Route::middleware('web')->group(base_path('routes/desarrollo.php'));
            }
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Los proxies de confianza se configuran en AppServiceProvider (config('app.proxies_de_confianza')).

        // Sin sesión se llega a la entrada del sistema (FR-053); con sesión, la entrada
        // manda a la página del rol.
        $middleware->redirectGuestsTo(fn () => route('entrada'));
        $middleware->redirectUsersTo(function (Request $request): string {
            $usuario = $request->user();

            return $usuario instanceof User ? route($usuario->rol->rutaInicio()) : route('raiz');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // La causa original (p. ej. una QueryException) puede traer en su mensaje los valores
        // que se intentaban guardar, que pueden ser datos de menores. Por eso solo se registra
        // un texto fijo y el tipo de la causa, nunca su mensaje.
        $exceptions->report(function (AuditoriaNoRegistrada $error): false {
            Log::error('No se pudo registrar una acción en la auditoría.', [
                'causa' => $error->getPrevious() !== null ? $error->getPrevious()::class : null,
            ]);

            return false;
        });

        // Aviso genérico y sin datos personales (contracts/rutas.md, "Excepción de auditoría").
        $exceptions->render(function (AuditoriaNoRegistrada $error, Request $request) {
            $titulo = 'No se pudo guardar';
            $texto = 'Ocurrió un error y no se guardó ningún cambio. Inténtalo de nuevo.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $texto], 500);
            }

            return back()->with('aviso', [
                'tipo' => TipoAviso::Error->value,
                'titulo' => $titulo,
                'texto' => $texto,
            ]);
        });
    })->create();
