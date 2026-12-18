<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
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
    }

    public function boot(): void
    {
        //
    }
}
