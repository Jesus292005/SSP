<?php

namespace App\Acciones;

use App\Models\Suplencia;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Quita una suplencia programada o vigente (003, historia 5; FR-022). La persona pierde los
 * permisos en su siguiente petición, porque el rol efectivo se calcula cada vez. No envía correo
 * (FR-031a).
 */
class QuitarSuplencia
{
    public function __construct(private RegistrarEnAuditoria $registrarEnAuditoria) {}

    public function ejecutar(User $administradora, Suplencia $suplencia): void
    {
        DB::transaction(function () use ($administradora, $suplencia): void {
            $suplencia->forceFill([
                'revocada_en' => now(),
                'revocada_por' => $administradora->id,
            ])->save();

            $this->registrarEnAuditoria->ejecutar('suplencia.revocada', $suplencia, ['motivo' => 'quitada'], $administradora);
        });
    }
}
