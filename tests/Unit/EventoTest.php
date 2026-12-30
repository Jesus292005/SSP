<?php

use App\Models\Evento;
use Illuminate\Support\Carbon;

// Textos y cálculos del modelo Evento (007, data-model.md; FR-003, FR-009 y FR-028).

function eventoEnMemoria(array $datos = []): Evento
{
    return (new Evento)->forceFill([
        'fecha' => '2026-11-27',
        'hora_inicio' => '09:00:00',
        'hora_fin' => '13:00:00',
        'lugar' => 'E40 Sala A',
        'cupo' => 25,
        ...$datos,
    ]);
}

beforeEach(fn () => $this->travelTo(Carbon::parse('2026-11-01 10:00')));

it('escribe la fecha, el horario y el lugar en español', function () {
    $evento = eventoEnMemoria();

    expect($evento->fechaParaMostrar())->toBe('Viernes 27 de noviembre de 2026')
        ->and($evento->fechaCorta())->toBe('27 nov')
        ->and($evento->horarioParaMostrar())->toBe('09:00 – 13:00')
        ->and($evento->lugarParaMostrar())->toBe('E40 Sala A')
        ->and(Evento::nombrePorFecha($evento->fecha))->toBe('Evento del 27 de noviembre');
});

it('dice "por definir" cuando faltan el horario o el lugar', function () {
    $evento = eventoEnMemoria(['hora_inicio' => null, 'hora_fin' => null, 'lugar' => null]);

    expect($evento->horarioParaMostrar())->toBe('Horario por definir')
        ->and($evento->lugarParaMostrar())->toBe('Lugar por definir');
});

it('guarda y lee las horas como HH:MM', function () {
    $evento = eventoEnMemoria(['hora_inicio' => '08:30', 'hora_fin' => null]);

    expect($evento->hora_inicio)->toBe('08:30')
        ->and($evento->getAttributes()['hora_inicio'])->toBe('08:30:00')
        ->and($evento->hora_fin)->toBeNull();
});

it('calcula los lugares disponibles sin números negativos', function (int $confirmados, int $lugares, bool $lleno) {
    $evento = eventoEnMemoria();

    expect($evento->lugaresDisponibles($confirmados))->toBe($lugares)
        ->and($evento->estaLleno($confirmados))->toBe($lleno);
})->with([[0, 25, false], [24, 1, false], [25, 0, true], [26, 0, true]]);

it('indica qué falta para abrir inscripciones', function (array $datos, array $campos) {
    expect(array_keys(eventoEnMemoria($datos)->datosQueFaltanParaAbrir()))->toBe($campos);
})->with([
    'nada' => [[], []],
    'fecha de hoy' => [['fecha' => '2026-11-01'], []],
    'fecha pasada' => [['fecha' => '2026-10-31'], ['fecha']],
    'horario y lugar' => [['hora_inicio' => null, 'hora_fin' => null, 'lugar' => null], ['hora_inicio', 'hora_fin', 'lugar']],
]);

it('no incluye los códigos de entrada y salida al convertirse en arreglo ni al auditar', function () {
    $evento = eventoEnMemoria(['nombre' => 'X', 'token_entrada' => 'secreto-1', 'secreto_salida' => 'secreto-2']);

    expect(json_encode([$evento->toArray(), $evento->datosParaAuditar()]))->not->toContain('secreto-');
});
