<?php

namespace App\Http\Controllers\Desarrollo;

use App\Enums\TipoAviso;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * Catálogo de componentes para revisar su aspecto y su accesibilidad (FR-030). Solo en local.
 */
class ComponentesController extends Controller
{
    public function mostrar(): View
    {
        return view('desarrollo.componentes');
    }

    public function confirmar(): RedirectResponse
    {
        return redirect()->route('desarrollo.componentes')->with('aviso', [
            'tipo' => TipoAviso::Exito->value,
            'titulo' => 'Formulario enviado',
            'texto' => 'La confirmación envió su formulario.',
        ]);
    }
}
