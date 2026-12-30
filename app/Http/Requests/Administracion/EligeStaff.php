<?php

namespace App\Http\Requests\Administracion;

use App\Enums\EstadoCuentaStaff;
use App\Enums\Rol;
use Illuminate\Validation\Rule;

/**
 * Casillas "Staff asignado" (007, FR-017): solo cuentas de staff activas o con la invitación sin
 * aceptar. Las usan EventoRequest y AsignarStaffRequest.
 */
trait EligeStaff
{
    /**
     * @return array<string, array<mixed>>
     */
    protected function reglasDelStaff(): array
    {
        return [
            'staff' => ['nullable', 'array'],
            'staff.*' => ['integer', Rule::exists('users', 'id')
                ->where('rol', Rol::Staff->value)
                ->whereIn('estado_staff', [EstadoCuentaStaff::Activa->value, EstadoCuentaStaff::InvitacionEnviada->value])],
        ];
    }

    /**
     * Cuentas marcadas. Sin ninguna, el evento queda sin staff.
     *
     * @return list<int>
     */
    public function staffElegido(): array
    {
        return array_values(array_map(intval(...), $this->validated('staff') ?? []));
    }
}
