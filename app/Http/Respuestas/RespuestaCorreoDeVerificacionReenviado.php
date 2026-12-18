<?php

namespace App\Http\Respuestas;

use App\Enums\TipoAviso;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\EmailVerificationNotificationSentResponse;

/**
 * "Reenviar correo" en "Revisa tu correo" (002, historia 2): regresa con un aviso de éxito.
 */
class RespuestaCorreoDeVerificacionReenviado implements EmailVerificationNotificationSentResponse
{
    /**
     * @param  Request  $request
     */
    public function toResponse($request): RedirectResponse
    {
        return back()->with('aviso', [
            'tipo' => TipoAviso::Exito->value,
            'titulo' => 'Te enviamos un correo nuevo',
            'texto' => 'Abre el enlace del correo para verificar tu dirección. Vence en 24 horas.',
        ]);
    }
}
