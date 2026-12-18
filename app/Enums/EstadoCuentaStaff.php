<?php

namespace App\Enums;

/**
 * Estado de una cuenta de staff (docs/estados-del-evento.md, sección 6).
 * Solo lo tienen las cuentas con rol staff; en las demás, users.estado_staff es nulo.
 */
enum EstadoCuentaStaff: string
{
    case InvitacionEnviada = 'invitacion_enviada';
    case Activa = 'activa';
    case Desactivada = 'desactivada';

    /**
     * Texto de la etiqueta de estado en la lista de staff.
     */
    public function etiqueta(): string
    {
        return match ($this) {
            self::InvitacionEnviada => 'Invitación enviada',
            self::Activa => 'Activa',
            self::Desactivada => 'Desactivada',
        };
    }

    /**
     * Color de <x-etiqueta-estado>.
     */
    public function color(): string
    {
        return match ($this) {
            self::InvitacionEnviada => 'azul',
            self::Activa => 'verde',
            self::Desactivada => 'gris',
        };
    }

    /**
     * Posición en la lista: activas, invitaciones enviadas y desactivadas (FR-011).
     */
    public function orden(): int
    {
        return match ($this) {
            self::Activa => 1,
            self::InvitacionEnviada => 2,
            self::Desactivada => 3,
        };
    }

    /**
     * Estados con los que una cuenta de staff no puede entrar, como texto para consultas
     * ("Entrar como…" del modo demo).
     *
     * @return list<string>
     */
    public static function sinAcceso(): array
    {
        return [self::InvitacionEnviada->value, self::Desactivada->value];
    }
}
