<?php

namespace App\Excepciones;

use App\Enums\MotivoDeRechazoConGoogle;
use RuntimeException;

/**
 * Google confirmó la identidad, pero el sistema no permite entrar, registrar o activar (004,
 * research §4). GoogleController regresa a la pantalla de origen con el mensaje del motivo.
 */
class EntradaConGoogleRechazada extends RuntimeException
{
    public function __construct(public readonly MotivoDeRechazoConGoogle $motivo)
    {
        parent::__construct('No se permitió continuar con Google.');
    }
}
