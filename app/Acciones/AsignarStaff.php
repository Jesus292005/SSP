<?php

namespace App\Acciones;

use App\Enums\EstadoEvento;
use App\Jobs\EnviarCorreoACuentas;
use App\Mail\AsignacionAUnEvento;
use App\Models\Evento;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

/**
 * Cambia el staff de un evento que no ha terminado (007, historia 3; FR-017 a FR-021). Con el evento
 * abierto o en curso, cada persona que se agrega con la cuenta activa recibe el correo 9, y la
 * operación cuenta una vez en el límite de envíos (FR-033). Quitar a una persona no envía correo.
 */
class AsignarStaff
{
    public function __construct(
        private SincronizarStaffDelEvento $sincronizarStaff,
        private LimitarEnviosDeLaAdministradora $limitarEnvios,
    ) {}

    /**
     * @param  list<int>  $staff
     */
    public function ejecutar(User $usuario, Evento $evento, array $staff): void
    {
        DB::transaction(function () use ($usuario, $evento, $staff): void {
            $evento = Evento::query()->lockForUpdate()->findOrFail($evento->id);

            if (! in_array($evento->estado, [EstadoEvento::Borrador, EstadoEvento::InscripcionesAbiertas, EstadoEvento::EnCurso], true)) {
                throw new AuthorizationException;
            }

            $altasActivas = $this->sincronizarStaff->ejecutar($usuario, $evento, $staff)
                ->filter(fn (User $cuenta): bool => $cuenta->esStaffActiva());

            if ($evento->estado === EstadoEvento::Borrador || $altasActivas->isEmpty()) {
                return;
            }

            $this->limitarEnvios->ejecutar($usuario, fn () => EnviarCorreoACuentas::despuesDeGuardar(
                new AsignacionAUnEvento($evento),
                $altasActivas->pluck('id')->values()->all(),
            ));
        });
    }
}
