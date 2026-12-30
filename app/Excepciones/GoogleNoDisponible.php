<?php

namespace App\Excepciones;

use RuntimeException;
use Throwable;

/**
 * No se pudo leer la respuesta de Google (004, research §10). El mensaje de la causa puede traer
 * códigos o correos: bootstrap/app.php registra solo su clase.
 */
class GoogleNoDisponible extends RuntimeException
{
    public function __construct(?Throwable $causa = null)
    {
        parent::__construct('Google no respondió como se esperaba.', 0, $causa);
    }
}
