<?php

namespace App\Acciones;

use App\Models\User;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Inicia la sesión elegida en "Entrar como…" y la registra en la auditoría (FR-042).
 * Ver contracts/auditoria.md, "Acciones de sesión del modo demo".
 *
 * Provisional: la 002 la reemplaza por el inicio de sesión real.
 */
class IniciarSesionDemo
{
    public function __construct(private readonly RegistrarEnAuditoria $registrarEnAuditoria) {}

    /**
     * El inicio de sesión y su registro van en la misma transacción: si la auditoría falla,
     * no queda una sesión sin registro. Después se regenera el identificador de la sesión
     * para evitar la fijación de sesión.
     */
    public function ejecutar(User $usuario, Session $sesion): void
    {
        DB::transaction(function () use ($usuario): void {
            Auth::guard('web')->login($usuario);

            try {
                $this->registrarEnAuditoria->ejecutar('sesion.iniciada', null, ['origen' => 'modo_demo'], $usuario);
            } catch (Throwable $error) {
                Auth::guard('web')->logout();

                throw $error;
            }
        });

        $sesion->regenerate();
    }
}
