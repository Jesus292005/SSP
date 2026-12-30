<?php

namespace App\Acciones;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * Guarda la contraseña nueva con el enlace del correo 2 (002, historia 3; research §4).
 * El broker revisa que el token exista, sea de la cuenta, no haya vencido (60 minutos) y lo
 * borra al usarlo, así que el enlace es de un solo uso.
 */
class RestablecerContrasena
{
    public function __construct(
        private readonly RegistrarEnAuditoria $registrarEnAuditoria,
        private readonly CerrarOtrasSesiones $cerrarOtrasSesiones,
        private readonly CancelarCambioDeCorreo $cancelarCambioDeCorreo,
    ) {}

    /**
     * En una transacción guarda la contraseña, registra "contrasena.restablecida", cierra
     * todas las sesiones de la cuenta y descarta el correo pendiente. Devuelve el estado del broker (Password::PASSWORD_RESET,
     * Password::INVALID_TOKEN o Password::INVALID_USER).
     *
     * @param  array{token: string, email: string, password: string}  $credenciales
     */
    public function ejecutar(array $credenciales): string
    {
        // Un enlace pedido antes de desactivar la cuenta ya no sirve (004, FR-034).
        if (User::query()->where('email', $credenciales['email'])->first()?->puedeEntrar() === false) {
            return Password::INVALID_USER;
        }

        /** @var string $estado */
        $estado = Password::broker()->reset(
            [
                'token' => $credenciales['token'],
                'email' => $credenciales['email'],
                'password' => $credenciales['password'],
            ],
            function (User $cuenta, string $contrasena): void {
                DB::transaction(function () use ($cuenta, $contrasena): void {
                    $cuenta->forceFill([
                        'password' => $contrasena,
                        'remember_token' => Str::random(60),
                    ])->save();

                    $this->registrarEnAuditoria->ejecutar('contrasena.restablecida', $cuenta, [], $cuenta);
                    $this->cerrarOtrasSesiones->ejecutar($cuenta);
                    // Por si otra persona pidió cambiar el correo (FR-026c).
                    $this->cancelarCambioDeCorreo->ejecutar($cuenta, 'contrasena_restablecida');
                });

                event(new PasswordReset($cuenta));
            },
        );

        return $estado;
    }
}
