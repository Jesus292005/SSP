<?php

use App\Enums\Rol;
use App\Models\RegistroAuditoria;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;

// Historia 2 de la 002: crear cuenta de padre (escenarios 1 a 3; FR-012 a FR-017).

/**
 * Datos válidos del formulario "Crea tu cuenta", con los cambios que pida cada prueba.
 *
 * @param  array<string, mixed>  $cambios
 * @return array<string, mixed>
 */
function datosDeRegistro(array $cambios = []): array
{
    return array_merge([
        'nombre' => 'Laura',
        'apellido_paterno' => 'Castro',
        'apellido_materno' => 'Méndez',
        'email' => 'laura.castro@example.com',
        'telefono' => '6461234567',
        'password' => 'contrasena-segura',
        'password_confirmation' => 'contrasena-segura',
    ], $cambios);
}

beforeEach(function () {
    Notification::fake();
});

it('muestra el formulario de crear cuenta con sus campos y el regreso a iniciar sesión', function () {
    $this->get(route('registro'))
        ->assertOk()
        ->assertSee('Crea tu cuenta')
        ->assertSee('href="'.route('login').'"', false)
        ->assertSee('autocomplete="tel"', false)
        ->assertSee('autocomplete="new-password"', false)
        ->assertSee('Mínimo 8 caracteres.')
        ->assertSeeInOrder(['Continuar con Google', 'name="nombre"'], false);
});

it('crea la cuenta de padre sin verificar, inicia sesión y lleva a "Revisa tu correo"', function () {
    $this->post(route('registro.guardar'), datosDeRegistro())
        ->assertRedirect(route('verification.notice'))
        ->assertSessionHas('aviso.tipo', 'exito');

    $cuenta = User::sole();
    expect($cuenta->rol)->toBe(Rol::Padre)
        ->and($cuenta->nombre)->toBe('Laura')
        ->and($cuenta->apellido_materno)->toBe('Méndez')
        ->and($cuenta->recibe_avisos)->toBeTrue()
        ->and($cuenta->hasVerifiedEmail())->toBeFalse()
        ->and($cuenta->tieneContrasena())->toBeTrue();

    $this->assertAuthenticatedAs($cuenta);
    Notification::assertSentTo($cuenta, VerifyEmail::class);
});

it('registra la creación de la cuenta y el inicio de sesión en la auditoría', function () {
    $this->post(route('registro.guardar'), datosDeRegistro());

    $cuenta = User::sole();
    $registros = RegistroAuditoria::orderBy('id')->get();

    expect($registros->pluck('accion')->all())->toBe(['cuenta.creada', 'sesion.iniciada'])
        ->and($registros[0]->user_id)->toBe($cuenta->id)
        ->and($registros[0]->entidad_id)->toBe($cuenta->id)
        ->and($registros[0]->campos)->toBe(['rol' => 'padre'])
        ->and($registros[1]->campos)->toBe(['origen' => 'registro'])
        ->and(json_encode($registros->toArray()))->not->toContain('laura');
});

it('cambia el identificador de sesión al crear la cuenta', function () {
    $this->get(route('registro'));
    $sesionAntes = session()->getId();

    $this->post(route('registro.guardar'), datosDeRegistro());

    expect(session()->getId())->not->toBe($sesionAntes);
});

it('guarda el teléfono sin espacios ni guiones y el correo en minúsculas', function () {
    $this->post(route('registro.guardar'), datosDeRegistro([
        'telefono' => '646 123-4567',
        'email' => '  Laura.Castro@Example.COM ',
    ]));

    $cuenta = User::sole();
    expect($cuenta->telefono)->toBe('6461234567')
        ->and($cuenta->email)->toBe('laura.castro@example.com');
});

it('acepta la cuenta sin apellido materno', function () {
    $this->post(route('registro.guardar'), datosDeRegistro(['apellido_materno' => '']))
        ->assertRedirect(route('verification.notice'));

    expect(User::sole()->apellido_materno)->toBeNull();
});

