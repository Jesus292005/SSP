<?php

namespace App\Http\Controllers\Acceso;

use App\Acciones\ActualizarDatosDeContacto;
use App\Enums\TipoAviso;
use App\Http\Controllers\Controller;
use App\Http\Requests\Acceso\CorregirCorreoRequest;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/**
 * "Corregir mi correo" desde "Revisa tu correo" (002, FR-026a; aclaración del 2026-12-17).
 */
class CorregirCorreoController extends Controller
{
    public function mostrar(Request $request): View|RedirectResponse
    {
        /** @var User $cuenta */
        $cuenta = $request->user();

        if ($cuenta->hasVerifiedEmail()) {
            return redirect()->route('familias.mi-cuenta');
        }

        return view('acceso.corregir-correo');
    }

    public function guardar(CorregirCorreoRequest $request, ActualizarDatosDeContacto $actualizarDatosDeContacto): RedirectResponse
    {
        /** @var User $cuenta */
        $cuenta = $request->user();

        try {
            $actualizarDatosDeContacto->ejecutar($cuenta, ['email' => $request->string('email')->toString()]);
        } catch (TransportExceptionInterface) {
            return redirect()->route('verification.notice')->with('aviso', [
                'tipo' => TipoAviso::Advertencia->value,
                'titulo' => 'Guardamos tu correo, pero no pudimos enviarte el enlace',
                'texto' => 'Presiona "Reenviar correo" para recibirlo.',
            ]);
        }

        return redirect()->route('verification.notice')->with('aviso', [
            'tipo' => TipoAviso::Exito->value,
            'titulo' => 'Guardamos tu correo',
            'texto' => 'Te enviamos un enlace nuevo para verificarlo.',
        ]);
    }
}
