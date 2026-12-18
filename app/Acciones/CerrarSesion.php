<?php

namespace App\Acciones;

use App\Models\User;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Cierra la sesión y la registra en la auditoría (FR-006 y FR-032). Reemplaza a
 * CerrarSesionDemo de la 001: se usa igual si se entró con contraseña o con "Entrar como…".
 */
class CerrarSesion
{
    public function __construct(private readonly RegistrarEnAuditoria $registrarEnAuditoria) {}

    /**
     * Registra "sesion.cerrada" y después cierra la sesión, la invalida y regenera el token.
     * Si la auditoría falla, lanza AuditoriaNoRegistrada y la sesión sigue abierta: no hay
     * cierre sin registro.
     */
    public function ejecutar(User $cuenta, Session $sesion): void
    {
        DB::transaction(function () use ($cuenta): void {
            $this->registrarEnAuditoria->ejecutar('sesion.cerrada', null, [], $cuenta);
        });

        Auth::guard('web')->logout();
        $sesion->invalidate();
        $sesion->regenerateToken();
    }
}
