<?php

namespace App\Excepciones;

use LogicException;

/**
 * Se lanza al intentar actualizar o borrar un registro de auditoría (FR-035).
 * Es un error de programación: la auditoría solo admite inserciones.
 */
class RegistroAuditoriaInmutable extends LogicException
{
    public function __construct()
    {
        parent::__construct('Los registros de auditoría no se pueden modificar ni borrar.');
    }
}
