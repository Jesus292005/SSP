<?php

use App\Enums\EstadoEvento;

// Etiquetas y colores de los estados del evento (007, data-model.md).

it('da la etiqueta y el color de cada estado', function (EstadoEvento $estado, string $etiqueta, string $color) {
    expect($estado->etiqueta())->toBe($etiqueta)
        ->and($estado->color())->toBe($color);
})->with([
    [EstadoEvento::Borrador, 'Borrador', 'gris'],
    [EstadoEvento::InscripcionesAbiertas, 'Inscripciones abiertas', 'azul'],
    [EstadoEvento::EnCurso, 'En curso', 'verde'],
    [EstadoEvento::Finalizado, 'Finalizado', 'gris'],
    [EstadoEvento::Cancelado, 'Cancelado', 'rojo'],
]);
