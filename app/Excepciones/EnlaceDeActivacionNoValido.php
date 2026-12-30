<?php

namespace App\Excepciones;

use RuntimeException;

/**
 * La invitación ya no sirve al momento de activar: se usó, venció, se reemplazó o se canceló
 * mientras la persona llenaba el formulario (003, research §5). ActivarCuentaController la
 * convierte en la vista "Este enlace ya no es válido".
 */
class EnlaceDeActivacionNoValido extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('La invitación ya no es válida.');
    }
}
