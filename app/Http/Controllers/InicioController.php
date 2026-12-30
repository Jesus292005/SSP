<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Raíz del sistema y página provisional de cada rol (FR-018). La 007 ya reemplazó
 * la del staff con "Mis eventos"; la 005 y la 015 reemplazan las de los padres y la administradora.
 */
class InicioController extends Controller
{
    public function raiz(Request $request): RedirectResponse
    {
        $usuario = $request->user();

        if (! $usuario instanceof User) {
            return redirect()->route('login');
        }

        return redirect()->route($usuario->rutaInicio());
    }

    public function provisional(): View
    {
        return view('inicio.provisional');
    }
}
