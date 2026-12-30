<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * "Mis eventos", página inicial del staff (007, historia 3; diseños S01, S10 y sus versiones móviles).
 * Muestra solo los eventos asignados a la persona, sin borradores ni datos de menores (FR-021 y
 * FR-022). La suplente ve aquí solo sus asignaciones.
 */
class MisEventosController extends Controller
{
    public function __invoke(Request $request): View
    {
        /** @var User $persona */
        $persona = $request->user();

        return view('staff.mis-eventos', [
            'eventos' => $persona->eventosAsignados()->visiblesParaStaff()->ordenados()->get(),
        ]);
    }
}
