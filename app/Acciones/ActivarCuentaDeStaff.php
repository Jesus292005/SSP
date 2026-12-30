<?php

namespace App\Acciones;

use App\Enums\EstadoCuentaStaff;
use App\Enums\MetodoActivacion;
use App\Enums\MotivoDeRechazoConGoogle;
use App\Excepciones\EnlaceDeActivacionNoValido;
use App\Excepciones\EntradaConGoogleRechazada;
use App\Google\CuentaDeGoogle;
use App\Models\InvitacionStaff;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Activa una cuenta de staff desde su invitación, con contraseña (003, historia 1; FR-006 a FR-008)
 * o con Google (004, historia 3).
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

    /**
     * Recibe una contraseña o una cuenta de Google; el método de activación sale de cuál recibió.
     *
     * @throws EnlaceDeActivacionNoValido si la invitación dejó de servir.
     * @throws EntradaConGoogleRechazada si esa cuenta de Google no puede activarla; la invitación sigue sirviendo.
     */
    public function ejecutar(InvitacionStaff $invitacion, ?string $contrasena = null, ?CuentaDeGoogle $google = null): User
    {
        if (($contrasena === null) === ($google === null)) {
            throw new InvalidArgumentException('Se necesita una contraseña o una cuenta de Google, no las dos.');
        }

        $metodo = $google === null ? MetodoActivacion::Contrasena : MetodoActivacion::Google;

        return DB::transaction(function () use ($invitacion, $contrasena, $google, $metodo): User {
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

            if ($google !== null) {
                $this->comprobarCuentaDeGoogle($cuenta, $google);
            }

            $cuenta->forceFill([
                'password' => $contrasena,
                'google_id' => $google?->id,
                'estado_staff' => EstadoCuentaStaff::Activa,
                'activada_en' => now(),
                'metodo_activacion' => $metodo,
                'email_verified_at' => now(),
            ])->save();

            $invitacion->forceFill(['usada_en' => now()])->save();

            $this->registrarEnAuditoria->ejecutar('cuenta.activada', $cuenta, ['metodo' => $metodo->value], $cuenta);

            if ($google !== null) {
                $this->registrarEnAuditoria->ejecutar('google.vinculado', $cuenta, [], $cuenta);
            }

            $this->registrarEnAuditoria->ejecutar('sesion.iniciada', null, ['origen' => 'activacion'], $cuenta);

            return $cuenta;
        });
    }

    private function comprobarCuentaDeGoogle(User $cuenta, CuentaDeGoogle $google): void
    {
        if ($google->correo !== $cuenta->email) {
            throw new EntradaConGoogleRechazada(MotivoDeRechazoConGoogle::CorreoDistintoAlDeLaInvitacion);
        }

        if (User::query()->where('google_id', $google->id)->exists()) {
            throw new EntradaConGoogleRechazada(MotivoDeRechazoConGoogle::CuentaDeGoogleEnUso);
        }
    }
}
