<?php

namespace App\Acciones;

use App\Enums\EstadoEvento;
use App\Models\Evento;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

/**
 * Elimina de forma definitiva un borrador con sus asignaciones (007, FR-007). La auditoría se registra
 * antes de borrar y conserva el nombre y la fecha.
 */
class EliminarEvento
{
    public function __construct(private RegistrarEnAuditoria $registrarEnAuditoria) {}

    public function ejecutar(User $usuario, Evento $evento): void
    {
        DB::transaction(function () use ($usuario, $evento): void {
            $evento = Evento::query()->lockForUpdate()->findOrFail($evento->id);

            if ($evento->estado !== EstadoEvento::Borrador) {
                throw new AuthorizationException;
            }

            $this->registrarEnAuditoria->ejecutar('evento.eliminado', $evento, [
                'nombre' => $evento->nombre,
                'fecha' => $evento->fecha->format('Y-m-d'),
            ], $usuario);

            $evento->delete();
        });
    }
}
