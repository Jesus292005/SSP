<?php

namespace App\Enums;

/**
 * Roles del sistema. Es el único catálogo de roles (FR-010).
 *
 * La suplencia no es un caso de este enum: la calcula la 003 sobre un staff.
 */
enum Rol: string
{
    case Administradora = 'administradora';
    case Staff = 'staff';
    case Padre = 'padre';

    /**
     * Texto bajo el nombre del programa en el menú lateral.
     */
    public function subtituloMenu(): string
    {
        return match ($this) {
            self::Administradora => 'FIAD · UABC',
            self::Staff => 'Staff',
            self::Padre => 'Familias',
        };
    }

    /**
     * Texto bajo el nombre del usuario en el pie del menú.
     */
    public function descripcion(): string
    {
        return match ($this) {
            self::Administradora => 'Encargada del programa',
            self::Staff => 'Staff',
            self::Padre => 'Cuenta de familia',
        };
    }

    /**
     * Nombre de la ruta inicial del rol. Las funcionalidades 005, 007 y 015 la cambian
     * cuando reemplazan la página provisional de su rol (FR-018).
     */
    public function rutaInicio(): string
    {
        return match ($this) {
            self::Administradora => 'administracion.inicio',
            self::Staff => 'staff.inicio',
            self::Padre => 'familias.inicio',
        };
    }
}
