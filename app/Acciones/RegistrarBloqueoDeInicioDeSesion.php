<?php

namespace App\Acciones;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Fortify\LoginRateLimiter;

/**
 * Registra "sesion.bloqueada" cuando el límite de intentos de "Iniciar sesión" (FR-003) bloquea
 * una combinación de correo e IP.
 *
 * Fortify dispara Lockout en cada intento rechazado mientras dura el bloqueo; se registra solo
 * el primero. La marca en la caché dura lo mismo que el bloqueo y su clave es un hash, porque
 * la clave del limitador puede llevar el correo escrito.
 */
class RegistrarBloqueoDeInicioDeSesion
{
    public function __construct(
        private readonly RegistrarEnAuditoria $registrarEnAuditoria,
        private readonly LoginRateLimiter $limitador,
    ) {}

    /**
     * El registro va ligado a la cuenta si el correo existe y, si no, sin cuenta. Nunca guarda
     * el correo escrito.
     */
    public function ejecutar(Request $request): void
    {
        $marca = 'sesion-bloqueada|'.hash('sha256', $this->limitador->throttleKeyFor($request));

        if (! Cache::add($marca, true, max(1, $this->limitador->availableIn($request)))) {
            return;
        }

        $cuenta = User::query()
            ->where('email', Str::lower(trim((string) $request->input('email'))))
            ->first();

        DB::transaction(fn () => $this->registrarEnAuditoria->ejecutar('sesion.bloqueada', null, [], $cuenta));
    }
}
