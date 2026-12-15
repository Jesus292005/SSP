<?php

namespace App\Demo;

/**
 * Decide si el modo demo está disponible.
 *
 * Exige las dos condiciones a la vez para que nunca se active fuera de una máquina de
 * desarrollo, aunque alguien deje DEMO_ACTIVO=true en otro entorno (constitución, "Seguridad").
 */
class ModoDemo
{
    public static function estaActivo(): bool
    {
        return app()->environment('local') && config('demo.activo') === true;
    }
}
