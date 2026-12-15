<?php

namespace App\Enums;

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
     * Clases de color del círculo del ícono (resources/css/app.css).
     */
    public function clases(): string
    {
        return match ($this) {
            self::Exito => 'bg-exito-suave text-exito-oscuro',
            self::Error => 'bg-error-suave text-error-oscuro',
            self::Advertencia => 'bg-advertencia-suave text-advertencia-oscuro',
            self::Informativo => 'bg-informativo-suave text-informativo-oscuro',
        };
    }

    /**
     * Color del borde de la tarjeta: en los diseños solo el error y la advertencia lo colorean.
     */
    public function borde(): string
    {
        return match ($this) {
            self::Exito, self::Informativo => 'border-borde',
            self::Error => 'border-error-suave',
            self::Advertencia => 'border-advertencia',
        };
    }
}
