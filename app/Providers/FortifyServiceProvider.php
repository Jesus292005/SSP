<?php

namespace App\Providers;

use App\Acciones\IniciarSesion;
use App\Http\Respuestas\RespuestaCorreoDeVerificacionReenviado;
use App\Http\Respuestas\RespuestaEnlaceDeRecuperacion;
use App\Http\Respuestas\RespuestaInicioDeSesion;
use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Contracts\EmailVerificationNotificationSentResponse;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\LoginResponse;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse;
use Laravel\Fortify\Fortify;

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
        Fortify::loginView(fn () => view('acceso.iniciar-sesion'));
        Fortify::verifyEmailView(fn () => view('acceso.verificar-correo'));
        Fortify::requestPasswordResetLinkView(fn () => view('acceso.recuperar-contrasena'));

        Fortify::authenticateUsing(fn (Request $request) => app(IniciarSesion::class)->ejecutar(
            (string) $request->input('email'),
            (string) $request->input('password'),
        ));
    }
}
