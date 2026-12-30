<?php

namespace App\Acciones;

use App\Enums\EstadoCuentaStaff;
use App\Enums\MotivoDeRechazoConGoogle;
use App\Enums\OrigenConGoogle;
use App\Excepciones\EntradaConGoogleRechazada;
use App\Google\CuentaDeGoogle;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * Encuentra la cuenta de quien entra con Google, la vincula la primera vez y registra el
 * resultado (004, historia 1; research §4).
 *
 * No inicia la sesión: lo hace el controlador después del commit. Quien la llama ya comprobó que
 * Google confirma el correo.
 */
class EntrarConGoogle
{
    public function __construct(
        private readonly RegistrarEnAuditoria $registrarEnAuditoria,
        private readonly CerrarOtrasSesiones $cerrarOtrasSesiones,
    ) {}

    /**
     * Si al vincular se anuló la contraseña (FR-014a), `wasChanged('password')` es verdadero en la
     * cuenta devuelta.
     *
     * @return User|null Nulo si no hay cuenta y la persona viene de "Crea tu cuenta".
     *
     * @throws EntradaConGoogleRechazada
     */
    public function ejecutar(CuentaDeGoogle $google, OrigenConGoogle $origen): ?User
    {
        // El rechazo se lanza después del commit: dentro, se perdería su registro.
        $resultado = DB::transaction(function () use ($google, $origen): User|MotivoDeRechazoConGoogle|null {
            // Primero por el identificador: el correo puede cambiar en Google o aquí (FR-005).
            $cuenta = User::query()->where('google_id', $google->id)->lockForUpdate()->first()
                ?? User::query()->where('email', $google->correo)->lockForUpdate()->first();

            if ($cuenta === null && $origen === OrigenConGoogle::Registro) {
                return null;
            }

            $motivo = $this->motivoDeRechazo($cuenta, $google);

            if ($cuenta === null || $motivo !== null) {
                $motivo ??= MotivoDeRechazoConGoogle::SinCuenta;
                $this->registrarEnAuditoria->ejecutar('sesion.fallida', null, ['origen' => 'google', 'motivo' => $motivo->value], $cuenta);

                return $motivo;
            }

            if (! $cuenta->tieneGoogle()) {
                $this->vincular($cuenta, $google);
            }

            $this->registrarEnAuditoria->ejecutar('sesion.iniciada', null, ['origen' => 'google'], $cuenta);

            return $cuenta;
        });

        if ($resultado instanceof MotivoDeRechazoConGoogle) {
            throw new EntradaConGoogleRechazada($resultado);
        }

        return $resultado;
    }

    private function motivoDeRechazo(?User $cuenta, CuentaDeGoogle $google): ?MotivoDeRechazoConGoogle
    {
        return match (true) {
            $cuenta === null => MotivoDeRechazoConGoogle::SinCuenta,
            ! $cuenta->puedeEntrar() => $cuenta->estado_staff === EstadoCuentaStaff::Desactivada
                ? MotivoDeRechazoConGoogle::CuentaDesactivada
                : MotivoDeRechazoConGoogle::InvitacionSinAceptar,
            $cuenta->tieneGoogle() && $cuenta->google_id !== $google->id => MotivoDeRechazoConGoogle::OtraCuentaDeGoogle,
            default => null,
        };
    }

    /**
     * Si el correo nunca se verificó, quien creó la cuenta pudo no ser su dueño: se anula todo lo
     * que le permitiría seguir entrando (FR-014a).
     */
    private function vincular(User $cuenta, CuentaDeGoogle $google): void
    {
        $sinVerificar = ! $cuenta->hasVerifiedEmail();

        $cuenta->forceFill(['google_id' => $google->id]);

        if ($sinVerificar) {
            $cuenta->forceFill([
                'password' => null,
                'remember_token' => Str::random(60),
                'email_verified_at' => now(),
            ]);
        }

        $cuenta->save();
        $this->registrarEnAuditoria->ejecutar('google.vinculado', $cuenta, [], $cuenta);

        if ($sinVerificar) {
            Password::broker()->deleteToken($cuenta);
            $cerradas = $this->cerrarOtrasSesiones->ejecutar($cuenta);

            $this->registrarEnAuditoria->ejecutar('contrasena.anulada', $cuenta, [
                'motivo' => 'correo_sin_verificar',
                'sesiones_cerradas' => $cerradas,
            ], $cuenta);
            $this->registrarEnAuditoria->ejecutar('correo.verificado', $cuenta, ['origen' => 'google'], $cuenta);
        }
    }
}
