<?php

namespace App\Enums;

/**
 * Cómo activó su cuenta una persona de staff. La 003 solo usa "contrasena"; la 004 agrega Google.
 */
enum MetodoActivacion: string
{
    case Contrasena = 'contrasena';
    case Google = 'google';

    /**
     * Texto que sigue a la fecha de activación en la lista ("Activada el … · con contraseña").
     */
    public function texto(): string
    {
        return match ($this) {
            self::Contrasena => 'con contraseña',
            self::Google => 'con Google',
        };
    }
}
