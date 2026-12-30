<?php

namespace App\Acciones;

use App\Enums\EstadoCuentaStaff;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

/**
 * Desactiva una cuenta de staff activa (003, historia 4; FR-010 y FR-023). En la misma transacción:
 * revoca sus suplencias programadas y vigentes, borra sus enlaces de recuperación y cierra todas sus
 * sesiones, así que pierde el acceso en su siguiente petición (research §3). No envía correo.
 *
 * Desde la 007 la quita de los eventos que no han comenzado y la conserva en los demás, como historial
 * de quién apoyó. Reactivarla no devuelve las asignaciones (007, FR-026).
 */
class DesactivarCuentaDeStaff
{
    public function __construct(
        private RegistrarEnAuditoria $registrarEnAuditoria,
        private CerrarOtrasSesiones $cerrarOtrasSesiones,
    ) {}

    public function ejecutar(User $administradora, User $cuenta): void
    {
        DB::transaction(function () use ($administradora, $cuenta): void {
            $cuenta = User::query()->lockForUpdate()->findOrFail($cuenta->id);

            if ($cuenta->estado_staff !== EstadoCuentaStaff::Activa) {
                throw new AuthorizationException;
            }

            $cuenta->forceFill([
                'estado_staff' => EstadoCuentaStaff::Desactivada,
                'desactivada_en' => now(),
            ])->save();

            foreach ($cuenta->suplencias()->programadasOVigentes()->get() as $suplencia) {
                $suplencia->forceFill(['revocada_en' => now(), 'revocada_por' => $administradora->id])->save();
                $this->registrarEnAuditoria->ejecutar('suplencia.revocada', $suplencia, ['motivo' => 'cuenta_desactivada'], $administradora);
            }

            foreach ($cuenta->eventosAsignados()->porComenzar()->orderBy('eventos.id')->get() as $evento) {
                $evento->staff()->detach($cuenta);
                $this->registrarEnAuditoria->ejecutar('evento.staff_quitado', $evento, [
                    'user_id' => $cuenta->id,
                    'motivo' => 'cuenta_desactivada',
                ], $administradora);
            }

            DB::table('password_reset_tokens')->where('email', $cuenta->email)->delete();

            $sesionesCerradas = $this->cerrarOtrasSesiones->ejecutar($cuenta);

            $this->registrarEnAuditoria->ejecutar('cuenta.desactivada', $cuenta, ['sesiones_cerradas' => $sesionesCerradas], $administradora);
        });
    }
}
