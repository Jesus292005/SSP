<?php

namespace App\Acciones;

use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\DB;

/**
 * Marca como verificado el correo de un padre y lo registra (002, historia 2; FR-019).
 * El controlador revisa antes la firma del enlace y que sea de la cuenta con sesión.
 */
class VerificarCorreo
{
    public function __construct(private readonly RegistrarEnAuditoria $registrarEnAuditoria) {}

    public function ejecutar(User $cuenta): void
    {
        DB::transaction(function () use ($cuenta): void {
            $cuenta->markEmailAsVerified();

            $this->registrarEnAuditoria->ejecutar('correo.verificado', $cuenta, [], $cuenta);
        });

        event(new Verified($cuenta));
    }
}
