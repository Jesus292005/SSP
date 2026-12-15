<?php

namespace App\Http\Controllers;

use App\Demo\ModoDemo;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * Entrada provisional del sistema mientras no exista iniciar sesión (FR-053).
 * Con el modo demo activo, la entrada es el selector "Entrar como…". La 002 la reemplaza
 * por la pantalla de iniciar sesión.
 */
class EntradaController extends Controller
{
    public function __invoke(): View|RedirectResponse
    {
        if (ModoDemo::estaActivo()) {
            return redirect()->route('demo.selector');
        }

        return view('entrada.provisional');
    }
}
