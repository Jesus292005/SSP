<?php

namespace App\Enums;

/**
 * Estado de un evento (docs/estados-del-evento.md; 007, data-model.md). "Lleno" no es un estado:
 * se calcula con el cupo y los confirmados. La 007 usa las transiciones a "inscripciones abiertas" y
 * "cancelado"; la 009, a "en curso" y "finalizado".
 */
enum EstadoEvento: string
{
    case Borrador = 'borrador';
    case InscripcionesAbiertas = 'inscripciones_abiertas';
    case EnCurso = 'en_curso';
    case Finalizado = 'finalizado';
    case Cancelado = 'cancelado';

    /**
     * Texto de la etiqueta de estado.
     */
    public function etiqueta(): string
    {
        return match ($this) {
            self::Borrador => 'Borrador',
            self::InscripcionesAbiertas => 'Inscripciones abiertas',
            self::EnCurso => 'En curso',
            self::Finalizado => 'Finalizado',
            self::Cancelado => 'Cancelado',
        };
    }

    /**
     * Color de <x-etiqueta-estado>.
     */
    public function color(): string
    {
        return match ($this) {
            self::Borrador, self::Finalizado => 'gris',
            self::InscripcionesAbiertas => 'azul',
            self::EnCurso => 'verde',
            self::Cancelado => 'rojo',
        };
    }

    /**
     * Tono de <x-fecha-de-evento>.
     */
    public function tono(): string
    {
        return match ($this) {
            self::EnCurso => 'fuerte',
            self::InscripcionesAbiertas => 'suave',
            self::Borrador, self::Finalizado, self::Cancelado => 'gris',
        };
    }
}
