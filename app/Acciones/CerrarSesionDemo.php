<?php

namespace App\Acciones;

use App\Models\User;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Cierra la sesión abierta con el modo demo y la registra en la auditoría (FR-021).
 * Ver contracts/auditoria.md, "Acciones de sesión del modo demo".
 *
 * Provisional: la 002 la reemplaza por el cierre de sesión real.
 */
class CerrarSesionDemo
{
    public function __construct(private readonly RegistrarEnAuditoria $registrarEnAuditoria) {}

    /**
     * Registra "sesion.cerrada" y después cierra la sesión. Si la auditoría falla, lanza
     * AuditoriaNoRegistrada y la sesión sigue abierta: no hay cierre sin registro.
     */
    public function ejecutar(User $usuario, Session $sesion): void
    {
        DB::transaction(function () use ($usuario): void {
            $this->registrarEnAuditoria->ejecutar('sesion.cerrada', null, ['origen' => 'modo_demo'], $usuario);
        });

        Auth::guard('web')->logout();
        $sesion->invalidate();
        $sesion->regenerateToken();
    }
}
