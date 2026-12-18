<?php

namespace App\Http\Controllers\Acceso;

use App\Acciones\VerificarCorreo;
use App\Enums\TipoAviso;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Enlace del correo 1 (002, historia 2; research §6). Revisa aquí la firma, el id y el hash para
 * responder con un aviso en "Revisa tu correo" en lugar de la página 403.
 */
class VerificarCorreoController extends Controller
{
    public function __invoke(Request $request, string $id, string $hash, VerificarCorreo $verificarCorreo): RedirectResponse
    {
        /** @var User $cuenta */
        $cuenta = $request->user();

        if ($cuenta->hasVerifiedEmail()) {
            return redirect()->route($cuenta->rol->rutaInicio());
        }

        $esValido = $request->hasValidSignature()
            && hash_equals((string) $cuenta->getKey(), $id)
            && hash_equals(sha1($cuenta->getEmailForVerification()), $hash);

        if (! $esValido) {
            return redirect()->route('verification.notice')->with('aviso', [
                'tipo' => TipoAviso::Error->value,
                'titulo' => 'El enlace no es válido',
                'texto' => 'Venció o no corresponde a tu cuenta. Presiona "Reenviar correo" para recibir uno nuevo.',
            ]);
        }

        $verificarCorreo->ejecutar($cuenta);

        return redirect()->route($cuenta->rol->rutaInicio())->with('aviso', [
            'tipo' => TipoAviso::Exito->value,
            'titulo' => 'Tu correo quedó verificado',
            'texto' => 'Ya puedes usar el sistema.',
        ]);
    }
}
