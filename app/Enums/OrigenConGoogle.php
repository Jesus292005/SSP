<?php

namespace App\Enums;

/**
 * Pantalla desde la que alguien usa "Continuar con Google" (004).
 */
enum OrigenConGoogle: string
{
    case IniciarSesion = 'iniciar_sesion';
    case Registro = 'registro';
    case Activacion = 'activacion';
}
