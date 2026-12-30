<?php

namespace App\Policies;

use App\Enums\EstadoCuentaStaff;
use App\Enums\Rol;
use App\Enums\RolEfectivo;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Autorización de la sección "Staff" (research §9). Se registra a mano con
 * Gate::policy(User::class, StaffPolicy::class) porque el nombre no sigue la convención.
 *
 * Ver la lista: administradora o suplente. Todo lo demás es exclusivo de la administradora:
 * el Gate acceder-como-rol de la ruta deja pasar a la suplente, así que no basta (FR-025).
 * Si {cuenta} no es staff se responde 404, para no confirmar qué identificadores existen.
 */
class StaffPolicy
{
    public function verLista(User $usuario): bool
    {
        return in_array($usuario->rolEfectivo(), [RolEfectivo::Administradora, RolEfectivo::Suplente], true);
    }

    public function invitar(User $usuario): bool
    {
        return $this->esAdministradora($usuario);
    }

    public function editar(User $usuario, User $cuenta): Response
    {
        return $this->decidirSobreCuenta($usuario, $cuenta, true);
    }

    public function enviarRestablecimiento(User $usuario, User $cuenta): Response
    {
        return $this->decidirSobreCuenta($usuario, $cuenta, $cuenta->estado_staff === EstadoCuentaStaff::Activa);
    }

    public function desactivar(User $usuario, User $cuenta): Response
    {
        return $this->decidirSobreCuenta($usuario, $cuenta, $cuenta->estado_staff === EstadoCuentaStaff::Activa);
    }

    public function reactivar(User $usuario, User $cuenta): Response
    {
        return $this->decidirSobreCuenta($usuario, $cuenta, $cuenta->estado_staff === EstadoCuentaStaff::Desactivada);
    }

    public function reenviarInvitacion(User $usuario, User $cuenta): Response
    {
        return $this->decidirSobreCuenta($usuario, $cuenta, $cuenta->estado_staff === EstadoCuentaStaff::InvitacionEnviada);
    }

    public function cancelarInvitacion(User $usuario, User $cuenta): Response
    {
        return $this->decidirSobreCuenta($usuario, $cuenta, $cuenta->estado_staff === EstadoCuentaStaff::InvitacionEnviada);
    }

    public function darPermisosDeAdministradora(User $usuario, User $cuenta): Response
    {
        return $this->decidirSobreCuenta($usuario, $cuenta, $cuenta->estado_staff === EstadoCuentaStaff::Activa);
    }

    /**
     * Si actúa como administradora. La suplente queda fuera.
     */
    private function esAdministradora(User $usuario): bool
    {
        return $usuario->rolEfectivo() === RolEfectivo::Administradora;
    }

    /**
     * Decide una acción sobre una cuenta: 404 si no es staff, 403 si no actúa la administradora o
     * si el estado de la cuenta no permite la acción.
     */
    private function decidirSobreCuenta(User $usuario, User $cuenta, bool $estadoPermitido): Response
    {
        if ($cuenta->rol !== Rol::Staff) {
            return Response::denyAsNotFound();
        }

        return $this->esAdministradora($usuario) && $estadoPermitido
            ? Response::allow()
            : Response::deny();
    }
}
