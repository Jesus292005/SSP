<?php

namespace App\Acciones;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Cambia la contraseña desde "Mi cuenta" (002, historia 4; FR-027). Conserva la sesión actual y
 * cierra las demás, por si alguien más tenía la cuenta abierta.
 */
class CambiarContrasena
{
    public function __construct(
        private readonly RegistrarEnAuditoria $registrarEnAuditoria,
        private readonly CerrarOtrasSesiones $cerrarOtrasSesiones,
    ) {}

    public function ejecutar(User $cuenta, string $nueva, string $sesionActual): void
    {
        DB::transaction(function () use ($cuenta, $nueva, $sesionActual): void {
            $cuenta->password = $nueva;
            $cuenta->save();

            $this->registrarEnAuditoria->ejecutar('contrasena.cambiada', $cuenta, [], $cuenta);
            $this->cerrarOtrasSesiones->ejecutar($cuenta, $sesionActual);
        });
    }
}
