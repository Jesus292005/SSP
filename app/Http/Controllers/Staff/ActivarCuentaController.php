<?php

namespace App\Http\Controllers\Staff;

use App\Acciones\ActivarCuentaDeStaff;
use App\Enums\EstadoCuentaStaff;
use App\Enums\OrigenConGoogle;
use App\Enums\TipoAviso;
use App\Excepciones\EnlaceDeActivacionNoValido;
use App\Google\Google;
use App\Google\ProcesoConGoogle;
use App\Http\Controllers\Controller;
use App\Http\Requests\Staff\ActivarCuentaRequest;
use App\Models\InvitacionStaff;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\RedirectResponse as RedireccionAGoogle;

/**
 * "Activa tu cuenta" desde el enlace del correo 3 (003, historia 1; research §5; contracts/rutas.md).
 *
 * Revisa, en orden, la firma, la invitación por su huella, si ya se usó, si venció y el estado de
 * la cuenta. Cualquier falla muestra "Este enlace ya no es válido" con código 200, sin decir cuál
 * fue. La ruta no usa `guest`: con una sesión iniciada se avisa en lugar de redirigir sin más.
 */
class ActivarCuentaController extends Controller
{
    public function mostrar(Request $request, string $token): View|RedirectResponse
    {
        if ($request->user() !== null) {
            return $this->redirigirConSesion($request->user());
        }

        $invitacion = $this->invitacionValida($request, $token);

        if ($invitacion === null) {
            return view('staff.enlace-no-valido');
        }

        return view('staff.activar-cuenta', [
            'correo' => $invitacion->user->email,
            'accion' => $request->fullUrl(),
            'accionGoogle' => URL::temporarySignedRoute('staff.activar.google', $invitacion->expira_en, ['token' => $token]),
        ]);
    }

    /**
     * Guarda el id de la invitación y manda a Google; GoogleController activa la cuenta al regresar
     * (004, historia 3). El token no sale del sistema (FR-025).
     */
    public function continuarConGoogle(Request $request, string $token, Google $google): View|RedirectResponse|RedireccionAGoogle
    {
        abort_unless(Google::estaConfigurado(), 404);

        if ($request->user() !== null) {
            return $this->redirigirConSesion($request->user());
        }

        $invitacion = $this->invitacionValida($request, $token);

        if ($invitacion === null) {
            return view('staff.enlace-no-valido');
        }

        (new ProcesoConGoogle($request->session()))->iniciar(
            OrigenConGoogle::Activacion,
            $invitacion->id,
            URL::temporarySignedRoute('staff.activar', $invitacion->expira_en, ['token' => $token]),
        );

        return $google->redirigir();
    }

    public function guardar(Request $request, string $token, ActivarCuentaDeStaff $activarCuenta): View|RedirectResponse
    {
        if ($request->user() !== null) {
            return $this->redirigirConSesion($request->user());
        }

        $invitacion = $this->invitacionValida($request, $token);

        if ($invitacion === null) {
            return view('staff.enlace-no-valido');
        }

        // Se valida después de revisar el enlace: un enlace que no sirve no muestra errores del formulario.
        /** @var string $contrasena */
        $contrasena = app(ActivarCuentaRequest::class)->validated('password');

        try {
            $cuenta = $activarCuenta->ejecutar($invitacion, $contrasena);
        } catch (EnlaceDeActivacionNoValido) {
            return view('staff.enlace-no-valido');
        }

        Auth::guard('web')->login($cuenta);
        $request->session()->regenerate();

        return redirect()->route('staff.cuenta-activada')->with('cuenta_activada', true);
    }

    private function invitacionValida(Request $request, string $token): ?InvitacionStaff
    {
        if (! $request->hasValidSignature()) {
            return null;
        }

        $invitacion = InvitacionStaff::query()
            ->with('user')
            ->where('token_hash', InvitacionStaff::huella($token))
            ->first();

        if ($invitacion === null || $invitacion->usada_en !== null || $invitacion->estaVencida()) {
            return null;
        }

        return $invitacion->user->estado_staff === EstadoCuentaStaff::InvitacionEnviada ? $invitacion : null;
    }

    private function redirigirConSesion(User $usuario): RedirectResponse
    {
        return redirect()->route($usuario->rutaInicio())->with('aviso', [
            'tipo' => TipoAviso::Informativo->value,
            'titulo' => 'Ya tienes una sesión iniciada',
            'texto' => 'Cierra sesión para activar otra cuenta.',
        ]);
    }
}
