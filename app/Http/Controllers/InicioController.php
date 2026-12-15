<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Raíz del sistema y página provisional de cada rol (FR-018). Las funcionalidades 005,
 * 007 y 015 reemplazan la página provisional de su rol.
 */
class InicioController extends Controller
{
    public function raiz(Request $request): RedirectResponse
    {
        $usuario = $request->user();

        if (! $usuario instanceof User) {
            return redirect()->route('entrada');
        }

        return redirect()->route($usuario->rol->rutaInicio());
    }

    public function provisional(): View
    {
        return view('inicio.provisional');
    }
}
