<?php

namespace App\Http\Controllers\Administracion;

use App\Acciones\CancelarEvento;
use App\Enums\TipoAviso;
use App\Http\Controllers\Controller;
use App\Http\Requests\Administracion\CancelarEventoRequest;
use App\Models\Evento;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * "Cancelar evento" (007, historia 5; contracts/rutas.md). Es una página y no una <x-confirmacion>
 * porque lleva un mensaje con su validación (research §7).
 */
class CancelarEventoController extends Controller
{
    public function mostrar(Evento $evento): View
    {
        return view('administracion.eventos.cancelar', ['evento' => $evento]);
    }

    public function guardar(CancelarEventoRequest $request, Evento $evento, CancelarEvento $cancelarEvento): RedirectResponse
    {
        /** @var User $usuario */
        $usuario = $request->user();

        $cancelarEvento->ejecutar($usuario, $evento, $request->validated('mensaje'));

        return redirect()->route('administracion.eventos.ver', $evento)->with('aviso', [
            'tipo' => TipoAviso::Exito->value,
            'titulo' => 'Evento cancelado',
            'texto' => 'Avisaremos por correo a las familias inscritas y al staff asignado.',
        ]);
    }
}
