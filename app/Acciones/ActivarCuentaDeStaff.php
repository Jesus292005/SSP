<?php

namespace App\Acciones;

use App\Enums\EstadoCuentaStaff;
use App\Enums\MetodoActivacion;
use App\Excepciones\EnlaceDeActivacionNoValido;
use App\Models\InvitacionStaff;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Activa una cuenta de staff con contraseña desde su invitación (003, historia 1; FR-006 a FR-008).
 *
 * Bloquea primero la cuenta y después la invitación, el mismo orden que cancelar, reenviar y
 * editar, para que MySQL no detecte un bloqueo mutuo (research §5). Con las filas bloqueadas
 * vuelve a revisar todo: si una cancelación o un reenvío ganaron, lanza EnlaceDeActivacionNoValido.
 *
 * No inicia la sesión: lo hace el controlador después del commit.
 */
class ActivarCuentaDeStaff
{
    public function __construct(private RegistrarEnAuditoria $registrarEnAuditoria) {}

    public function ejecutar(InvitacionStaff $invitacion, string $contrasena): User
    {
        return DB::transaction(function () use ($invitacion, $contrasena): User {
            $cuenta = User::query()->lockForUpdate()->find($invitacion->user_id);
            $invitacion = InvitacionStaff::query()->lockForUpdate()->find($invitacion->id);

            if (
                $cuenta === null
                || $invitacion === null
                || $invitacion->usada_en !== null
                || $invitacion->estaVencida()
                || $cuenta->estado_staff !== EstadoCuentaStaff::InvitacionEnviada
            ) {
                throw new EnlaceDeActivacionNoValido;
            }

            $cuenta->forceFill([
                'password' => $contrasena,
                'estado_staff' => EstadoCuentaStaff::Activa,
                'activada_en' => now(),
                'metodo_activacion' => MetodoActivacion::Contrasena,
                'email_verified_at' => now(),
            ])->save();

            $invitacion->forceFill(['usada_en' => now()])->save();

            $this->registrarEnAuditoria->ejecutar('cuenta.activada', $cuenta, ['metodo' => MetodoActivacion::Contrasena->value], $cuenta);
            $this->registrarEnAuditoria->ejecutar('sesion.iniciada', null, ['origen' => 'activacion'], $cuenta);

            return $cuenta;
        });
    }
}
