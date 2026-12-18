<?php

namespace App\Acciones;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Cierra las sesiones abiertas de una cuenta en otros dispositivos (research §8). Las sesiones
 * viven en la tabla sessions (SESSION_DRIVER=database), así que basta con borrar sus filas.
 *
 * No escribe en la auditoría: la registra la acción que la llama, dentro de su transacción.
 */
class CerrarOtrasSesiones
{
    /**
     * @param  string|null  $sesionActual  Sesión que se conserva; nula para cerrarlas todas.
     * @return int Cuántas sesiones se cerraron.
     */
    public function ejecutar(User $cuenta, ?string $sesionActual = null): int
    {
        return DB::table('sessions')
            ->where('user_id', $cuenta->getKey())
            ->when($sesionActual !== null, fn ($consulta) => $consulta->where('id', '!=', $sesionActual))
            ->delete();
    }
}
