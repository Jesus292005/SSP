<?php

namespace Tests\Fixtures;

use App\Acciones\ContarInscripciones;
use App\Acciones\ObtenerPadresInscritos;
use App\Models\Evento;
use Illuminate\Support\Collection;

/**
 * Sustituye las dos consultas que completa la 008 (007, research §2), para probar las reglas de cupo y
 * los correos a las familias inscritas antes de que exista la tabla de inscripciones.
 */
class InscripcionesSimuladas
{
    public static function conteo(int $confirmados, int $enEspera = 0): void
    {
        app()->instance(ContarInscripciones::class, new class($confirmados, $enEspera) extends ContarInscripciones
        {
            public function __construct(private int $confirmados, private int $enEspera) {}

            public function ejecutar(Collection $eventos): array
            {
                return $eventos
                    ->mapWithKeys(fn (Evento $evento): array => [$evento->id => ['confirmados' => $this->confirmados, 'en_espera' => $this->enEspera]])
                    ->all();
            }
        });
    }

    /**
     * @param  list<int>  $padres
     */
    public static function padres(array $padres): void
    {
        app()->instance(ObtenerPadresInscritos::class, new class($padres) extends ObtenerPadresInscritos
        {
            /**
             * @param  list<int>  $padres
             */
            public function __construct(private array $padres) {}

            public function ejecutar(Evento $evento): array
            {
                return $this->padres;
            }
        });
    }
}
