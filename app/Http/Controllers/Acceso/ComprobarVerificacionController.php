<?php

namespace App\Http\Controllers\Acceso;

use App\Enums\TipoAviso;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * "Ya verifiqué mi correo" en "Revisa tu correo" (002, historia 2, escenario 9).
 */
class ComprobarVerificacionController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        /** @var User $cuenta */
        $cuenta = $request->user();

        if ($cuenta->hasVerifiedEmail()) {
            return redirect()->route($cuenta->rol->rutaInicio())->with('aviso', [
                'tipo' => TipoAviso::Exito->value,
                'titulo' => 'Tu correo está verificado',
                'texto' => 'Ya puedes usar el sistema.',
            ]);
        }

        return back()->with('aviso', [
            'tipo' => TipoAviso::Informativo->value,
            'titulo' => 'Aún no verificamos tu correo',
            'texto' => 'Abre el enlace del correo que te enviamos. Si no lo encuentras, revisa la carpeta de spam o presiona "Reenviar correo".',
        ]);
    }
}
