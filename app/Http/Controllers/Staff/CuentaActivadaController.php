<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * "Tu cuenta está lista" (003; diseño S08). Solo se ve justo después de activar, con el valor
 * flash cuenta_activada; si no, lleva al inicio.
 */
class CuentaActivadaController extends Controller
{
    public function __invoke(Request $request): View|RedirectResponse
    {
        /** @var User $cuenta */
        $cuenta = $request->user();

        if ($request->session()->get('cuenta_activada') !== true) {
            return redirect()->route($cuenta->rutaInicio());
        }

        return view('staff.cuenta-activada', [
            'cuenta' => $cuenta,
            // Los que ya puede ver en "Mis eventos" (007, FR-025).
            'eventos' => $cuenta->eventosAsignados()->visiblesParaStaff()->sinTerminar()->ordenados()->get(),
        ]);
    }
}
