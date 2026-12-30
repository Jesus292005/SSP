<?php

namespace App\Http\Controllers\Administracion;

use App\Acciones\AsignarStaff;
use App\Acciones\ObtenerStaffAsignable;
use App\Enums\TipoAviso;
use App\Http\Controllers\Controller;
use App\Http\Requests\Administracion\AsignarStaffRequest;
use App\Models\Evento;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * "Asignar staff" (007, historia 3; contracts/rutas.md).
 */
class StaffDelEventoController extends Controller
{
    public function mostrar(Evento $evento, ObtenerStaffAsignable $obtenerStaffAsignable): View
    {
        return view('administracion.eventos.staff', [
            'evento' => $evento,
            'staff' => $obtenerStaffAsignable->ejecutar(),
            'asignadas' => $evento->staff()->pluck('users.id')->all(),
        ]);
    }

    public function guardar(AsignarStaffRequest $request, Evento $evento, AsignarStaff $asignarStaff): RedirectResponse
    {
        /** @var User $usuario */
        $usuario = $request->user();

        $asignarStaff->ejecutar($usuario, $evento, $request->staffElegido());

        return redirect()->route('administracion.eventos.ver', $evento)->with('aviso', [
            'tipo' => TipoAviso::Exito->value,
            'titulo' => 'Staff actualizado',
            'texto' => null,
        ]);
    }
}
