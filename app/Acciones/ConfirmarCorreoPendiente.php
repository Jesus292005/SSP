<?php

namespace App\Acciones;

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Reemplaza el correo de la cuenta por el pendiente, ya verificado (002, FR-026b; research §16).
 * El controlador revisa antes la firma del enlace y que sea de la cuenta con sesión.
 */
class ConfirmarCorreoPendiente
{
    public function __construct(
        private readonly RegistrarEnAuditoria $registrarEnAuditoria,
        private readonly CancelarCambioDeCorreo $cancelarCambioDeCorreo,
    ) {}

    /**
     * Si otra cuenta ya usa el correo, no lo cambia y descarta el pendiente. El índice único de
     * `email` cubre dos confirmaciones a la vez.
     *
     * @param  string  $correo  El correo pendiente que confirma el enlace.
     * @return bool Si cambió el correo.
     */
    public function ejecutar(User $cuenta, string $correo): bool
    {
        try {
            $cambio = DB::transaction(function () use ($cuenta, $correo): ?bool {
                $bloqueada = User::query()->lockForUpdate()->findOrFail($cuenta->id);

                // Se canceló o se reemplazó mientras se abría el enlace.
                if ($bloqueada->correo_pendiente !== $correo) {
                    return null;
                }

                if (User::query()->where('email', $correo)->whereKeyNot($bloqueada->id)->exists()) {
                    return false;
                }

                $bloqueada->forceFill([
                    'email' => $correo,
                    'email_verified_at' => now(),
                    'correo_pendiente' => null,
                ])->save();
                $this->registrarEnAuditoria->ejecutar('correo.cambiado', $bloqueada, [], $bloqueada);

                return true;
            });
        } catch (UniqueConstraintViolationException) {
            $cambio = false;
        }

        if ($cambio === false) {
            $this->cancelarCambioDeCorreo->ejecutar($cuenta, 'correo_en_uso');
        }

        return $cambio === true;
    }
}
