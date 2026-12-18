<?php

namespace App\Http\Controllers\Acceso;

use App\Acciones\CrearCuentaDePadre;
use App\Enums\TipoAviso;
use App\Http\Controllers\Controller;
use App\Http\Requests\Acceso\CrearCuentaRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/**
 * "Crea tu cuenta" (002, historia 2).
 */
class RegistroController extends Controller
{
    public function mostrar(): View
    {
        return view('acceso.crear-cuenta');
    }

    public function guardar(CrearCuentaRequest $request, CrearCuentaDePadre $crearCuentaDePadre): RedirectResponse
    {
        /** @var array{nombre: string, apellido_paterno: string, apellido_materno?: string|null, email: string, telefono: string, password: string} $datos */
        $datos = $request->validated();

        try {
            $crearCuentaDePadre->ejecutar($datos, $request->session());
        } catch (TransportExceptionInterface) {
            // La cuenta ya se creó y tiene sesión; solo falló el envío del correo 1. No se
            // escribe en el log (research §12).
            return redirect()->route('verification.notice')->with('aviso', [
                'tipo' => TipoAviso::Advertencia->value,
                'titulo' => 'Tu cuenta se creó, pero no pudimos enviarte el correo',
                'texto' => 'Presiona "Reenviar correo" para recibir el enlace de verificación.',
            ]);
        }

        return redirect()->route('verification.notice')->with('aviso', [
            'tipo' => TipoAviso::Exito->value,
            'titulo' => 'Tu cuenta se creó',
            'texto' => 'Te enviamos un correo para verificar tu dirección.',
        ]);
    }
}
