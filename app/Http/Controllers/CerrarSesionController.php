<?php

namespace App\Http\Controllers;

use App\Acciones\CerrarSesion;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * "Cerrar sesión" del menú lateral (002, FR-006). Solo acepta POST con token CSRF.
 */
class CerrarSesionController extends Controller
{
    public function __invoke(Request $request, CerrarSesion $cerrarSesion): RedirectResponse
    {
        $usuario = $request->user();

        if ($usuario instanceof User) {
            $cerrarSesion->ejecutar($usuario, $request->session());
        }

        return redirect()->route('login');
    }
}
