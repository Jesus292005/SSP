<?php

namespace App\Acciones;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Activa o desactiva los avisos de nuevos eventos del padre (002, historia 4; FR-028). La 008
 * usa User::recibe_avisos para decidir a quién envía el correo de evento publicado.
 */
class CambiarAvisos
{
    public function __construct(private readonly RegistrarEnAuditoria $registrarEnAuditoria) {}

    public function ejecutar(User $cuenta, bool $recibeAvisos): void
    {
        DB::transaction(function () use ($cuenta, $recibeAvisos): void {
            $cuenta->recibe_avisos = $recibeAvisos;
            $cuenta->save();

            $this->registrarEnAuditoria->ejecutar('avisos.cambiados', $cuenta, ['recibe_avisos' => $recibeAvisos], $cuenta);
        });
    }
}
