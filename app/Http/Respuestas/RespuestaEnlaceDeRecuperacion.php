<?php

namespace App\Http\Respuestas;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse;

/**
 * Respuesta de "Recupera tu contraseña" (research §5; FR-021 y FR-022). Es la misma si el
 * correo existe, si no existe o si pidió otro enlace hace menos de un minuto: así nadie puede
 * averiguar qué correos están registrados.
 */
class RespuestaEnlaceDeRecuperacion implements FailedPasswordResetLinkRequestResponse, SuccessfulPasswordResetLinkRequestResponse
{
    /**
     * @param  Request  $request
     */
    public function toResponse($request): RedirectResponse
    {
        return back()->withInput($request->only('email'))->with('enlace_enviado', true);
    }
}
