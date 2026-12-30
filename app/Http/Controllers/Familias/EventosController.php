<?php

namespace App\Http\Controllers\Familias;

use App\Acciones\ContarInscripciones;
use App\Enums\EstadoEvento;
use App\Http\Controllers\Controller;
use App\Models\Evento;
use Illuminate\Contracts\View\View;

/**
 * "Eventos" de los padres (007, historia 2; diseños P07 y MP07). Muestra lugares disponibles, sin decir
 * quién está inscrito (FR-027 y FR-028). La 008 agrega el detalle y la confirmación de asistencia.
 */
class EventosController extends Controller
{
    public function __invoke(ContarInscripciones $contarInscripciones): View
    {
        $eventos = Evento::query()->visiblesParaPadres()->ordenados()->get();
        [$deHoy, $proximos] = $eventos->partition(
            fn (Evento $evento): bool => $evento->estado === EstadoEvento::EnCurso || $evento->esDeHoy(),
        );

        return view('familias.eventos', [
            'grupos' => array_filter(['Hoy' => $deHoy, 'Próximos' => $proximos], fn ($grupo): bool => $grupo->isNotEmpty()),
            'inscripciones' => $contarInscripciones->ejecutar($eventos),
        ]);
    }
}
