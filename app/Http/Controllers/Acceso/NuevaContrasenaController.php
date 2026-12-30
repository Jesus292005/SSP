<?php

namespace App\Http\Controllers\Acceso;

use App\Acciones\RestablecerContrasena;
use App\Enums\TipoAviso;
use App\Http\Controllers\Controller;
use App\Http\Requests\Acceso\CrearNuevaContrasenaRequest;
use App\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Password;

/**
 * "Crea una nueva contraseña" con el enlace del correo 2 (002, historia 3; research §4).
 * El enlace lleva el correo cifrado en "cuenta", nunca en claro. Funciona sin sesión o con la de la
 * misma cuenta (004, FR-019a).
 */
class NuevaContrasenaController extends Controller
{
    public function mostrar(Request $request, string $token): View|RedirectResponse
    {
        $correo = $this->descifrarCuenta($request->query('cuenta'));
        $cuenta = $correo !== null ? $this->cuentaDelEnlace($correo, $token) : null;

        if ($cuenta === null) {
            return view('acceso.enlace-no-valido');
        }

        if ($this->haySesionDeOtraCuenta($request, $cuenta)) {
            return $this->pedirQueCierreSesion($request);
        }

        return view('acceso.nueva-contrasena', ['token' => $token, 'correo' => $correo]);
    }

    public function guardar(CrearNuevaContrasenaRequest $request, RestablecerContrasena $restablecerContrasena): RedirectResponse|View
    {
        /** @var array{token: string, email: string, password: string} $credenciales */
        $credenciales = $request->safe()->only(['token', 'email', 'password']);
        $cuenta = $this->cuentaDelEnlace($credenciales['email'], $credenciales['token']);

        if ($cuenta !== null && $this->haySesionDeOtraCuenta($request, $cuenta)) {
            return $this->pedirQueCierreSesion($request);
        }

        if ($cuenta === null || $restablecerContrasena->ejecutar($credenciales) !== Password::PASSWORD_RESET) {
            return view('acceso.enlace-no-valido');
        }

        // La acción ya borró las sesiones de la cuenta. La de este navegador se cierra antes de
        // escribir el aviso; si no, el aviso se perdería con ella (004, FR-019a).
        if ($request->user() !== null) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return redirect()->route('login')->with('aviso', [
            'tipo' => TipoAviso::Exito->value,
            'titulo' => 'Tu contraseña se guardó',
            'texto' => 'Ya puedes iniciar sesión con tu nueva contraseña.',
        ]);
    }

    private function cuentaDelEnlace(string $correo, string $token): ?User
    {
        $cuenta = User::query()->where('email', $correo)->first();

        return $cuenta !== null && $cuenta->puedeEntrar() && Password::broker()->tokenExists($cuenta, $token) ? $cuenta : null;
    }

    private function haySesionDeOtraCuenta(Request $request, User $cuenta): bool
    {
        return $request->user() !== null && ! $request->user()->is($cuenta);
    }

    /**
     * Igual que ActivarCuentaController: no cambia nada y el enlace sigue sirviendo.
     */
    private function pedirQueCierreSesion(Request $request): RedirectResponse
    {
        /** @var User $usuario */
        $usuario = $request->user();

        return redirect()->route($usuario->rutaInicio())->with('aviso', [
            'tipo' => TipoAviso::Informativo->value,
            'titulo' => 'Ya tienes una sesión iniciada',
            'texto' => 'Cierra sesión para crear la contraseña de otra cuenta.',
        ]);
    }

    private function descifrarCuenta(mixed $cuentaCifrada): ?string
    {
        if (! is_string($cuentaCifrada) || $cuentaCifrada === '') {
            return null;
        }

        try {
            return Crypt::decryptString($cuentaCifrada);
        } catch (DecryptException) {
            return null;
        }
    }
}
