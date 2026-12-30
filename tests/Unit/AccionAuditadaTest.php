<?php

use App\Enums\AccionAuditada;
use App\Enums\GrupoDeAcciones;

// Catálogo de acciones de la auditoría (016, FR-005).

it('da a cada acción un nombre propio en español', function () {
    $etiquetas = array_map(fn (AccionAuditada $accion): string => $accion->etiqueta(), AccionAuditada::cases());

    expect($etiquetas)->toHaveCount(count(array_unique($etiquetas)))
        ->and(implode(' ', $etiquetas))->not->toMatch('/[a-z]_[a-z]|[a-z]\.[a-z]/');
});

it('reparte todas las acciones en grupos, sin repetir', function () {
    $repartidas = array_merge(...array_map(fn (GrupoDeAcciones $grupo): array => $grupo->acciones(), GrupoDeAcciones::cases()));

    expect($repartidas)->toHaveCount(count(AccionAuditada::cases()))
        ->and(GrupoDeAcciones::Eventos->acciones())->toContain(AccionAuditada::EventoCancelado)
        ->and(GrupoDeAcciones::Staff->etiqueta())->toBe('Staff y suplencias');
});
