<?php

namespace App\Enums;

/**
 * Estado de una suplencia (docs/estados-del-evento.md, sección 7). No se guarda:
 * lo calcula Suplencia::estado() con las fechas y la revocación.
 */
enum EstadoSuplencia: string
{
    case Programada = 'programada';
    case Vigente = 'vigente';
    case Vencida = 'vencida';
    case Revocada = 'revocada';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Programada => 'Programada',
            self::Vigente => 'Vigente',
            self::Vencida => 'Vencida',
            self::Revocada => 'Revocada',
        };
    }

    /**
     * Color de <x-etiqueta-estado>.
     */
    public function color(): string
    {
        return match ($this) {
            self::Programada => 'azul',
            self::Vigente => 'verde',
            self::Vencida, self::Revocada => 'gris',
        };
    }
}
