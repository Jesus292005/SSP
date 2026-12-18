<?php

namespace App\Excepciones;

use RuntimeException;

/**
 * Se lanza al intentar crear una segunda administradora: el sistema solo admite una (002, FR-030).
 * La captura el comando administradora:crear; no llega a HTTP.
 */
class AdministradoraYaExiste extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Ya existe una cuenta de administradora. El sistema solo admite una.');
    }
}
