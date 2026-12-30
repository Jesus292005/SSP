<?php

use App\Enums\Rol;
use App\Enums\RolEfectivo;
use App\Models\InvitacionStaff;
use App\Models\User;
use Carbon\CarbonImmutable;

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

// Sin consultas: solo una cuenta staff activa busca sus suplencias. El caso de staff y de la
// suplente se prueba en tests/Feature/Staff/RolEfectivoTest.php.
it('devuelve como rol efectivo el equivalente de su rol si no es staff', function (Rol $rol) {
    $usuario = User::factory()->make(['rol' => $rol]);

    expect($usuario->rolEfectivo())->toBe(RolEfectivo::desde($rol));
})->with([Rol::Administradora, Rol::Padre]);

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

it('sabe si es una cuenta de staff activa', function () {
    expect(User::factory()->staff()->make()->esStaffActiva())->toBeTrue()
        ->and(User::factory()->invitado()->make()->esStaffActiva())->toBeFalse()
        ->and(User::factory()->desactivado()->make()->esStaffActiva())->toBeFalse()
        ->and(User::factory()->administradora()->make()->esStaffActiva())->toBeFalse();
});

it('describe la activación de una cuenta activa', function () {
    $cuenta = User::factory()->staff()->make(['activada_en' => CarbonImmutable::parse('2026-08-12 18:40:00')]);

    expect($cuenta->fechaDeEstadoParaMostrar())->toBe('Activada el 12 ago 2026, 18:40 · con contraseña');
});

it('describe el envío de una invitación, y si ya venció', function () {
    $this->travelTo(CarbonImmutable::parse('2026-10-30 12:00:00'));
    $cuenta = User::factory()->invitado()->make();
    $invitacion = InvitacionStaff::factory()->make([
        'user_id' => 1,
        'enviada_por' => 2,
        'created_at' => CarbonImmutable::parse('2026-10-28 10:00:00'),
        'expira_en' => CarbonImmutable::parse('2026-11-04 10:00:00'),
    ]);
    $cuenta->setRelation('invitacionVigente', $invitacion);

    expect($cuenta->fechaDeEstadoParaMostrar())->toBe('Enviada el 28 oct 2026 · aún sin activar');

    $this->travelTo(CarbonImmutable::parse('2026-11-04 10:00:00'));

    expect($cuenta->fechaDeEstadoParaMostrar())->toBe('Enviada el 28 oct 2026 · aún sin activar · venció');
});

it('describe la fecha de desactivación', function () {
    $cuenta = User::factory()->desactivado()->make(['desactivada_en' => CarbonImmutable::parse('2026-09-03 08:15:00')]);

    expect($cuenta->fechaDeEstadoParaMostrar())->toBe('Desactivada el 3 sep 2026');
});
