<?php

namespace App\Acciones;

use App\Enums\EstadoEvento;
use App\Models\Evento;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Crea un evento en borrador con su staff y, si se pide, abre sus inscripciones en la misma operación
 * (007, historias 1 y 2; FR-002, FR-003 y FR-035). En borrador no se envía ningún correo.
 */
class CrearEvento
{
    public function __construct(
        private RegistrarEnAuditoria $registrarEnAuditoria,
        private SincronizarStaffDelEvento $sincronizarStaff,
        private AbrirInscripciones $abrirInscripciones,
    ) {}

    /**
     * @param  array{nombre: string|null, fecha: string, hora_inicio: string|null, hora_fin: string|null, lugar: string|null, tematica: string|null, que_llevar: string|null, cupo: int}  $datos
     * @param  list<int>  $staff
     */
    public function ejecutar(User $usuario, array $datos, array $staff, bool $abrir): Evento
    {
        return DB::transaction(function () use ($usuario, $datos, $staff, $abrir): Evento {
            $evento = new Evento([
                ...$datos,
                'nombre' => $datos['nombre'] ?? Evento::nombrePorFecha(Carbon::parse($datos['fecha'])),
            ]);
            $evento->forceFill([
                'estado' => EstadoEvento::Borrador,
                'token_entrada' => Str::random(64),
                'secreto_salida' => Str::random(64),
                'creado_por' => $usuario->id,
            ])->save();

            $this->registrarEnAuditoria->ejecutar('evento.creado', $evento, $evento->datosParaAuditar(), $usuario);
            $this->sincronizarStaff->ejecutar($usuario, $evento, $staff);

            if ($abrir) {
                $this->abrirInscripciones->ejecutar($usuario, $evento);
            }

            return $evento;
        });
    }
}
