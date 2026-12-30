<?php

namespace App\Acciones;

use App\Enums\EstadoCuentaStaff;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

/**
 * Cancela la invitación de una cuenta de staff que no la ha aceptado (003, historia 3; FR-005).
 * Borra la cuenta, y sus invitaciones se borran en cascada; el correo queda libre para invitarlo
 * otra vez. No envía correo (FR-031a).
 *
 * Bloquea la cuenta primero, como activar (research §5): si la activación ganó, la cuenta ya está
 * activa y se rechaza con 403. Registra la auditoría antes de borrar, sin nombre ni correo.
 */
class CancelarInvitacion
{
    public function __construct(private RegistrarEnAuditoria $registrarEnAuditoria) {}

    public function ejecutar(User $administradora, User $cuenta): void
    {
        DB::transaction(function () use ($administradora, $cuenta): void {
            $cuenta = User::query()->lockForUpdate()->findOrFail($cuenta->id);

            if ($cuenta->estado_staff !== EstadoCuentaStaff::InvitacionEnviada) {
                throw new AuthorizationException;
            }

            $this->registrarEnAuditoria->ejecutar('invitacion.cancelada', $cuenta, [], $administradora);

            // "¿Olvidaste tu contraseña?" pudo crear un token aunque no lo envíe (research §4).
            DB::table('password_reset_tokens')->where('email', $cuenta->email)->delete();

            $cuenta->delete();
        });
    }
}
