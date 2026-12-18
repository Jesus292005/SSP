<?php

use App\Models\RegistroAuditoria;
use App\Models\User;

// Historia 1 de la 002: cerrar sesión (escenario 5; FR-006 y FR-011) y casos límite de sesión.

it('cierra la sesión, la registra en la auditoría y lleva a iniciar sesión', function () {
    $usuario = User::factory()->staff()->create();

    $this->actingAs($usuario)
        ->post(route('cerrar-sesion'))
        ->assertRedirect(route('login'));

    $this->assertGuest();

    $registro = RegistroAuditoria::sole();
    expect($registro->accion)->toBe('sesion.cerrada')
        ->and($registro->user_id)->toBe($usuario->id)
        ->and($registro->campos)->toBeNull();
});

it('invalida la sesión y regenera el token al cerrar sesión', function () {
    $this->actingAs(User::factory()->padre()->create())->withSession(['dato_previo' => 'algo']);
    $tokenAntes = session()->token();

    $this->post(route('cerrar-sesion'));

    expect(session()->has('dato_previo'))->toBeFalse()
        ->and(session()->token())->not->toBe($tokenAntes);
});

it('solo cierra la sesión con POST', function () {
    $usuario = User::factory()->padre()->create();

    $respuesta = $this->actingAs($usuario)->get('/cerrar-sesion');

    expect($respuesta->getStatusCode())->toBeIn([404, 405]);
    $this->assertAuthenticatedAs($usuario);
});

it('lleva a iniciar sesión a quien cierra sesión sin tenerla, sin registrar nada', function () {
    $this->post(route('cerrar-sesion'))->assertRedirect(route('login'));

    expect(RegistroAuditoria::count())->toBe(0);
});

it('no cierra la sesión si la auditoría no se puede guardar', function () {
    $usuario = User::factory()->staff()->create();

    RegistroAuditoria::creating(fn () => throw new RuntimeException('falla simulada'));

    $this->actingAs($usuario)
        ->from(route('staff.inicio'))
        ->post(route('cerrar-sesion'))
        ->assertRedirect(route('staff.inicio'))
        ->assertSessionHas('aviso.tipo', 'error');

    $this->assertAuthenticatedAs($usuario);
});

it('pide al navegador no guardar en caché las páginas con sesión', function () {
    $respuesta = $this->actingAs(User::factory()->padre()->create())->get(route('familias.inicio'));

    $respuesta->assertOk();
    expect($respuesta->headers->get('Cache-Control'))->toContain('no-store');
});

it('lleva a iniciar sesión si la cuenta se borró con la sesión abierta', function () {
    $usuario = User::factory()->padre()->create();
    $this->post(route('login.store'), ['email' => $usuario->email, 'password' => 'password']);

    // Se borra sin pasar por la aplicación y se olvida la cuenta que el guard tenía en memoria,
    // como ocurre entre dos peticiones reales.
    User::whereKey($usuario->id)->delete();
    $this->app['auth']->forgetGuards();

    $this->get(route('familias.inicio'))->assertRedirect(route('login'));
});
