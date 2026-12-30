<?php

namespace App\Policies;

use App\Enums\RolEfectivo;
use App\Models\User;

/**
 * Autorización de la auditoría (016, FR-001). Solo la administradora: la suplente pasa el Gate
 * acceder-como-rol, pero no esta Policy.
 */
class RegistroAuditoriaPolicy
{
    public function verLista(User $usuario): bool
    {
        return $usuario->rolEfectivo() === RolEfectivo::Administradora;
    }
}
