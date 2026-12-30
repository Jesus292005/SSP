<?php

namespace App\Acciones;

use App\Models\Evento;

/**
 * Cuentas de los padres con hijos confirmados o en lista de espera en un evento, sin repetir: quien
 * tiene varios hijos recibe un solo correo (007, FR-031; research §2). Se resuelve con el contenedor.
 *
 * LO QUE COMPLETA LA 008: todavía no existe la tabla de inscripciones, así que devuelve una lista
 * vacía. La 008 cambia solo el cuerpo de este método.
 */
class ObtenerPadresInscritos
{
    /**
     * @return list<int>
     */
    public function ejecutar(Evento $evento): array
    {
        return [];
    }
}
