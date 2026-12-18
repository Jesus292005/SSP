<?php

use Illuminate\Support\Facades\Schema;

// Base de la 002 (specs/002-acceso-y-cuentas/research.md §2 y data-model.md).

it('no registra las rutas de Fortify en inglés', function (string $metodo, string $direccion) {
    $this->call($metodo, $direccion)->assertNotFound();
})->with([
    ['GET', '/login'],
    ['GET', '/register'],
    ['GET', '/forgot-password'],
    ['GET', '/email/verify'],
    ['PUT', '/user/profile-information'],
    ['PUT', '/user/password'],
    ['GET', '/two-factor-challenge'],
]);

it('agrega teléfono y avisos a users y permite cuentas sin contraseña', function () {
    expect(Schema::hasColumns('users', ['telefono', 'recibe_avisos']))->toBeTrue();

    $columnaPassword = collect(Schema::getColumns('users'))->firstWhere('name', 'password');

    expect($columnaPassword['nullable'])->toBeTrue();
});
