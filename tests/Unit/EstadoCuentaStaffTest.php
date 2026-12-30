<?php

use App\Enums\EstadoCuentaStaff;

// data-model.md, "Enums nuevos", y FR-011.

it('da la etiqueta y el color de cada estado', function (EstadoCuentaStaff $estado, string $etiqueta, string $color) {
    expect($estado->etiqueta())->toBe($etiqueta)
        ->and($estado->color())->toBe($color);
})->with([
    'invitación enviada' => [EstadoCuentaStaff::InvitacionEnviada, 'Invitación enviada', 'azul'],
    'activa' => [EstadoCuentaStaff::Activa, 'Activa', 'verde'],
    'desactivada' => [EstadoCuentaStaff::Desactivada, 'Desactivada', 'gris'],
]);

it('ordena la lista con las activas primero, después las invitaciones y al final las desactivadas', function () {
    $ordenados = collect(EstadoCuentaStaff::cases())
        ->sortBy(fn (EstadoCuentaStaff $estado): int => $estado->orden())
        ->values()
        ->all();

    expect($ordenados)->toBe([
        EstadoCuentaStaff::Activa,
        EstadoCuentaStaff::InvitacionEnviada,
        EstadoCuentaStaff::Desactivada,
    ]);
});
