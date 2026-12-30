<?php

namespace App\Enums;

/**
 * Rol con el que una persona actúa en una petición (research §1; contracts/rol-efectivo.md).
 *
 * No es un rol de cuenta: "suplente" es una persona de staff con una suplencia vigente, y
 * users.rol no cambia. Lo calcula User::rolEfectivo() en cada llamada.
 */
enum RolEfectivo: string
{
    case Administradora = 'administradora';
    case Suplente = 'suplente';
    case Staff = 'staff';
    case Padre = 'padre';

    /**
     * El rol efectivo de una cuenta sin suplencia vigente.
     */
    public static function desde(Rol $rol): self
    {
        return match ($rol) {
            Rol::Administradora => self::Administradora,
            Rol::Staff => self::Staff,
            Rol::Padre => self::Padre,
        };
    }

    /**
     * Texto bajo el nombre del programa en el menú lateral. La suplente usa el de la administradora.
     */
    public function subtituloMenu(): string
    {
        return $this->rolDeReferencia()->subtituloMenu();
    }

    /**
     * Texto bajo el nombre de la persona en el pie del menú.
     */
    public function descripcion(): string
    {
        return $this === self::Suplente ? 'Suplente' : $this->rolDeReferencia()->descripcion();
    }

    /**
     * Nombre de la ruta inicial. La suplente empieza en la de administración (FR-028).
     */
    public function rutaInicio(): string
    {
        return $this->rolDeReferencia()->rutaInicio();
    }

    /**
     * Rol de cuenta cuyos textos y página inicial se reutilizan.
     */
    private function rolDeReferencia(): Rol
    {
        return match ($this) {
            self::Administradora, self::Suplente => Rol::Administradora,
            self::Staff => Rol::Staff,
            self::Padre => Rol::Padre,
        };
    }
}
