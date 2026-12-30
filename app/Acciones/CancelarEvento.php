<?php

namespace App\Acciones;

use App\Enums\EstadoCuentaStaff;
use App\Enums\EstadoEvento;
use App\Jobs\EnviarCorreoACuentas;
use App\Mail\EventoCancelado;
use App\Models\Evento;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

/**
 * Cancela un evento con inscripciones abiertas, con un mensaje opcional (007, historia 5; FR-010 y
 * FR-011). No se puede deshacer. Los padres inscritos y el staff asignado activo reciben el correo 6.
 */
class CancelarEvento
{
    public function __construct(
        private RegistrarEnAuditoria $registrarEnAuditoria,
        private ObtenerPadresInscritos $obtenerPadresInscritos,
    ) {}

    public function ejecutar(User $usuario, Evento $evento, ?string $mensaje): void
    {
        DB::transaction(function () use ($usuario, $evento, $mensaje): void {
            $evento = Evento::query()->lockForUpdate()->findOrFail($evento->id);

            if ($evento->estado !== EstadoEvento::InscripcionesAbiertas) {
                throw new AuthorizationException;
            }

            $evento->forceFill([
                'estado' => EstadoEvento::Cancelado,
                'cancelado_en' => now(),
                'mensaje_cancelacion' => $mensaje,
            ])->save();

            $this->registrarEnAuditoria->ejecutar('evento.cancelado', $evento, ['mensaje' => $mensaje], $usuario);

            $staff = $evento->staff()->where('estado_staff', EstadoCuentaStaff::Activa)->orderBy('users.id')->pluck('users.id')->all();

            EnviarCorreoACuentas::despuesDeGuardar(
                new EventoCancelado($evento),
                [...$this->obtenerPadresInscritos->ejecutar($evento), ...$staff],
            );
        });
    }
}
