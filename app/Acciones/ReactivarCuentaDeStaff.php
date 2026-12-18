<?php

namespace App\Acciones;

use App\Enums\EstadoCuentaStaff;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

/**
 * Reactiva una cuenta de staff desactivada (003, historia 4; FR-010). Vuelve a entrar con su
 * contraseña; conserva la fecha y el método de activación. Las suplencias revocadas no vuelven.
 * No envía correo.
 */
class ReactivarCuentaDeStaff
{
    public function __construct(private RegistrarEnAuditoria $registrarEnAuditoria) {}

    public function ejecutar(User $administradora, User $cuenta): void
    {
        DB::transaction(function () use ($administradora, $cuenta): void {
            $cuenta = User::query()->lockForUpdate()->findOrFail($cuenta->id);

            if ($cuenta->estado_staff !== EstadoCuentaStaff::Desactivada) {
                throw new AuthorizationException;
            }

            $cuenta->forceFill([
                'estado_staff' => EstadoCuentaStaff::Activa,
                'desactivada_en' => null,
            ])->save();

            $this->registrarEnAuditoria->ejecutar('cuenta.reactivada', $cuenta, [], $administradora);
        });
    }
}
