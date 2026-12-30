<?php

namespace App\Acciones;

use App\Enums\EstadoCuentaStaff;
use App\Enums\EstadoEvento;
use App\Enums\Rol;
use App\Jobs\EnviarCorreoACuentas;
use App\Mail\AsignacionAUnEvento;
use App\Mail\NuevoEvento;
use App\Models\Evento;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Abre las inscripciones de un borrador completo (007, historia 2; FR-008, FR-009, FR-011 y FR-031).
 *
 * Al guardar salen el correo 4, a los padres verificados con los avisos activados, y el correo 9, a
 * todo el staff asignado con la cuenta activa, que hasta ahora no sabía del evento (FR-021). No cuenta
 * en el límite de envíos porque ocurre una sola vez por evento.
 */
class AbrirInscripciones
{
    public function __construct(
        private RegistrarEnAuditoria $registrarEnAuditoria,
        private ContarInscripciones $contarInscripciones,
    ) {}

    /**
     * @throws AuthorizationException si ya no es un borrador.
     * @throws ValidationException si falta un dato, con el mensaje en su campo.
     */
    public function ejecutar(User $usuario, Evento $evento): Evento
    {
        return DB::transaction(function () use ($usuario, $evento): Evento {
            $evento = Evento::query()->lockForUpdate()->findOrFail($evento->id);

            if ($evento->estado !== EstadoEvento::Borrador) {
                throw new AuthorizationException;
            }

            $faltan = $evento->datosQueFaltanParaAbrir();

            if ($faltan !== []) {
                throw ValidationException::withMessages($faltan);
            }

            $evento->forceFill([
                'estado' => EstadoEvento::InscripcionesAbiertas,
                'inscripciones_abiertas_en' => now(),
            ])->save();

            $this->registrarEnAuditoria->ejecutar('evento.inscripciones_abiertas', $evento, [], $usuario);

            $confirmados = $this->contarInscripciones->ejecutar(collect([$evento]))[$evento->id]['confirmados'];

            EnviarCorreoACuentas::despuesDeGuardar(
                new NuevoEvento($evento, $evento->lugaresDisponibles($confirmados)),
                User::query()
                    ->where('rol', Rol::Padre)
                    ->whereNotNull('email_verified_at')
                    ->where('recibe_avisos', true)
                    ->orderBy('id')
                    ->pluck('id')
                    ->all(),
            );

            EnviarCorreoACuentas::despuesDeGuardar(
                new AsignacionAUnEvento($evento),
                $evento->staff()->where('estado_staff', EstadoCuentaStaff::Activa)->orderBy('users.id')->pluck('users.id')->all(),
            );

            return $evento;
        });
    }
}
