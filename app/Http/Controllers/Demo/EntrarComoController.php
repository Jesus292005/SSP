<?php

namespace App\Http\Controllers\Demo;

use App\Acciones\IniciarSesionDemo;
use App\Enums\EstadoCuentaStaff;
use App\Enums\Rol;
use App\Http\Controllers\Controller;
use App\Http\Requests\Demo\EntrarComoRequest;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * Selector "Entrar como…" del modo demo (FR-040, FR-042). Solo existe con el modo demo
 * activo (DemoServiceProvider). Desde la 003 no lista a staff con la invitación sin aceptar ni
 * desactivada: tampoco podrían iniciar sesión (research §3).
 */
class EntrarComoController extends Controller
{
    public function mostrar(): View
    {
        $grupos = [];

        foreach (Rol::cases() as $rol) {
            $grupos[$rol->value] = User::query()
                ->where('rol', $rol)
                ->where(fn ($consulta) => $consulta->whereNull('estado_staff')->orWhereNotIn('estado_staff', EstadoCuentaStaff::sinAcceso()))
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

        return redirect()->route($usuario->rutaInicio());
    }
}
