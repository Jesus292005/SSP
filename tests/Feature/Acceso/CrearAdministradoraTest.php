<?php

use App\Enums\Rol;
use App\Models\RegistroAuditoria;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Symfony\Component\Mailer\Exception\TransportException;

// Historia 5 de la 002: cuenta de la administradora al instalar (escenarios 1 a 4; FR-030).

/**
 * @param  array<string, string>  $cambios
 * @return array<string, string|bool>
 */
function opcionesDeAdministradora(array $cambios = []): array
{
    return array_merge([
        '--nombre' => 'Patricia',
        '--apellido-paterno' => 'Robles',
        '--apellido-materno' => 'Lara',
        '--correo' => 'Patricia.Robles@Example.com',
        '--no-interaction' => true,
    ], $cambios);
}

beforeEach(function () {
    Notification::fake();
});

it('crea la administradora verificada y sin contraseña, lo registra y le envía el correo 2', function () {
    $this->artisan('administradora:crear', opcionesDeAdministradora())
        ->expectsOutputToContain('Se creó la cuenta de la administradora. Le enviamos a patricia.robles@example.com un enlace para crear su contraseña; vence en 60 minutos.')
        ->assertExitCode(0);

    $cuenta = User::sole();
    expect($cuenta->rol)->toBe(Rol::Administradora)
        ->and($cuenta->email)->toBe('patricia.robles@example.com')
        ->and($cuenta->apellido_materno)->toBe('Lara')
        ->and($cuenta->hasVerifiedEmail())->toBeTrue()
        ->and($cuenta->tieneContrasena())->toBeFalse()
        ->and($cuenta->telefono)->toBeNull();

    $registro = RegistroAuditoria::sole();
    expect($registro->accion)->toBe('cuenta.creada')
        ->and($registro->user_id)->toBeNull()
        ->and($registro->entidad_id)->toBe($cuenta->id)
        ->and($registro->campos)->toBe(['rol' => 'administradora']);

    Notification::assertSentTo($cuenta, ResetPassword::class);
});

it('pide los datos que no llegan como opciones', function () {
    $this->artisan('administradora:crear')
        ->expectsQuestion('Nombre(s)', 'Patricia')
        ->expectsQuestion('Apellido paterno', 'Robles')
        ->expectsQuestion('Apellido materno (opcional)', '')
        ->expectsQuestion('Correo electrónico', 'patricia@example.com')
        ->assertExitCode(0);

    expect(User::sole()->apellido_materno)->toBeNull();
});

it('se niega si ya existe una administradora', function () {
    User::factory()->administradora()->create();

    $this->artisan('administradora:crear', opcionesDeAdministradora())
        ->expectsOutputToContain('Ya existe una cuenta de administradora. El sistema solo admite una.')
        ->assertExitCode(1);

    expect(User::count())->toBe(1)
        ->and(RegistroAuditoria::count())->toBe(0);
    Notification::assertNothingSent();
});

it('rechaza datos no válidos sin crear nada', function (array $cambios, string $mensaje) {
    User::factory()->padre()->create(['email' => 'ocupado@example.com']);

    $this->artisan('administradora:crear', opcionesDeAdministradora($cambios))
        ->expectsOutputToContain($mensaje)
        ->assertExitCode(1);

    expect(User::where('rol', Rol::Administradora)->count())->toBe(0);
    Notification::assertNothingSent();
})->with([
    'sin nombre' => [['--nombre' => ''], 'El campo nombre(s) es obligatorio.'],
    'sin apellido paterno' => [['--apellido-paterno' => ''], 'El campo apellido paterno es obligatorio.'],
    'correo sin formato' => [['--correo' => 'patricia'], 'Escribe un correo electrónico válido.'],
    'correo repetido' => [['--correo' => 'Ocupado@example.com'], 'Ya existe una cuenta con este correo.'],
]);

it('permite a la administradora crear su contraseña con el enlace y entrar', function () {
    $this->artisan('administradora:crear', opcionesDeAdministradora())->assertExitCode(0);
    $cuenta = User::sole();

    $enlace = '';
    Notification::assertSentTo($cuenta, ResetPassword::class, function (ResetPassword $correo) use ($cuenta, &$enlace): bool {
        $enlace = $correo->toMail($cuenta)->viewData['enlace'];

        return true;
    });

    $this->get($enlace)->assertOk()->assertSee('Crea una nueva contraseña');

    $consulta = [];
    parse_str((string) parse_url($enlace, PHP_URL_QUERY), $consulta);
    $this->post(route('password.update'), [
        'token' => Str::afterLast((string) parse_url($enlace, PHP_URL_PATH), '/'),
        'email' => Crypt::decryptString((string) $consulta['cuenta']),
        'password' => 'contrasena-de-patricia',
        'password_confirmation' => 'contrasena-de-patricia',
    ])->assertRedirect(route('login'));

    $this->post(route('login.store'), ['email' => 'patricia.robles@example.com', 'password' => 'contrasena-de-patricia'])
        ->assertRedirect(route('administracion.inicio'));
});

it('avisa si la cuenta se creó pero el correo no se pudo enviar', function () {
    Notification::shouldReceive('send')->andThrow(new TransportException('falla simulada'));

    $this->artisan('administradora:crear', opcionesDeAdministradora())
        ->expectsOutputToContain('La cuenta se creó, pero no se pudo enviar el correo. La encargada puede usar «¿Olvidaste tu contraseña?» con su correo.')
        ->assertExitCode(0);

    expect(User::where('rol', Rol::Administradora)->count())->toBe(1);
});
