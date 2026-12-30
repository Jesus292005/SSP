<?php

namespace App\Http\Controllers\Familias;

use App\Acciones\ActualizarDatosDeContacto;
use App\Acciones\CambiarAvisos;
use App\Acciones\CambiarContrasena;
use App\Acciones\CancelarCambioDeCorreo;
use App\Acciones\EnviarEnlaceParaCrearContrasena;
use App\Enums\TipoAviso;
use App\Http\Controllers\Controller;
use App\Http\Requests\Familias\ActualizarDatosDeContactoRequest;
use App\Http\Requests\Familias\CambiarAvisosRequest;
use App\Http\Requests\Familias\CambiarContrasenaRequest;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/**
 * "Mi cuenta" del padre (002, historia 4). Las rutas exigen sesión, correo verificado y el
 * Gate acceder-como-rol con el rol padre.
 */
class MiCuentaController extends Controller
{
    public function mostrar(Request $request): View
    {
        return view('familias.mi-cuenta', ['cuenta' => $request->user()]);
    }

    public function actualizarDatos(ActualizarDatosDeContactoRequest $request, ActualizarDatosDeContacto $actualizarDatosDeContacto): RedirectResponse
    {
        /** @var User $cuenta */
        $cuenta = $request->user();
        /** @var array{nombre: string, apellido_paterno: string, apellido_materno: string|null, telefono: string, email: string} $datos */
        $datos = $request->safe()->only(['nombre', 'apellido_paterno', 'apellido_materno', 'telefono', 'email']);

        try {
            $pidioOtroCorreo = $actualizarDatosDeContacto->ejecutar($cuenta, $datos);
        } catch (TransportExceptionInterface) {
            return back()->with('aviso', [
                'tipo' => TipoAviso::Advertencia->value,
                'titulo' => 'Guardamos tus datos, pero no pudimos enviarte el enlace',
                'texto' => 'Presiona "Reenviar correo" para recibirlo.',
            ]);
        }

        if ($pidioOtroCorreo) {
            return back()->with('aviso', [
                'tipo' => TipoAviso::Exito->value,
                'titulo' => 'Verifica tu correo nuevo',
                'texto' => 'Te enviamos un enlace. Mientras tanto, sigues usando el anterior.',
            ]);
        }

        return back()->with('aviso', [
            'tipo' => TipoAviso::Exito->value,
            'titulo' => 'Guardamos tus datos',
            'texto' => 'Tus datos de contacto están actualizados.',
        ]);
    }

    public function reenviarCorreoPendiente(Request $request): RedirectResponse
    {
        /** @var User $cuenta */
        $cuenta = $request->user();

        if ($cuenta->correo_pendiente === null) {
            return back();
        }

        $cuenta->enviarVerificacionDelCorreoPendiente();

        return back()->with('aviso', [
            'tipo' => TipoAviso::Exito->value,
            'titulo' => 'Te enviamos un correo nuevo',
            'texto' => 'Abre el enlace para verificar tu correo nuevo.',
        ]);
    }

    public function cancelarCambioDeCorreo(Request $request, CancelarCambioDeCorreo $cancelarCambioDeCorreo): RedirectResponse
    {
        /** @var User $cuenta */
        $cuenta = $request->user();

        if (! $cancelarCambioDeCorreo->ejecutar($cuenta)) {
            return back();
        }

        return back()->with('aviso', [
            'tipo' => TipoAviso::Exito->value,
            'titulo' => 'Cancelamos el cambio',
            'texto' => 'Tu correo sigue siendo el mismo.',
        ]);
    }

    public function enviarEnlaceParaCrearContrasena(Request $request, EnviarEnlaceParaCrearContrasena $enviarEnlace): RedirectResponse
    {
        /** @var User $cuenta */
        $cuenta = $request->user();

        return back()->with('aviso', $enviarEnlace->ejecutar($cuenta)
            ? [
                'tipo' => TipoAviso::Exito->value,
                'titulo' => 'Te enviamos un correo',
                'texto' => 'Abre el enlace para crear tu contraseña. Vence en 60 minutos.',
            ]
            : [
                'tipo' => TipoAviso::Advertencia->value,
                'titulo' => 'Espera un minuto',
                'texto' => 'Acabamos de enviarte un enlace. Revisa tu correo antes de pedir otro.',
            ]);
    }

    public function cambiarContrasena(CambiarContrasenaRequest $request, CambiarContrasena $cambiarContrasena): RedirectResponse
    {
        /** @var User $cuenta */
        $cuenta = $request->user();

        $cambiarContrasena->ejecutar($cuenta, $request->string('password')->toString(), $request->session()->getId());

        return back()->with('aviso', [
            'tipo' => TipoAviso::Exito->value,
            'titulo' => 'Cambiamos tu contraseña',
            'texto' => 'Cerramos las sesiones abiertas en otros dispositivos.',
        ]);
    }

    public function cambiarAvisos(CambiarAvisosRequest $request, CambiarAvisos $cambiarAvisos): RedirectResponse
    {
        /** @var User $cuenta */
        $cuenta = $request->user();
        $recibeAvisos = $request->boolean('recibe_avisos');

        $cambiarAvisos->ejecutar($cuenta, $recibeAvisos);

        return back()->with('aviso', [
            'tipo' => TipoAviso::Exito->value,
            'titulo' => 'Guardamos tu preferencia',
            'texto' => $recibeAvisos
                ? 'Te avisaremos por correo cuando se publique un evento nuevo.'
                : 'Ya no te avisaremos por correo de los eventos nuevos.',
        ]);
    }
}
