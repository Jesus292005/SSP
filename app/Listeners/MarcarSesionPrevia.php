<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Cookie;

/**
 * Guarda la cookie "sesion_previa" al iniciar sesión y la borra al cerrarla (research §8).
 *
 * Laravel no distingue a quien nunca tuvo sesión de quien la perdió por inactividad. Con esta
 * cookie, quien vuelve sin sesión ve el aviso "Tu sesión venció por inactividad" (FR-007).
 * Solo vale "1": no lleva ningún dato personal. Dura más que la sesión para seguir ahí cuando
 * la sesión ya venció.
 */
class MarcarSesionPrevia
{
    public const COOKIE = 'sesion_previa';

    private const DURACION_EN_MINUTOS = 60 * 24 * 7;

    public function handleLogin(Login $evento): void
    {
        Cookie::queue(Cookie::make(
            self::COOKIE,
            '1',
            self::DURACION_EN_MINUTOS,
            secure: (bool) config('session.secure'),
            httpOnly: true,
            sameSite: 'lax',
        ));
    }

    public function handleLogout(Logout $evento): void
    {
        Cookie::queue(Cookie::forget(self::COOKIE));
    }
}
