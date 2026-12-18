<?php

namespace App\Acciones;

use App\Enums\EstadoCuentaStaff;
use App\Enums\Rol;
use App\Mail\InvitacionDeStaff;
use App\Models\InvitacionStaff;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * Invita a una persona de staff (003, historia 1; FR-001 a FR-004).
 *
 * Crea la cuenta sin contraseña ni correo verificado, crea la invitación y envía el correo 3,
 * todo en una transacción: si el correo o la auditoría fallan, no queda nada (research §6).
 * No dispara el evento Registered, que enviaría el correo 1 ("Confirma tu correo").
 */
class InvitarStaff
{
    public function __construct(private RegistrarEnAuditoria $registrarEnAuditoria) {}

    /**
     * @param  array{nombre: string, apellido_paterno: string, apellido_materno: string|null, email: string}  $datos
     */
    public function ejecutar(User $administradora, array $datos): User
    {
        return DB::transaction(function () use ($administradora, $datos): User {
            $cuenta = User::create([
                ...$datos,
                'rol' => Rol::Staff,
                'estado_staff' => EstadoCuentaStaff::InvitacionEnviada,
            ]);

            $token = Str::random(64);
            $invitacion = InvitacionStaff::create([
                'user_id' => $cuenta->id,
                'token_hash' => InvitacionStaff::huella($token),
                'expira_en' => now()->addDays(7),
                'enviada_por' => $administradora->id,
            ]);

            $this->registrarEnAuditoria->ejecutar('cuenta.creada', $cuenta, ['rol' => Rol::Staff->value], $administradora);
            $this->registrarEnAuditoria->ejecutar('invitacion.enviada', $cuenta, [
                'expira_en' => $invitacion->expira_en->format('Y-m-d H:i:s'),
            ], $administradora);

            Mail::to($cuenta->email)->send(new InvitacionDeStaff(
                nombreDeQuienInvita: $administradora->nombreCompleto(),
                nombre: $cuenta->nombre,
                enlace: URL::temporarySignedRoute('staff.activar', $invitacion->expira_en, ['token' => $token]),
                expiraEn: $invitacion->expiraEnParaMostrar(),
            ));

            return $cuenta;
        });
    }
}
