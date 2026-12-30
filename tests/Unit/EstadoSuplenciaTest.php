<?php

use App\Enums\EstadoSuplencia;
use App\Models\Suplencia;
use Carbon\CarbonImmutable;

// data-model.md, "Estado calculado", y research §7. Se usa make(): no toca la base.

beforeEach(function () {
    $this->inicio = CarbonImmutable::parse('2026-08-12 18:40:00');
    $this->fin = CarbonImmutable::parse('2026-08-20 09:00:00');
    $this->suplencia = Suplencia::factory()->make([
        'user_id' => 1,
        'otorgada_por' => 2,
        'inicio' => $this->inicio,
        'fin' => $this->fin,
    ]);
});

it('está programada hasta un segundo antes del inicio', function () {
    $this->travelTo($this->inicio->subSecond());

    expect($this->suplencia->estado())->toBe(EstadoSuplencia::Programada);
});

it('está vigente desde el instante del inicio', function () {
    $this->travelTo($this->inicio);

    expect($this->suplencia->estado())->toBe(EstadoSuplencia::Vigente);
});

it('sigue vigente un segundo antes del fin', function () {
    $this->travelTo($this->fin->subSecond());

    expect($this->suplencia->estado())->toBe(EstadoSuplencia::Vigente);
});

it('vence en el instante del fin', function () {
    $this->travelTo($this->fin);

    expect($this->suplencia->estado())->toBe(EstadoSuplencia::Vencida);
});

it('está revocada aunque siga dentro de su periodo', function () {
    $this->travelTo($this->inicio->addHour());
    $this->suplencia->revocada_en = now();

    expect($this->suplencia->estado())->toBe(EstadoSuplencia::Revocada);
});

it('da la etiqueta y el color de cada estado', function (EstadoSuplencia $estado, string $etiqueta, string $color) {
    expect($estado->etiqueta())->toBe($etiqueta)
        ->and($estado->color())->toBe($color);
})->with([
    'programada' => [EstadoSuplencia::Programada, 'Programada', 'azul'],
    'vigente' => [EstadoSuplencia::Vigente, 'Vigente', 'verde'],
    'vencida' => [EstadoSuplencia::Vencida, 'Vencida', 'gris'],
    'revocada' => [EstadoSuplencia::Revocada, 'Revocada', 'gris'],
]);

it('muestra el periodo en español, sin el punto de la abreviatura', function () {
    expect($this->suplencia->periodoParaMostrar())->toBe('Del 12 ago 2026, 18:40 al 20 ago 2026, 09:00');
});
