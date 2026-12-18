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
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Password;

/**
 * "Crea una nueva contraseña" con el enlace del correo 2 (002, historia 3; research §4).
 * El enlace lleva el correo cifrado en "cuenta", nunca en claro.
 */
class NuevaContrasenaController extends Controller
{
    public function mostrar(Request $request, string $token): View
    {
        $correo = $this->descifrarCuenta($request->query('cuenta'));
        $cuenta = $correo !== null ? User::query()->where('email', $correo)->first() : null;

        if ($cuenta === null || ! Password::broker()->tokenExists($cuenta, $token)) {
            return view('acceso.enlace-no-valido');
        }

        return view('acceso.nueva-contrasena', ['token' => $token, 'correo' => $correo]);
    }

    public function guardar(CrearNuevaContrasenaRequest $request, RestablecerContrasena $restablecerContrasena): RedirectResponse|View
    {
        /** @var array{token: string, email: string, password: string} $credenciales */
        $credenciales = $request->safe()->only(['token', 'email', 'password']);

        if ($restablecerContrasena->ejecutar($credenciales) !== Password::PASSWORD_RESET) {
            return view('acceso.enlace-no-valido');
        }

        return redirect()->route('login')->with('aviso', [
            'tipo' => TipoAviso::Exito->value,
            'titulo' => 'Tu contraseña se guardó',
            'texto' => 'Ya puedes iniciar sesión con tu nueva contraseña.',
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
