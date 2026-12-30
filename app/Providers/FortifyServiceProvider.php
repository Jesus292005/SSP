<?php

namespace App\Providers;

use App\Acciones\IniciarSesion;
use App\Excepciones\CuentaDesactivada;
use App\Http\Respuestas\RespuestaCorreoDeVerificacionReenviado;
use App\Http\Respuestas\RespuestaEnlaceDeRecuperacion;
use App\Http\Respuestas\RespuestaInicioDeSesion;
use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\EmailVerificationNotificationSentResponse;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\LoginResponse;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\Http\Requests\LoginRequest;

/**
 * Configura la parte del acceso que atiende Fortify (specs/002-acceso-y-cuentas/research.md §1):
 * iniciar sesión, pedir el enlace de recuperación y "Revisa tu correo".
 *
 * Fortify no registra sus rutas: las direcciones en español se declaran en routes/web.php
 * (research §2). El límite de intentos de inicio de sesión lo da su LoginRateLimiter
 * (config/fortify.php, research §7).
 */
class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        Fortify::ignoreRoutes();

        $this->app->singleton(LoginResponse::class, RespuestaInicioDeSesion::class);
        $this->app->singleton(EmailVerificationNotificationSentResponse::class, RespuestaCorreoDeVerificacionReenviado::class);

        // La misma respuesta exista o no el correo (research §5).
        $this->app->singleton(SuccessfulPasswordResetLinkRequestResponse::class, RespuestaEnlaceDeRecuperacion::class);
        $this->app->singleton(FailedPasswordResetLinkRequestResponse::class, RespuestaEnlaceDeRecuperacion::class);
    }

    public function boot(): void
    {
        // Sin "Recordarme" (FR-005): Fortify crea la cookie de larga duración si la petición
        // trae remember=1, aunque el formulario no tenga la casilla, y esa cookie se saltaría
        // el vencimiento de 60 minutos. Se anula antes de que el controlador corra su pipeline.
        $this->app->afterResolving(LoginRequest::class, function (LoginRequest $request): void {
            $request->merge(['remember' => false]);
        });

        Fortify::loginView(fn () => view('acceso.iniciar-sesion'));
        Fortify::verifyEmailView(fn () => view('acceso.verificar-correo'));
        Fortify::requestPasswordResetLinkView(fn () => view('acceso.recuperar-contrasena'));

        // Una cuenta de staff desactivada (003, research §3) recibe su propio mensaje sobre el correo.
        // No cuenta en el límite de intentos: la contraseña fue correcta.
        Fortify::authenticateUsing(function (Request $request) {
            try {
                return app(IniciarSesion::class)->ejecutar(
                    (string) $request->input('email'),
                    (string) $request->input('password'),
                );
            } catch (CuentaDesactivada) {
                throw ValidationException::withMessages(['email' => __('auth.desactivada')]);
            }
        });
    }
}
