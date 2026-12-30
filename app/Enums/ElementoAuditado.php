<?php

namespace App\Enums;

use App\Models\Evento;
use App\Models\Suplencia;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Tipos de elemento afectado que guarda la auditoría en `entidad_tipo` (016, FR-009; research §2 y §4).
 *
 * El valor es el nombre corto del modelo, como lo guarda RegistrarEnAuditoria. La funcionalidad que
 * registre acciones sobre otro modelo lo agrega aquí.
 */
enum ElementoAuditado: string
{
    case Cuenta = 'User';
    case Evento = 'Evento';
    case Suplencia = 'Suplencia';

    /**
     * @return class-string<Model>
     */
    public function modelo(): string
    {
        return match ($this) {
            self::Cuenta => User::class,
            self::Evento => Evento::class,
            self::Suplencia => Suplencia::class,
        };
    }

    /**
     * Para el enlace "Ver todo lo de este evento".
     */
    public function conDemostrativo(): string
    {
        return match ($this) {
            self::Cuenta => 'esta cuenta',
            self::Evento => 'este evento',
            self::Suplencia => 'esta suplencia',
        };
    }

    public function textoSiNoExiste(): string
    {
        return match ($this) {
            self::Cuenta => 'Cuenta eliminada',
            self::Evento => 'Evento eliminado',
            self::Suplencia => 'Suplencia eliminada',
        };
    }

    /**
     * Si sus campos se guardan con su valor. En ese caso un valor nulo es un dato vacío; en los demás,
     * un dato personal que no se guarda (FR-008 y FR-019).
     */
    public function guardaValores(): bool
    {
        return $this === self::Evento;
    }
}
