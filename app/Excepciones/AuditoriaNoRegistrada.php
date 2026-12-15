<?php

namespace App\Excepciones;

use RuntimeException;
use Throwable;

/**
 * Se lanza cuando no se pudo guardar un registro de auditoría (FR-032).
 *
 * El mensaje es genérico a propósito: nunca incluye datos personales ni de menores.
 * La causa original se conserva en $previous solo para depurar en local.
 */
class AuditoriaNoRegistrada extends RuntimeException
{
    public function __construct(?Throwable $previous = null)
    {
        parent::__construct('No se pudo registrar la acción en la auditoría.', 0, $previous);
    }
}
