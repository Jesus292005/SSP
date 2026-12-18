<?php

namespace App\Acciones;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Revisa el correo y la contraseña de "Iniciar sesión" y registra el resultado en la
 * auditoría (specs/002-acceso-y-cuentas/research.md §3; FR-001, FR-002, FR-032 y FR-033).
 *
 * La llama Fortify::authenticateUsing(). Fortify inicia la sesión solo si recibe la cuenta,
 * así que el registro se escribe antes: si la auditoría falla, se lanza AuditoriaNoRegistrada
 * y no queda ninguna sesión sin registro.
 */
class IniciarSesion
{
    public function __construct(private readonly RegistrarEnAuditoria $registrarEnAuditoria) {}

    /**
     * Devuelve la cuenta si las credenciales son correctas, o null.
     *
     * Un intento fallido se registra ligado a la cuenta si el correo existe y, si no, sin
     * cuenta. El correo escrito y la contraseña nunca se guardan.
     */
    public function ejecutar(string $correo, string $contrasena): ?User
    {
        $cuenta = User::query()->where('email', Str::lower(trim($correo)))->first();

        $esCorrecta = $cuenta !== null
            && $cuenta->tieneContrasena()
            && Hash::check($contrasena, (string) $cuenta->password);

        DB::transaction(function () use ($cuenta, $esCorrecta): void {
            if ($esCorrecta) {
                $this->registrarEnAuditoria->ejecutar('sesion.iniciada', null, ['origen' => 'contrasena'], $cuenta);

                return;
            }

            $this->registrarEnAuditoria->ejecutar('sesion.fallida', null, [], $cuenta);
        });

        return $esCorrecta ? $cuenta : null;
    }
}
