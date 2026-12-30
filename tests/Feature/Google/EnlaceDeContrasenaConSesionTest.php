<?php

use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Password;

// El enlace del correo 2 con una sesión abierta (004, FR-019a).

beforeEach(function () {
    $this->cuenta = User::factory()->padre()->soloGoogle()->create();
    $this->token = Password::broker()->createToken($this->cuenta);
    $this->abrir = route('password.reset', ['token' => $this->token, 'cuenta' => Crypt::encryptString($this->cuenta->email)]);
    $this->datos = [
        'token' => $this->token,
        'email' => $this->cuenta->email,
        'password' => 'una-contrasena-segura',
        'password_confirmation' => 'una-contrasena-segura',
    ];
});

it('con la sesión de la misma cuenta crea la contraseña, cierra la sesión y conserva el aviso', function () {
    $this->actingAs($this->cuenta)->get($this->abrir)->assertOk()->assertSee('name="password"', false);

    $this->post(route('password.update'), $this->datos)
        ->assertRedirect(route('login'))
        ->assertSessionHas('aviso.titulo', 'Tu contraseña se guardó');

    $this->assertGuest();
    expect($this->cuenta->fresh())->tieneContrasena()->toBeTrue()->tieneGoogle()->toBeTrue();
    $this->get(route('login'))->assertDontSee('Tu sesión venció');
});

it('abrir el enlace sin guardar no cierra la sesión', function () {
    $this->actingAs($this->cuenta)->get($this->abrir)->assertOk();

    $this->assertAuthenticatedAs($this->cuenta);
});

it('con la sesión de otra cuenta pide cerrarla, sin cambiar nada', function (string $rol, string $inicio) {
    $otra = User::factory()->{$rol}()->create();
    $this->actingAs($otra);

    foreach ([fn () => $this->get($this->abrir), fn () => $this->post(route('password.update'), $this->datos)] as $peticion) {
        $peticion()->assertRedirect(route($inicio))
            ->assertSessionHas('aviso.texto', 'Cierra sesión para crear la contraseña de otra cuenta.');
    }

    $this->assertAuthenticatedAs($otra);
    expect($this->cuenta->fresh()->tieneContrasena())->toBeFalse()
        ->and($otra->fresh()->password)->toBe($otra->password)
        ->and(Password::broker()->tokenExists($this->cuenta, $this->token))->toBeTrue();
})->with([['padre', 'familias.inicio'], ['staff', 'staff.inicio'], ['administradora', 'administracion.inicio']]);

it('con sesión, un enlace no válido lleva a la página inicial y no a "Recupera tu contraseña"', function () {
    $this->actingAs($this->cuenta)->get(route('password.reset', ['token' => 'x', 'cuenta' => Crypt::encryptString($this->cuenta->email)]))
        ->assertOk()
        ->assertSee('Ir a mi página inicial')
        ->assertDontSee(route('password.request'));
});
