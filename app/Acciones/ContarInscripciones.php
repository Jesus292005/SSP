<?php

namespace App\Acciones;

use App\Models\Evento;
use Illuminate\Support\Collection;

/**
 * Cuenta los confirmados y la lista de espera de varios eventos con una sola consulta (007,
 * research §2). Siempre se resuelve con el contenedor, para que las pruebas puedan sustituirla.
 *
 * LO QUE COMPLETA LA 008: todavía no existe la tabla de inscripciones, así que devuelve ceros. La 008
 * cambia solo el cuerpo de este método. Al confirmar una inscripción debe bloquear primero la fila
 * del evento (lockForUpdate), como las acciones de la 007, para que el cupo no falle con dos
 * peticiones a la vez.
 */
class ContarInscripciones
{
    /**
     * @param  Collection<int, Evento>  $eventos
     * @return array<int, array{confirmados: int, en_espera: int}> Por id del evento; incluye a todos.
     */
    public function ejecutar(Collection $eventos): array
    {
        return $eventos
            ->mapWithKeys(fn (Evento $evento): array => [$evento->id => ['confirmados' => 0, 'en_espera' => 0]])
            ->all();
    }
}
