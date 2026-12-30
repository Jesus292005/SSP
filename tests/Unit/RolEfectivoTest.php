<?php

use App\Enums\Rol;
use App\Enums\RolEfectivo;

// research §1 y contracts/rol-efectivo.md.

it('tiene los cuatro roles efectivos con sus valores', function () {
    expect(array_map(fn (RolEfectivo $rol) => $rol->value, RolEfectivo::cases()))
        ->toBe(['administradora', 'suplente', 'staff', 'padre']);
});

it('equivale al rol de la cuenta cuando no hay suplencia', function (Rol $rol, RolEfectivo $esperado) {
    expect(RolEfectivo::desde($rol))->toBe($esperado);
})->with([
    'administradora' => [Rol::Administradora, RolEfectivo::Administradora],
    'staff' => [Rol::Staff, RolEfectivo::Staff],
    'padre' => [Rol::Padre, RolEfectivo::Padre],
]);

it('da el subtítulo, la descripción y la ruta inicial de cada rol efectivo', function (RolEfectivo $rol, string $subtitulo, string $descripcion, string $ruta) {
    expect($rol->subtituloMenu())->toBe($subtitulo)
        ->and($rol->descripcion())->toBe($descripcion)
        ->and($rol->rutaInicio())->toBe($ruta);
})->with([
    'administradora' => [RolEfectivo::Administradora, 'FIAD · UABC', 'Encargada del programa', 'administracion.inicio'],
    'suplente' => [RolEfectivo::Suplente, 'FIAD · UABC', 'Suplente', 'administracion.inicio'],
    'staff' => [RolEfectivo::Staff, 'Staff', 'Staff', 'staff.inicio'],
    'padre' => [RolEfectivo::Padre, 'Familias', 'Cuenta de familia', 'familias.inicio'],
]);
