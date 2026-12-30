<?php

namespace App\Http\Controllers\Acceso;

use App\Acciones\ActivarCuentaDeStaff;
use App\Acciones\EntrarConGoogle;
use App\Enums\MotivoDeRechazoConGoogle;
use App\Enums\OrigenConGoogle;
use App\Enums\TipoAviso;
use App\Excepciones\EnlaceDeActivacionNoValido;
use App\Excepciones\EntradaConGoogleRechazada;
use App\Excepciones\GoogleNoDisponible;
use App\Google\CuentaDeGoogle;
use App\Google\Google;
use App\Google\ProcesoConGoogle;
use App\Http\Controllers\Controller;
use App\Http\Requests\Acceso\ContinuarConGoogleRequest;
use App\Http\Respuestas\RespuestaInicioDeSesion;
use App\Models\InvitacionStaff;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Two\InvalidStateException;
use Symfony\Component\HttpFoundation\RedirectResponse as RedireccionAGoogle;

/**
 * "Continuar con Google" (004; contracts/rutas.md, "Regreso").
 */
class GoogleController extends Controller
{
    public function continuar(ContinuarConGoogleRequest $request, Google $google): RedireccionAGoogle
    {
        (new ProcesoConGoogle($request->session()))->iniciar($request->origen());

        return $google->redirigir();
    }

    public function regresar(
        Request $request,
        Google $google,
        EntrarConGoogle $entrarConGoogle,
        ActivarCuentaDeStaff $activarCuentaDeStaff,
    ): RedirectResponse|View {
        abort_unless(Google::estaConfigurado(), 404);

        $procesoConGoogle = new ProcesoConGoogle($request->session());
        $proceso = $procesoConGoogle->tomar();

        if ($proceso === null) {
            return $this->regresoNoValido();
        }

        $origen = $proceso['origen'];
        $direccion = match ($origen) {
            OrigenConGoogle::IniciarSesion => route('login'),
            OrigenConGoogle::Registro => route('registro'),
            OrigenConGoogle::Activacion => (string) $proceso['direccion'],
        };

        if ($request->query('error') === 'access_denied') {
            // Socialite los guarda al salir y aquí ya no los lee.
            $request->session()->forget(['state', 'code_verifier']);

            return redirect()->to($direccion)->with('aviso', [
                'tipo' => TipoAviso::Informativo->value,
                'titulo' => 'No continuaste con Google',
                'texto' => 'Puedes intentarlo otra vez o usar tu correo y contraseña.',
            ]);
        }

        try {
            if ($request->filled('error')) {
                throw new GoogleNoDisponible;
            }

            $cuentaDeGoogle = $google->leerCuenta();

            if (! $cuentaDeGoogle->correoVerificado) {
                throw new EntradaConGoogleRechazada(MotivoDeRechazoConGoogle::CorreoNoConfirmadoPorGoogle);
            }

            if ($origen === OrigenConGoogle::Activacion) {
                return $this->activar($request, $cuentaDeGoogle, $proceso['invitacion'], $activarCuentaDeStaff);
            }

            $cuenta = $entrarConGoogle->ejecutar($cuentaDeGoogle, $origen);
        } catch (InvalidStateException) {
            return $this->regresoNoValido();
        } catch (GoogleNoDisponible $error) {
            report($error);

            return redirect()->to($direccion)->with('aviso', [
                'tipo' => TipoAviso::Error->value,
                'titulo' => 'Google no está disponible',
                'texto' => 'Inténtalo de nuevo en unos minutos o usa tu correo y contraseña.',
            ]);
        } catch (EntradaConGoogleRechazada $rechazo) {
            // Los rechazos de una cuenta existente se explican en "Iniciar sesión", también si la
            // persona venía de "Crea tu cuenta".
            $destino = $rechazo->motivo === MotivoDeRechazoConGoogle::CorreoNoConfirmadoPorGoogle || $origen === OrigenConGoogle::Activacion
                ? $direccion
                : route('login');

            return redirect()->to($destino)->with('rechazo_google', $rechazo->motivo->value);
        }

        if ($cuenta === null) {
            $procesoConGoogle->guardarRegistro($cuentaDeGoogle);

            return redirect()->route('registro.completar');
        }

        return $this->entrar($request, $cuenta);
    }

    private function entrar(Request $request, User $cuenta): RedirectResponse
    {
        $seAnuloLaContrasena = $cuenta->wasChanged('password');

        // Sin "Recordarme": la sesión vence a los 60 minutos, igual que con contraseña (FR-006).
        Auth::guard('web')->login($cuenta);
        $request->session()->regenerate();

        $respuesta = (new RespuestaInicioDeSesion)->toResponse($request);

        return $seAnuloLaContrasena
            ? $respuesta->with('aviso', [
                'tipo' => TipoAviso::Advertencia->value,
                'titulo' => 'Vinculamos tu cuenta con Google',
                'texto' => 'Por seguridad quitamos la contraseña anterior. Puedes crear otra en Mi cuenta.',
            ])
            : $respuesta;
    }

    /**
     * La invitación se vuelve a revisar aquí: pudo vencer, usarse, reenviarse o cancelarse mientras
     * la persona estaba en Google (FR-023).
     */
    private function activar(Request $request, CuentaDeGoogle $google, ?int $idDeInvitacion, ActivarCuentaDeStaff $activarCuentaDeStaff): RedirectResponse|View
    {
        $invitacion = InvitacionStaff::query()->find($idDeInvitacion);

        if ($invitacion === null) {
            return view('staff.enlace-no-valido');
        }

        try {
            $cuenta = $activarCuentaDeStaff->ejecutar($invitacion, google: $google);
        } catch (EnlaceDeActivacionNoValido) {
            return view('staff.enlace-no-valido');
        }

        Auth::guard('web')->login($cuenta);
        $request->session()->regenerate();

        return redirect()->route('staff.cuenta-activada')->with('cuenta_activada', true);
    }

    private function regresoNoValido(): RedirectResponse
    {
        return redirect()->route('login')->with('aviso', [
            'tipo' => TipoAviso::Error->value,
            'titulo' => 'No pudimos continuar con Google',
            'texto' => 'Vuelve a intentarlo desde esta página.',
        ]);
    }
}
