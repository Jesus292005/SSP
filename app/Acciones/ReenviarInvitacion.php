<?php

namespace App\Acciones;

use App\Enums\EstadoCuentaStaff;
use App\Mail\InvitacionDeStaff;
use App\Models\InvitacionStaff;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * Reenvía la invitación de una cuenta de staff que no la ha aceptado, vigente o vencida (003,
 * historia 3; FR-005). La anterior se borra, así que su enlace deja de servir.
 *
 * Bloquea la cuenta antes de tocar las invitaciones, el mismo orden que activar (research §5). El
 * envío cuenta dentro del límite de la administradora (research §4); si el correo falla, se revierte
 * todo y no cuenta. La usa también EditarCuentaDeStaff cuando cambia el correo.
 */
class ReenviarInvitacion
{
    public function __construct(
        private RegistrarEnAuditoria $registrarEnAuditoria,
        private LimitarEnviosDeLaAdministradora $limitarEnvios,
    ) {}

    public function ejecutar(User $administradora, User $cuenta): InvitacionStaff
    {
        return $this->limitarEnvios->ejecutar($administradora, fn (): InvitacionStaff => DB::transaction(function () use ($administradora, $cuenta): InvitacionStaff {
            $cuenta = User::query()->lockForUpdate()->findOrFail($cuenta->id);

            if ($cuenta->estado_staff !== EstadoCuentaStaff::InvitacionEnviada) {
                throw new AuthorizationException;
            }

            InvitacionStaff::query()->where('user_id', $cuenta->id)->whereNull('usada_en')->delete();

            $token = Str::random(64);
            $invitacion = InvitacionStaff::create([
                'user_id' => $cuenta->id,
                'token_hash' => InvitacionStaff::huella($token),
                'expira_en' => now()->addDays(7),
                'enviada_por' => $administradora->id,
            ]);

            $this->registrarEnAuditoria->ejecutar('invitacion.reenviada', $cuenta, [
                'expira_en' => $invitacion->expira_en->format('Y-m-d H:i:s'),
            ], $administradora);

            Mail::to($cuenta->email)->send(new InvitacionDeStaff(
                nombreDeQuienInvita: $administradora->nombreCompleto(),
                nombre: $cuenta->nombre,
                enlace: URL::temporarySignedRoute('staff.activar', $invitacion->expira_en, ['token' => $token]),
                expiraEn: $invitacion->expiraEnParaMostrar(),
            ));

            return $invitacion;
        }));
    }
}