it('valida cada campo del registro', function (array $cambios, string $campo) {
    $this->from(route('registro'))
        ->post(route('registro.guardar'), datosDeRegistro($cambios))
        ->assertRedirect(route('registro'))
        ->assertSessionHasErrors($campo);

    expect(User::count())->toBe(0);
    $this->assertGuest();
})->with([
    'nombre vacío' => [['nombre' => ''], 'nombre'],
    'nombre largo' => [['nombre' => str_repeat('a', 101)], 'nombre'],
    'apellido paterno vacío' => [['apellido_paterno' => ''], 'apellido_paterno'],
    'apellido materno largo' => [['apellido_materno' => str_repeat('a', 101)], 'apellido_materno'],
    'correo vacío' => [['email' => ''], 'email'],
    'correo sin formato' => [['email' => 'laura.castro'], 'email'],
    'correo largo' => [['email' => str_repeat('a', 250).'@example.com'], 'email'],
    'teléfono vacío' => [['telefono' => ''], 'telefono'],
    'teléfono de 9 dígitos' => [['telefono' => '646123456'], 'telefono'],
    'teléfono de 11 dígitos' => [['telefono' => '64612345678'], 'telefono'],
    'teléfono con letras' => [['telefono' => '646123456a'], 'telefono'],
    'contraseña corta' => [['password' => 'corta12', 'password_confirmation' => 'corta12'], 'password'],
    'confirmación distinta' => [['password_confirmation' => 'otra-contrasena'], 'password'],
]);

it('rechaza un correo ya registrado, aunque cambie la capitalización, con su propio mensaje', function () {
    User::factory()->padre()->create(['email' => 'laura.castro@example.com']);

    $this->from(route('registro'))
        ->post(route('registro.guardar'), datosDeRegistro(['email' => 'Laura.Castro@example.com']))
        ->assertSessionHasErrors(['email' => 'Ya existe una cuenta con este correo. Inicia sesión o recupera tu contraseña.']);

    expect(User::count())->toBe(1);
});

it('crea siempre una cuenta de padre aunque el formulario diga otro rol', function () {
    $this->post(route('registro.guardar'), datosDeRegistro(['rol' => 'administradora', 'email_verified_at' => now()]));

    $cuenta = User::sole();
    expect($cuenta->rol)->toBe(Rol::Padre)
        ->and($cuenta->hasVerifiedEmail())->toBeFalse();
});

it('no devuelve las contraseñas al formulario si hay errores', function () {
    $this->from(route('registro'))
        ->post(route('registro.guardar'), datosDeRegistro(['nombre' => '']))
        ->assertSessionHasInput('email', 'laura.castro@example.com')
        ->assertSessionMissing('_old_input.password')
        ->assertSessionMissing('_old_input.password_confirmation');
});

it('limita los envíos de crear cuenta a diez por hora por IP', function () {
    foreach (range(1, 10) as $envio) {
        $this->from(route('registro'))
            ->post(route('registro.guardar'), datosDeRegistro(['nombre' => '']))
            ->assertSessionHasErrors('nombre');
    }

    $this->from(route('registro'))
        ->post(route('registro.guardar'), datosDeRegistro())
        ->assertRedirect(route('registro'))
        ->assertSessionHas('aviso.tipo', 'advertencia');

    expect(User::count())->toBe(0);
    $this->assertGuest();
    Notification::assertNothingSent();
});

it('lleva a su página inicial a quien ya tiene sesión y abre crear cuenta', function () {
    $this->actingAs(User::factory()->staff()->create())
        ->get(route('registro'))
        ->assertRedirect(route('staff.inicio'));
});

it('no crea la cuenta ni deja sesión si la auditoría no se puede guardar', function () {
    RegistroAuditoria::creating(fn () => throw new RuntimeException('falla simulada'));

    $this->from(route('registro'))
        ->post(route('registro.guardar'), datosDeRegistro())
        ->assertRedirect(route('registro'))
        ->assertSessionHas('aviso.tipo', 'error');

    expect(User::count())->toBe(0);
    $this->assertGuest();
    Notification::assertNothingSent();
});
