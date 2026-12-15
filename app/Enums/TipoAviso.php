<?php

namespace   App\Enums;

/**
 * Tipos de aviso breve de los diseños (admin/14_Avisos-y-confirmaciones.png).
 *
 * En la sesión flash se guarda el valor de texto; el componente lo convierte con from().
 */
enum TipoAviso: string
{
    case Exito = 'exito';
    case Error = 'error';
    case Advertencia = 'advertencia';
    case Informativo = 'informativo';

    /**
     * Nombre del ícono de <x-icono> que acompaña al aviso.
     */
    public function icono(): string
    {
        return match ($this) {
            self::Exito => 'palomita',
            self::Error => 'cerrar',
            self::Advertencia => 'alerta',
            self::Informativo => 'info',
        };
    }

    /**
     * Clases de color de la paleta (resources/css/app.css) para el aviso.
     */
    public function clases(): string
    {
        return match ($this) {
            self::Exito => 'border-exito bg-exito-suave text-exito-oscuro',
            self::Error => 'border-error bg-error-suave text-error-oscuro',
            self::Advertencia => 'border-advertencia bg-advertencia-suave text-advertencia-oscuro',
            self::Informativo => 'border-informativo bg-informativo-suave text-informativo-oscuro',
        };
    }
}
