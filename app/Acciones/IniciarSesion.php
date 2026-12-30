<?php

namespace App\Acciones;

use App\Enums\EstadoCuentaStaff;
use App\Excepciones\CuentaDesactivada;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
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
     * @throws CuentaDesactivada si la contraseña es correcta pero la cuenta de staff está desactivada.
     *
     * Un intento fallido se registra ligado a la cuenta si el correo existe y, si no, sin
     * cuenta. El correo escrito y la contraseña nunca se guardan.
     */
    public function ejecutar(string $correo, string $contrasena): ?User
    {
        $cuenta = User::query()->where('email', Str::lower(trim($correo)))->first();

        $contrasenaCorrecta = $this->contrasenaCorrecta($cuenta, $contrasena);
        $esCorrecta = $contrasenaCorrecta && $cuenta?->puedeEntrar() === true;

        // 003 (research §3): con la contraseña correcta, una cuenta de staff desactivada no entra y
        // recibe un mensaje propio. Con una incorrecta sigue el mensaje genérico, para no revelar
        // qué cuentas existen.
        if ($contrasenaCorrecta && $cuenta?->estado_staff === EstadoCuentaStaff::Desactivada) {
            DB::transaction(fn () => $this->registrarEnAuditoria->ejecutar('sesion.fallida', null, ['motivo' => 'cuenta_desactivada'], $cuenta));

            throw new CuentaDesactivada;
        }

        DB::transaction(function () use ($cuenta, $esCorrecta): void {
            if ($esCorrecta) {
                $this->registrarEnAuditoria->ejecutar('sesion.iniciada', null, ['origen' => 'contrasena'], $cuenta);

                return;
            }

            $this->registrarEnAuditoria->ejecutar('sesion.fallida', null, [], $cuenta);
        });

        return $esCorrecta ? $cuenta : null;
    }

    /**
     * Sin cuenta o sin contraseña también se calcula un hash, contra uno de relleno: así el
     * tiempo de respuesta es el mismo y no delata qué correos están registrados.
     */
    private function contrasenaCorrecta(?User $cuenta, string $contrasena): bool
    {
        if ($cuenta === null || ! $cuenta->tieneContrasena()) {
            Hash::check($contrasena, $this->hashDeRelleno());

            return false;
        }

        return Hash::check($contrasena, (string) $cuenta->password);
    }

    /**
     * Se genera una sola vez con la configuración de hashing actual (mismo costo que las
     * contraseñas reales) y se guarda en la caché para no pagar un Hash::make en cada intento.
     */
    private function hashDeRelleno(): string
    {
        return (string) Cache::rememberForever('iniciar-sesion.hash-de-relleno', fn (): string => Hash::make(Str::random(40)));
    }
}
