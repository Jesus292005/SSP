<?php

namespace App\Acciones;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Descarta el correo pendiente de verificar (002, FR-026c). El enlace que se envió a esa
 * dirección deja de servir, porque su hash ya no corresponde a la cuenta.
 */
class CancelarCambioDeCorreo
{
    public function __construct(private readonly RegistrarEnAuditoria $registrarEnAuditoria) {}

    /**
     * @param  'cancelado'|'correo_en_uso'|'contrasena_restablecida'  $motivo
     * @return bool Si había un correo pendiente.
     */
    public function ejecutar(User $cuenta, string $motivo = 'cancelado'): bool
    {
        return DB::transaction(function () use ($cuenta, $motivo): bool {
            $bloqueada = User::query()->lockForUpdate()->findOrFail($cuenta->id);

            if ($bloqueada->correo_pendiente === null) {
                return false;
            }

            $bloqueada->forceFill(['correo_pendiente' => null])->save();
            $this->registrarEnAuditoria->ejecutar('correo.cambio_cancelado', $bloqueada, ['motivo' => $motivo], $bloqueada);

            return true;
        });
    }
}
