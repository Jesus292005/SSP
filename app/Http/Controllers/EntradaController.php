<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

/**
 * Entrada provisional del sistema mientras no exista iniciar sesión (FR-053).
 * La 002 la reemplaza por la pantalla de iniciar sesión.
 */
class EntradaController extends Controller
{
    public function __invoke(): View
    {
        return view('entrada.provisional');
    }
}
