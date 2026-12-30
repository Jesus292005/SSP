<?php

namespace App\Acciones;

use App\Enums\EstadoCuentaStaff;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Edita el nombre de una cuenta de staff y, si la invitación no se ha aceptado, también su correo
 * (003, historia 4; FR-014 y FR-014a).
 *
 * Cambiar el correo de una invitación la reenvía al correo nuevo con ReenviarInvitacion, que cuenta
 * dentro del límite de envíos de la administradora (research §4). Todo va en una transacción: si se
 * alcanzó el límite o falla el correo, tampoco se guarda el nombre.
 */
class EditarCuentaDeStaff
{
    private const CAMPOS_DE_NOMBRE = ['nombre', 'apellido_paterno', 'apellido_materno'];

    public function __construct(
        private RegistrarEnAuditoria $registrarEnAuditoria,
        private ReenviarInvitacion $reenviarInvitacion,
    ) {}

    /**
     * Devuelve si cambió el correo, para elegir el aviso.
     *
     * @param  array{nombre: string, apellido_paterno: string, apellido_materno: string|null, email?: string}  $datos
     */
    public function ejecutar(User $administradora, User $cuenta, array $datos): bool
    {
        return DB::transaction(function () use ($administradora, $cuenta, $datos): bool {
            $cuenta = User::query()->lockForUpdate()->findOrFail($cuenta->id);

            $cuenta->fill(array_intersect_key($datos, array_flip(self::CAMPOS_DE_NOMBRE)));
            $camposCambiados = array_keys($cuenta->getDirty());

            if ($camposCambiados !== []) {
                $cuenta->save();
                $this->registrarEnAuditoria->ejecutar('cuenta.editada', $cuenta, array_fill_keys($camposCambiados, null), $administradora);
            }

            $correoNuevo = $datos['email'] ?? null;
            $cambiaElCorreo = $cuenta->estado_staff === EstadoCuentaStaff::InvitacionEnviada
                && $correoNuevo !== null
                && $correoNuevo !== $cuenta->email;

            if (! $cambiaElCorreo) {
                return false;
            }

            $cuenta->forceFill(['email' => $correoNuevo])->save();
            $this->registrarEnAuditoria->ejecutar('correo.cambiado', $cuenta, [], $administradora);
            $this->reenviarInvitacion->ejecutar($administradora, $cuenta);

            return true;
        });
    }
}
