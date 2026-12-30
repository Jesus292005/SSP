<?php

namespace App\Http\Controllers\Acceso;

use App\Acciones\CrearCuentaDePadreConGoogle;
use App\Enums\TipoAviso;
use App\Google\ProcesoConGoogle;
use App\Http\Controllers\Controller;
use App\Http\Requests\Acceso\CompletarDatosRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * "Completa tus datos" después de elegir una cuenta de Google sin cuenta en el sistema (004,
 * historia 2). La cuenta se crea hasta que la persona envía sus datos.
 */
class CompletarRegistroController extends Controller
{
    public function mostrar(Request $request): View|RedirectResponse
    {
        $google = (new ProcesoConGoogle($request->session()))->registro();

        return $google === null
            ? redirect()->route('registro')
            : view('acceso.completar-datos', ['google' => $google]);
    }

    public function guardar(CompletarDatosRequest $request, CrearCuentaDePadreConGoogle $crearCuenta): RedirectResponse
    {
        $proceso = new ProcesoConGoogle($request->session());
        $google = $proceso->registro();

        if ($google === null) {
            return redirect()->route('registro');
        }

        /** @var array{nombre: string, apellido_paterno: string, apellido_materno?: string|null, telefono: string} $datos */
        $datos = $request->validated();

        try {
            $crearCuenta->ejecutar($google, $datos, $request->session());
        } catch (UniqueConstraintViolationException) {
            $proceso->olvidarRegistro();

            return redirect()->route('login')->with('aviso', [
                'tipo' => TipoAviso::Advertencia->value,
                'titulo' => 'Ya existe una cuenta con esos datos',
                'texto' => 'Inicia sesión con Google o con tu contraseña.',
            ]);
        }

        $proceso->olvidarRegistro();

        return redirect()->route('familias.inicio')->with('aviso', [
            'tipo' => TipoAviso::Exito->value,
            'titulo' => 'Tu cuenta se creó',
            'texto' => 'Desde ahora entras con "Continuar con Google".',
        ]);
    }
}
