<?php

use App\Enums\Rol;
use App\Models\User;
use Tests\Fixtures\SeederDePrueba;

// Comando demo:preparar (FR-038, FR-039).

beforeEach(function () {
    $this->arrancarCon('local', true);
    SeederDePrueba::$usuariosAlEjecutarse = null;
});

// migrate:fresh confirma en MySQL la transacción con la que RefreshDatabase aísla cada
// prueba. Se deja la base vacía para que los usuarios del escenario no lleguen a otras pruebas.
afterEach(function () {
    $this->artisan('migrate:fresh')->assertSuccessful();
});

it('deja 1 administradora, 4 staff y 21 padres (uno sin verificar, 002) con correos de ejemplo', function () {
    $this->artisan('demo:preparar', ['--force' => true])
        ->expectsOutputToContain('Escenario listo')
        ->assertSuccessful();

    expect(User::where('rol', Rol::Administradora)->count())->toBe(1)
        ->and(User::where('rol', Rol::Staff)->count())->toBe(4)
        ->and(User::where('rol', Rol::Padre)->count())->toBe(21)
        ->and(User::where('rol', Rol::Padre)->whereNull('email_verified_at')->count())->toBe(1)
        ->and(User::whereNull('telefono')->where('rol', Rol::Padre)->count())->toBe(0)
        ->and(User::count())->toBe(26);

    User::all()->each(function (User $usuario) {
        expect($usuario->email)->toMatch('/@example\.(com|org|net)$/');
    });
});

it('ejecuta los seeders de config/demo.php en orden', function () {
    config(['demo.seeders' => [...config('demo.seeders'), SeederDePrueba::class]]);

    $this->artisan('demo:preparar', ['--force' => true])->assertSuccessful();

    expect(SeederDePrueba::$usuariosAlEjecutarse)->toBe(26);
});

it('pide confirmación sin --force y no cambia nada si se cancela', function () {
    $usuario = User::factory()->create();

    $this->artisan('demo:preparar')
        ->expectsConfirmation('Se borrará toda la base de datos. ¿Continuar?', 'no')
        ->assertFailed();

    expect(User::find($usuario->id))->not->toBeNull();
});
