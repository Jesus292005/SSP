<?php

use App\Enums\Rol;
use App\Models\User;

// Se usa make() y no create(): las pruebas unitarias no tocan la base de datos.

it('forma las iniciales con el nombre y el apellido paterno', function () {
    $usuario = User::factory()->make(['nombre' => 'María', 'apellido_paterno' => 'López', 'apellido_materno' => 'Ruiz']);

    expect($usuario->iniciales())->toBe('ML');
});

it('forma las iniciales sin apellido materno', function () {
    $usuario = User::factory()->sinApellidoMaterno()->make(['nombre' => 'Jorge', 'apellido_paterno' => 'Pérez']);

    expect($usuario->iniciales())->toBe('JP');
});

it('respeta los acentos al formar las iniciales', function () {
    $usuario = User::factory()->make(['nombre' => 'ángela', 'apellido_paterno' => 'Úrsulo']);

    expect($usuario->iniciales())->toBe('ÁÚ');
});

it('arma el nombre completo con los dos apellidos', function () {
    $usuario = User::factory()->make(['nombre' => 'Ana Sofía', 'apellido_paterno' => 'García', 'apellido_materno' => 'Núñez']);

    expect($usuario->nombreCompleto())->toBe('Ana Sofía García Núñez');
});

it('arma el nombre completo sin dobles espacios cuando no hay apellido materno', function () {
    $usuario = User::factory()->sinApellidoMaterno()->make(['nombre' => 'Luis', 'apellido_paterno' => 'Hernández']);

    expect($usuario->nombreCompleto())->toBe('Luis Hernández');
});

it('devuelve como rol efectivo el valor de su rol', function (Rol $rol) {
    $usuario = User::factory()->make(['rol' => $rol]);

    expect($usuario->rolEfectivo())->toBe($rol->value);
})->with(Rol::cases());

it('sabe si la cuenta tiene contraseña', function () {
    expect(User::factory()->make()->tieneContrasena())->toBeTrue()
        ->and(User::factory()->sinContrasena()->make()->tieneContrasena())->toBeFalse();
});

it('tiene los avisos activados por defecto aunque no se indiquen', function () {
    $usuario = new User(['nombre' => 'Ana', 'apellido_paterno' => 'Ruiz', 'email' => 'ana@example.com']);

    expect($usuario->recibe_avisos)->toBeTrue();
});

it('crea padres con un teléfono de 10 dígitos', function () {
    expect(User::factory()->padre()->make()->telefono)->toMatch('/^\d{10}$/');
});
