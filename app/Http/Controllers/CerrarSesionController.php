<?php

namespace App\Http\Controllers;

use App\Acciones\CerrarSesionDemo;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * "Cerrar sesión" de la 001 (provisional: la 002 lo reemplaza).
 */
class CerrarSesionController extends Controller
{
    public function __invoke(Request $request, CerrarSesionDemo $cerrarSesionDemo): RedirectResponse
    {
        /** @var User $usuario */
        $usuario = $request->user();

        $cerrarSesionDemo->ejecutar($usuario, $request->session());

        return redirect()->route('entrada');
    }
}
