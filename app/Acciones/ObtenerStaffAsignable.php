<?php

namespace App\Acciones;

use App\Enums\EstadoCuentaStaff;
use App\Enums\Rol;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/**
 * Cuentas que se pueden asignar a un evento, por apellido: activas o con la invitación sin aceptar
 * (007, FR-017). La usan el formulario del evento y "Asignar staff".
 */
class ObtenerStaffAsignable
{
    /**
     * @return Collection<int, User>
     */
    public function ejecutar(): Collection
    {
        return User::query()
            ->where('rol', Rol::Staff)
            ->whereIn('estado_staff', [EstadoCuentaStaff::Activa, EstadoCuentaStaff::InvitacionEnviada])
            ->orderBy('apellido_paterno')
            ->orderBy('apellido_materno')
            ->orderBy('nombre')
            ->get();
    }
}
