<?php

namespace App\Http\Controllers\Familias;

use App\Acciones\ActualizarDatosDeContacto;
use App\Acciones\CambiarAvisos;
use App\Acciones\CambiarContrasena;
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
            $cambioElCorreo = $actualizarDatosDeContacto->ejecutar($cuenta, $datos);
        } catch (TransportExceptionInterface) {
            return redirect()->route('verification.notice')->with('aviso', [
                'tipo' => TipoAviso::Advertencia->value,
                'titulo' => 'Guardamos tu correo, pero no pudimos enviarte el enlace',
                'texto' => 'Presiona "Reenviar correo" para recibirlo.',
            ]);
        }

        if ($cambioElCorreo) {
            return redirect()->route('verification.notice')->with('aviso', [
                'tipo' => TipoAviso::Exito->value,
                'titulo' => 'Guardamos tus datos',
                'texto' => 'Te enviamos un enlace a tu nuevo correo para verificarlo.',
            ]);
        }

        return back()->with('aviso', [
            'tipo' => TipoAviso::Exito->value,
            'titulo' => 'Guardamos tus datos',
            'texto' => 'Tus datos de contacto están actualizados.',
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
