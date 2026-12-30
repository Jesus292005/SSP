<?php

namespace App\Acciones;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;

/**
 * "Enviar correo para restablecer la contraseña" desde "Editar" (003, historia 4; FR-015). Envía el
 * mismo correo 2 de la 002. Crea el token directamente con el broker para no aplicar su espera de
 * 60 s entre envíos; el límite es el de la administradora, compartido con los reenvíos (research §4).
 */
class EnviarRestablecimientoDeContrasena
{
    public function __construct(
        private RegistrarEnAuditoria $registrarEnAuditoria,
        private LimitarEnviosDeLaAdministradora $limitarEnvios,
    ) {}

    public function ejecutar(User $administradora, User $cuenta): void
    {
        $this->limitarEnvios->ejecutar($administradora, fn () => DB::transaction(function () use ($administradora, $cuenta): void {
            $token = Password::broker()->createToken($cuenta);

            $this->registrarEnAuditoria->ejecutar('contrasena.restablecimiento_enviado', $cuenta, [], $administradora);

            $cuenta->sendPasswordResetNotification($token);
        }));
    }
}
