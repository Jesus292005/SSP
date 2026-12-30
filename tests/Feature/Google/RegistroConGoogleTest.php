<?php

use App\Enums\OrigenConGoogle;
use App\Enums\Rol;
use App\Models\RegistroAuditoria;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Tests\Fixtures\GoogleSimulado;

// Historia 2 de la 004: crear la cuenta de padre con Google (FR-018 y FR-032).

/**
 * @param  array<string, mixed>  $cambios
 * @return array<string, mixed>
 */
function datosParaCompletar(array $cambios = []): array
{
    return array_merge(['nombre' => 'Laura', 'apellido_paterno' => 'Castro', 'apellido_materno' => 'Méndez', 'telefono' => '646 123 45-67'], $cambios);
}

beforeEach(fn () => Notification::fake());

it('muestra "Completa tus datos" con los datos de Google sin crear la cuenta', function () {
    GoogleSimulado::regresar('laura@example.com', OrigenConGoogle::Registro)->assertRedirect(route('registro.completar'));

    $respuesta = $this->get(route('registro.completar'))
        ->assertOk()
        ->assertSee('Completa tus datos')
        ->assertSee('laura@example.com')
        ->assertSee('value="Laura"', false)
        ->assertSee('value="Castro Méndez"', false)
        ->assertDontSee(GoogleSimulado::ID);

    expect($respuesta->headers->get('Cache-Control'))->toContain('no-store')
        ->and(User::count())->toBe(0)
        ->and(RegistroAuditoria::count())->toBe(0);
    $this->assertGuest();
});

it('crea la cuenta verificada, sin contraseña ni correo 1, e inicia sesión', function () {
    GoogleSimulado::regresar('laura@example.com', OrigenConGoogle::Registro);
    $antes = session()->getId();

    $this->post(route('registro.completar.guardar'), datosParaCompletar([
        'email' => 'otra@example.com', 'google_id' => '1', 'rol' => 'administradora',
    ]))->assertRedirect(route('familias.inicio'))->assertSessionHas('aviso.tipo', 'exito');

    $cuenta = User::sole();
    expect($cuenta)
        ->email->toBe('laura@example.com')
        ->google_id->toBe(GoogleSimulado::ID)
        ->rol->toBe(Rol::Padre)
        ->telefono->toBe('6461234567')
        ->recibe_avisos->toBeTrue()
        ->and($cuenta->hasVerifiedEmail())->toBeTrue()
        ->and($cuenta->tieneContrasena())->toBeFalse()
        ->and(session()->getId())->not->toBe($antes)
        ->and(session()->has('google.registro'))->toBeFalse();
    $this->assertAuthenticatedAs($cuenta);
    Notification::assertNothingSent();

    $registros = RegistroAuditoria::orderBy('id')->get();
    expect($registros->pluck('accion')->all())->toBe(['cuenta.creada', 'google.vinculado', 'sesion.iniciada'])
        ->and($registros[0]->campos)->toBe(['rol' => 'padre', 'origen' => 'google'])
        ->and($registros[2]->campos)->toBe(['origen' => 'registro']);
});

it('valida los datos y conserva lo escrito', function (array $cambios, string $campo) {
    GoogleSimulado::regresar('laura@example.com', OrigenConGoogle::Registro);

    $this->from(route('registro.completar'))->post(route('registro.completar.guardar'), datosParaCompletar($cambios))
        ->assertRedirect(route('registro.completar'))
        ->assertSessionHasErrors($campo)
        ->assertSessionHasInput('apellido_materno', 'Méndez');
    expect(User::count())->toBe(0);
})->with([
    [['nombre' => ''], 'nombre'],
    [['apellido_paterno' => ''], 'apellido_paterno'],
    [['telefono' => ''], 'telefono'],
    [['telefono' => '123'], 'telefono'],
]);

it('sin un registro pendiente lleva a "Crea tu cuenta"', function () {
    $this->get(route('registro.completar'))->assertRedirect(route('registro'));
    $this->post(route('registro.completar.guardar'), datosParaCompletar())->assertRedirect(route('registro'));
    expect(User::count())->toBe(0);
});

it('empezar otro proceso descarta el registro pendiente', function () {
    GoogleSimulado::regresar('laura@example.com', OrigenConGoogle::Registro);
    $this->post(route('google.continuar'), ['origen' => 'iniciar_sesion']);

    $this->get(route('registro.completar'))->assertRedirect(route('registro'));
});

it('no duplica la cuenta si el correo o la cuenta de Google ya se registraron', function (array $datos) {
    GoogleSimulado::regresar('laura@example.com', OrigenConGoogle::Registro);
    User::factory()->padre()->create($datos);

    $this->post(route('registro.completar.guardar'), datosParaCompletar())
        ->assertRedirect(route('login'))
        ->assertSessionHas('aviso.tipo', 'advertencia');

    $this->assertGuest();
    expect(User::count())->toBe(1)->and(RegistroAuditoria::count())->toBe(0);
})->with([
    'correo' => [['email' => 'laura@example.com']],
    'cuenta de Google' => [['google_id' => GoogleSimulado::ID]],
]);

it('entra directo si el correo ya tiene cuenta', function () {
    $cuenta = User::factory()->padre()->create();

    GoogleSimulado::regresar($cuenta->email, OrigenConGoogle::Registro)->assertRedirect(route('familias.inicio'));

    $this->assertAuthenticatedAs($cuenta);
});
