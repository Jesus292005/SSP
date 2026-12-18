<?php

namespace App\Listeners;

use App\Acciones\RegistrarBloqueoDeInicioDeSesion;
use Illuminate\Auth\Events\Lockout;

/**
 * Lleva a la auditoría el evento Lockout del límite de intentos de "Iniciar sesión".
 */
class AuditarBloqueoDeInicioDeSesion
{
    public function __construct(private readonly RegistrarBloqueoDeInicioDeSesion $registrarBloqueo) {}

    public function handle(Lockout $evento): void
    {
        $this->registrarBloqueo->ejecutar($evento->request);
    }
}
