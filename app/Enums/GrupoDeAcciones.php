<?php

namespace App\Enums;

/**
 * Grupos en los que se ordenan las acciones de la auditoría para filtrarlas (016, FR-005).
 */
enum GrupoDeAcciones: string
{
    case Sesiones = 'sesiones';
    case Cuentas = 'cuentas';
    case Staff = 'staff';
    case Eventos = 'eventos';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Sesiones => 'Sesiones',
            self::Cuentas => 'Cuentas',
            self::Staff => 'Staff y suplencias',
            self::Eventos => 'Eventos',
        };
    }

    /**
     * @return list<AccionAuditada>
     */
    public function acciones(): array
    {
        return array_values(array_filter(
            AccionAuditada::cases(),
            fn (AccionAuditada $accion): bool => $accion->grupo() === $this,
        ));
    }
}
