<?php

use App\Enums\Rol;

it('tiene exactamente tres roles con sus valores', function () {
    expect(Rol::cases())->toHaveCount(3)
        ->and(array_map(fn (Rol $rol) => $rol->value, Rol::cases()))
        ->toBe(['administradora', 'staff', 'padre']);
});

it('da el subtítulo, la descripción y la ruta inicial de cada rol', function (Rol $rol, string $subtitulo, string $descripcion, string $ruta) {
    expect($rol->subtituloMenu())->toBe($subtitulo)
        ->and($rol->descripcion())->toBe($descripcion)
        ->and($rol->rutaInicio())->toBe($ruta);
})->with([
    'administradora' => [Rol::Administradora, 'FIAD · UABC', 'Encargada del programa', 'administracion.inicio'],
    'staff' => [Rol::Staff, 'Staff', 'Staff', 'staff.inicio'],
    'padre' => [Rol::Padre, 'Familias', 'Cuenta de familia', 'familias.inicio'],
]);
