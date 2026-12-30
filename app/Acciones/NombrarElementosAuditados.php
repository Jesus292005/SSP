<?php

namespace App\Acciones;

use App\Enums\ElementoAuditado;
use App\Models\Evento;
use App\Models\Suplencia;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Nombres actuales de los elementos de la auditoría, con una consulta por tipo (016, FR-009; research §2).
 * Los que ya no existen no aparecen en el resultado.
 */
class NombrarElementosAuditados
{
    /**
     * @param  array<string, list<int>>  $identificadores  Por valor de ElementoAuditado.
     * @return array<string, array<int, string>>
     */
    public function ejecutar(array $identificadores): array
    {
        $nombres = [];

        foreach ($identificadores as $tipo => $ids) {
            $modelo = ElementoAuditado::from($tipo)->modelo();
            $consulta = $modelo::query()->whereKey(array_values(array_unique($ids)));

            if ($modelo === Suplencia::class) {
                $consulta->with('user');
            }

            $nombres[$tipo] = $consulta->get()
                ->mapWithKeys(fn (Model $elemento): array => [(int) $elemento->getKey() => $this->nombre($elemento)])
                ->all();
        }

        return $nombres;
    }

    private function nombre(Model $elemento): string
    {
        return match (true) {
            $elemento instanceof User => $elemento->nombreCompleto(),
            $elemento instanceof Evento => $elemento->nombre,
            $elemento instanceof Suplencia => 'Suplencia de '.$elemento->user->nombreCompleto(),
            default => class_basename($elemento).' '.$elemento->getKey(),
        };
    }
}
