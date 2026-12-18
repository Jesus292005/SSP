<?php

namespace App\Http\Respuestas;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Contracts\LoginResponse;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * A dónde va la persona al iniciar sesión (FR-004; research §9).
 *
 * Regresa a la página que intentaba abrir si su rol puede verla; si no, va a la página
 * inicial de su rol. Las páginas de cada rol fijan el parámetro "rol" con defaults() desde
 * la 001; se pregunta al mismo Gate acceder-como-rol que protege la ruta, para que la 003
 * (rol efectivo) no tenga que cambiar esta clase.
 */
class RespuestaInicioDeSesion implements LoginResponse
{
    /**
     * @param  Request  $request
     */
    public function toResponse($request): RedirectResponse
    {
        /** @var User $cuenta */
        $cuenta = $request->user();
        $inicio = route($cuenta->rol->rutaInicio());

        $intentada = $request->session()->pull('url.intended');

        if (! is_string($intentada) || ! $this->puedeAbrir($cuenta, $intentada)) {
            return redirect()->to($inicio);
        }

        return redirect()->to($intentada);
    }

    private function puedeAbrir(User $cuenta, string $direccion): bool
    {
        try {
            $ruta = Route::getRoutes()->match(Request::create($direccion));
        } catch (HttpException) {
            return false;
        }

        if ($ruta->isFallback) {
            return false;
        }

        $rol = $ruta->defaults['rol'] ?? null;

        return $rol === null || Gate::forUser($cuenta)->allows('acceder-como-rol', [$rol]);
    }
}
