<?php

namespace App\Acciones;

use App\Enums\EstadoCuentaStaff;
use App\Enums\Rol;
use App\Models\Evento;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Deja asignadas a un evento las cuentas elegidas y audita cada alta y cada baja (007, FR-017 a
 * FR-019; research §4 y §5). No envía correos: devuelve las altas para que decida quien la llama.
 *
 * Quien la llama ya bloqueó el evento y revisó su estado. Solo compara cuentas activas e invitadas:
 * una cuenta desactivada que se conserva en un evento en curso no aparece en el formulario y guardar
 * no la quita.
 */
class SincronizarStaffDelEvento
{
    public function __construct(private RegistrarEnAuditoria $registrarEnAuditoria) {}

    /**
     * @param  list<int>  $elegidas  Identificadores de las cuentas que deben quedar asignadas.
     * @return Collection<int, User> Las cuentas que se agregaron.
     */
    public function ejecutar(User $usuario, Evento $evento, array $elegidas): Collection
    {
        return DB::transaction(function () use ($usuario, $evento, $elegidas): Collection {
            $asignadas = $evento->staff()->pluck('users.id')->all();

            $cuentas = User::query()
                ->whereKey([...$elegidas, ...$asignadas])
                ->where('rol', Rol::Staff)
                ->whereIn('estado_staff', [EstadoCuentaStaff::Activa, EstadoCuentaStaff::InvitacionEnviada])
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $altas = $cuentas->filter(fn (User $cuenta): bool => in_array($cuenta->id, $elegidas, true) && ! in_array($cuenta->id, $asignadas, true));
            $bajas = $cuentas->filter(fn (User $cuenta): bool => ! in_array($cuenta->id, $elegidas, true));

            $evento->staff()->attach($altas->modelKeys());

            if ($bajas->isNotEmpty()) {
                $evento->staff()->detach($bajas->modelKeys());
            }

            foreach ($altas as $cuenta) {
                $this->registrarEnAuditoria->ejecutar('evento.staff_asignado', $evento, ['user_id' => $cuenta->id], $usuario);
            }

            foreach ($bajas as $cuenta) {
                $this->registrarEnAuditoria->ejecutar('evento.staff_quitado', $evento, ['user_id' => $cuenta->id], $usuario);
            }

            return $altas->values()->toBase();
        });
    }
}
