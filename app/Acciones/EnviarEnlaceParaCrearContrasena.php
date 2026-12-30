<?php

namespace App\Acciones;

use App\Models\User;
use Illuminate\Support\Facades\Password;

/**
 * Envía el correo 2 a la propia cuenta desde "Mi cuenta", para crear la primera contraseña (004,
 * historia 4; FR-020). El broker permite un enlace por minuto.
 */
class EnviarEnlaceParaCrearContrasena
{
    /**
     * @return bool Si se envió; falso si pidió otro hace menos de un minuto.
     */
    public function ejecutar(User $cuenta): bool
    {
        return Password::broker()->sendResetLink(['email' => $cuenta->email]) === Password::RESET_LINK_SENT;
    }
}
