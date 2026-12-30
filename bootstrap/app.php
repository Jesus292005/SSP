<?php

use App\Enums\TipoAviso;
use App\Excepciones\AuditoriaNoRegistrada;
use App\Excepciones\GoogleNoDisponible;
use App\Listeners\MarcarSesionPrevia;
use App\Models\User;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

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

        // Sin sesión se llega a "Iniciar sesión" (002, FR-011). Si el navegador trae la cookie
        // sesion_previa, la persona tuvo sesión y la perdió por inactividad: se le avisa y se
        // borra la cookie para no repetir el aviso (FR-007; research §8).
        $middleware->redirectGuestsTo(function (Request $request): string {
            if ($request->cookies->has(MarcarSesionPrevia::COOKIE)) {
                Cookie::queue(Cookie::forget(MarcarSesionPrevia::COOKIE));
                $request->session()->flash('aviso', [
                    'tipo' => TipoAviso::Informativo->value,
                    'titulo' => 'Tu sesión venció por inactividad',
                    'texto' => 'Vuelve a iniciar sesión para continuar.',
                ]);
            }

            return route('login');
        });
        $middleware->redirectUsersTo(function (Request $request): string {
            $usuario = $request->user();

            return $usuario instanceof User ? route($usuario->rutaInicio()) : route('raiz');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Las contraseñas no regresan al formulario con old(). Laravel ya excluye password y
        // password_confirmation; se agrega la contraseña actual de la 002.
        $exceptions->dontFlash(['contrasena_actual']);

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

        // Un correo que no se pudo enviar: el mensaje del servidor de correo puede traer la
        // dirección, así que solo se registra un texto fijo y el tipo de la falla.
        $exceptions->report(function (TransportExceptionInterface $error): false {
            Log::error('No se pudo enviar un correo.', ['causa' => $error::class]);

            return false;
        });

        // La respuesta de Google puede traer códigos o correos en el mensaje (004, research §10).
        $exceptions->report(function (GoogleNoDisponible $error): false {
            Log::error('No se pudo continuar con Google.', [
                'causa' => $error->getPrevious() !== null ? $error->getPrevious()::class : null,
            ]);

            return false;
        });

        // Si falla el envío de un correo que Fortify manda desde su controlador. "Recupera tu
        // contraseña" responde igual que siempre: un error solo con los correos registrados
        // revelaría cuáles existen (research §5).
        $exceptions->render(function (TransportExceptionInterface $error, Request $request) {
            if ($request->routeIs('password.email')) {
                return back()->withInput($request->only('email'))->with('enlace_enviado', true);
            }

            // Correos 2, 3 y 10 que pide la administradora (003, research §6): la acción ya revirtió
            // todo, así que se regresa con lo escrito y un aviso de error. Al invitar se vuelve a
            // abrir la ventana "Invitar staff".
            if ($request->routeIs('administracion.staff.*', 'administracion.suplencias.*')) {
                return back()->withInput()->with('abrir_invitar', $request->routeIs('administracion.staff.invitar'))->with('aviso', [
                    'tipo' => TipoAviso::Error->value,
                    'titulo' => 'No pudimos enviar el correo',
                    'texto' => 'No se guardó ningún cambio; inténtalo de nuevo.',
                ]);
            }

            // "Reenviar correo": aviso de error en "Revisa tu correo" o "Mi cuenta" en lugar de la página 500.
            if ($request->routeIs('verification.send', 'familias.mi-cuenta.correo.reenviar', 'familias.mi-cuenta.crear-contrasena')) {
                return back()->with('aviso', [
                    'tipo' => TipoAviso::Error->value,
                    'titulo' => 'No pudimos enviarte el correo',
                    'texto' => 'Inténtalo de nuevo en unos minutos.',
                ]);
            }

            return null;
        });

        // Aviso genérico y sin datos personales (contracts/rutas.md, "Excepción de auditoría").
        $exceptions->render(function (AuditoriaNoRegistrada $error, Request $request) {
            $titulo = 'No se pudo guardar';
            $texto = 'Ocurrió un error y no se guardó ningún cambio. Inténtalo de nuevo.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $texto], 500);
            }

            // Al regresar de Google, "atrás" sería la página de Google (004).
            $regreso = $request->routeIs('google.regreso') ? redirect()->route('login') : back();

            return $regreso->with('aviso', [
                'tipo' => TipoAviso::Error->value,
                'titulo' => $titulo,
                'texto' => $texto,
            ]);
        });
    })->create();
