<?php

use App\Models\Suplencia;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;
use Symfony\Component\Mailer\Exception\TransportException;

// Historia 4 de la 004: "Mi cuenta" sin contraseña (FR-019 y FR-020).

beforeEach(function () {
    $this->padre = User::factory()->padre()->soloGoogle()->create();
});

it('muestra "Crear contraseña" y el correo sin poder editarlo', function () {
    $this->actingAs($this->padre)->get(route('familias.mi-cuenta'))
        ->assertOk()
        ->assertSee('Crear contraseña')
        ->assertSee(route('familias.mi-cuenta.crear-contrasena'))
        ->assertSee('Para cambiarlo, primero crea una contraseña.')
        ->assertDontSee('Cambiar contraseña')
        ->assertDontSee('name="contrasena_actual"', false);
});

it('conserva "Cambiar contraseña" para quien tiene una', function () {
    $this->actingAs(User::factory()->padre()->conGoogle()->create())->get(route('familias.mi-cuenta'))
        ->assertSee('Cambiar contraseña')
        ->assertDontSee(route('familias.mi-cuenta.crear-contrasena'));
});

it('guarda los demás datos pero no un correo distinto', function () {
    $datos = ['nombre' => 'Lucía', 'apellido_paterno' => 'Ortega', 'apellido_materno' => null, 'telefono' => '6461234567'];
    $this->actingAs($this->padre);

    $this->put(route('familias.mi-cuenta.datos'), $datos + ['email' => $this->padre->email])->assertSessionHasNoErrors();
    expect($this->padre->fresh()->nombre)->toBe('Lucía');

    $this->put(route('familias.mi-cuenta.datos'), $datos + ['email' => 'otro@example.com', 'contrasena_actual' => ''])
        ->assertSessionHasErrors(['email' => 'Crea una contraseña antes de cambiar tu correo.']);
    expect($this->padre->fresh())->email->toBe($this->padre->email)->correo_pendiente->toBeNull();
});

it('no cambia la contraseña de una cuenta que no tiene', function () {
    $this->actingAs($this->padre)->put(route('familias.mi-cuenta.contrasena'), [
        'contrasena_actual' => '', 'password' => 'una-contrasena-segura', 'password_confirmation' => 'una-contrasena-segura',
    ]);

    expect($this->padre->fresh()->tieneContrasena())->toBeFalse();
});

it('envía el correo 2 y pide esperar un minuto para otro', function () {
    Notification::fake();
    $this->actingAs($this->padre)->from(route('familias.mi-cuenta'));

    $this->post(route('familias.mi-cuenta.crear-contrasena'))->assertSessionHas('aviso.tipo', 'exito');
    $this->post(route('familias.mi-cuenta.crear-contrasena'))->assertSessionHas('aviso.titulo', 'Espera un minuto');

    Notification::assertSentToTimes($this->padre, ResetPassword::class, 1);
});

it('limita los envíos a 6 por hora', function () {
    Notification::fake();
    $this->actingAs($this->padre);

    foreach (range(1, 6) as $envio) {
        $this->post(route('familias.mi-cuenta.crear-contrasena'))->assertSessionHas('aviso.tipo', 'exito');
        $this->travel(2)->minutes();
    }

    $this->post(route('familias.mi-cuenta.crear-contrasena'))->assertSessionHas('aviso.tipo', 'advertencia');
    Notification::assertSentToTimes($this->padre, ResetPassword::class, 6);
});

it('avisa si falla el envío', function () {
    Notification::shouldReceive('send')->andThrow(new TransportException('falla simulada'));

    $this->actingAs($this->padre)->from(route('familias.mi-cuenta'))
        ->post(route('familias.mi-cuenta.crear-contrasena'))
        ->assertRedirect(route('familias.mi-cuenta'))
        ->assertSessionHas('aviso.tipo', 'error');
});

it('niega el envío a los demás', function (Closure $crear) {
    Notification::fake();

    $this->actingAs($crear())->post(route('familias.mi-cuenta.crear-contrasena'))->assertForbidden();

    Notification::assertNothingSent();
})->with([
    'padre con contraseña' => [fn () => User::factory()->padre()->create()],
    'administradora' => [fn () => User::factory()->administradora()->soloGoogle()->create()],
    'staff' => [fn () => User::factory()->staff()->soloGoogle()->create()],
    'suplente' => [fn () => Suplencia::factory()->vigente()->create(['user_id' => User::factory()->staff()->soloGoogle()])->user],
]);

it('exige sesión y correo verificado', function () {
    $this->post(route('familias.mi-cuenta.crear-contrasena'))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->padre()->unverified()->soloGoogle()->create())
        ->post(route('familias.mi-cuenta.crear-contrasena'))->assertRedirect(route('verification.notice'));
});
