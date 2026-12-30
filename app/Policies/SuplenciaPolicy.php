<?php

namespace App\Policies;

use App\Enums\EstadoSuplencia;
use App\Enums\RolEfectivo;
use App\Models\Suplencia;
use App\Models\User;

/**
 * Autorización de las suplencias (003, research §9). Solo la administradora quita una suplencia,
 * y solo si está programada o vigente: una vencida o revocada ya no da permisos.
 */
class SuplenciaPolicy
{
    public function quitar(User $usuario, Suplencia $suplencia): bool
    {
        return $usuario->rolEfectivo() === RolEfectivo::Administradora
            && in_array($suplencia->estado(), [EstadoSuplencia::Programada, EstadoSuplencia::Vigente], true);
    }
}
