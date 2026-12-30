<?php

namespace App\Http\Controllers\Acceso;

use App\Acciones\ConfirmarCorreoPendiente;
use App\Acciones\VerificarCorreo;
use App\Enums\TipoAviso;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Enlace del correo 1 (002, historia 2; research §6). Revisa aquí la firma, el id y el hash para
 * responder con un aviso en "Revisa tu correo" en lugar de la página 403. Con un correo pendiente
 * (FR-026b), el enlace confirma el cambio y los avisos salen en "Mi cuenta".
 */
class VerificarCorreoController extends Controller
{
    public function __invoke(Request $request, string $id, string $hash, VerificarCorreo $verificarCorreo, ConfirmarCorreoPendiente $confirmarCorreoPendiente): RedirectResponse
    {
        /** @var User $cuenta */
        $cuenta = $request->user();

        if ($cuenta->hasVerifiedEmail()) {
            return $cuenta->correo_pendiente !== null
                ? $this->confirmarPendiente($request, $cuenta, $cuenta->correo_pendiente, $confirmarCorreoPendiente)
                : redirect()->route($cuenta->rutaInicio());
        }

        if (! $this->enlaceValido($request, $cuenta, $cuenta->getEmailForVerification())) {
            return redirect()->route('verification.notice')->with('aviso', [
                'tipo' => TipoAviso::Error->value,
                'titulo' => 'El enlace no es válido',
                'texto' => 'Venció o no corresponde a tu cuenta. Presiona "Reenviar correo" para recibir uno nuevo.',
            ]);
        }

        $verificarCorreo->ejecutar($cuenta);

        return redirect()->route($cuenta->rutaInicio())->with('aviso', [
            'tipo' => TipoAviso::Exito->value,
            'titulo' => 'Tu correo quedó verificado',
            'texto' => 'Ya puedes usar el sistema.',
        ]);
    }

    private function confirmarPendiente(Request $request, User $cuenta, string $correo, ConfirmarCorreoPendiente $confirmar): RedirectResponse
    {
        $aviso = match (true) {
            ! $this->enlaceValido($request, $cuenta, $correo) => [
                'tipo' => TipoAviso::Error->value,
                'titulo' => 'El enlace no es válido',
                'texto' => 'Venció o no corresponde a tu correo pendiente. Presiona "Reenviar correo" para recibir uno nuevo.',
            ],
            $confirmar->ejecutar($cuenta, $correo) => [
                'tipo' => TipoAviso::Exito->value,
                'titulo' => 'Cambiamos tu correo',
                'texto' => 'Desde ahora entras con tu correo nuevo.',
            ],
            default => [
                'tipo' => TipoAviso::Error->value,
                'titulo' => 'No cambiamos tu correo',
                'texto' => 'Ese correo ya pertenece a otra cuenta. Sigues usando el anterior.',
            ],
        };

        return redirect()->route('familias.mi-cuenta')->with('aviso', $aviso);
    }

    private function enlaceValido(Request $request, User $cuenta, string $correo): bool
    {
        return $request->hasValidSignature()
            && hash_equals((string) $cuenta->getKey(), (string) $request->route('id'))
            && hash_equals(sha1($correo), (string) $request->route('hash'));
    }
}
