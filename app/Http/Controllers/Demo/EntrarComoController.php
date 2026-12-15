<?php

namespace App\Http\Controllers\Demo;

use App\Acciones\IniciarSesionDemo;
use App\Enums\Rol;
use App\Http\Controllers\Controller;
use App\Http\Requests\Demo\EntrarComoRequest;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * Selector "Entrar como…" del modo demo (FR-040, FR-042). Solo existe con el modo demo
 * activo (DemoServiceProvider).
 */
class EntrarComoController extends Controller
{
    public function mostrar(): View
    {
        $grupos = [];

        foreach (Rol::cases() as $rol) {
            $grupos[$rol->value] = User::query()
                ->where('rol', $rol)
                ->orderBy('apellido_paterno')
                ->orderBy('nombre')
                ->get();
        }

        return view('demo.entrar-como', ['grupos' => $grupos]);
    }

    public function entrar(EntrarComoRequest $request, IniciarSesionDemo $iniciarSesionDemo): RedirectResponse
    {
        $usuario = User::findOrFail($request->integer('user_id'));

        $iniciarSesionDemo->ejecutar($usuario, $request->session());

        return redirect()->route($usuario->rol->rutaInicio());
    }
}
