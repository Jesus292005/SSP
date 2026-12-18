<?php

use Laravel\Fortify\Features;

/*
| Fortify solo atiende parte del acceso (specs/002-acceso-y-cuentas/research.md §1):
| iniciar sesión, pedir el enlace de recuperación y "Revisa tu correo". Sus rutas no se
| registran (Fortify::ignoreRoutes() en FortifyServiceProvider); las direcciones en español
| se declaran en routes/web.php.
*/
return [

    'guard' => 'web',

    'passwords' => 'users',

    'username' => 'email',

    'email' => 'email',

    // Los correos se comparan y se guardan en minúsculas (FR-014).
    'lowercase_usernames' => true,

    // Destino de las redirecciones "intended" de Fortify. La raíz manda a la página
    // inicial del rol de cada persona (InicioController::raiz).
    'home' => '/',

    // A dónde va un padre ya verificado que abre "Revisa tu correo" o "Reenviar correo".
    // Solo los padres llegan a esas rutas (Gate verificar-correo-propio).
    'redirects' => [
        'email-verification' => '/familias',
    ],

    'prefix' => '',

    'domain' => null,

    'middleware' => ['web'],

    /*
    | En null a propósito (research §7): así Fortify conserva en su pipeline el paso
    | EnsureLoginIsNotThrottled, con su LoginRateLimiter de 5 intentos fallidos por minuto
    | por correo e IP (FR-003). Con un nombre, Fortify esperaría el middleware
    | throttle:login en sus propias rutas, que aquí no existen.
    */
    'limiters' => [
        'login' => null,
    ],

    'views' => true,

    'features' => [
        Features::resetPasswords(),
        Features::emailVerification(),
    ],

];
