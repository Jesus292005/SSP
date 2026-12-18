<?php

namespace App\Excepciones;

use RuntimeException;

/**
 * Una persona de staff con la cuenta desactivada escribió su contraseña correcta (003, research §3).
 * La lanza IniciarSesion después de registrar sesion.fallida, y el closure de
 * Fortify::authenticateUsing la convierte en el mensaje auth.desactivada sobre el correo.
 */
class CuentaDesactivada extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('La cuenta está desactivada.');
    }
}
