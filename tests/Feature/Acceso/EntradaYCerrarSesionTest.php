<?php

use App\Models\RegistroAuditoria;
use App\Models\User;

// Entrada provisional y cierre de sesión de la 001 (FR-021, FR-053). phpunit.xml deja el
// modo demo apagado (DEMO_ACTIVO=false y APP_ENV=testing).

it('muestra la entrada provisional sin menú cuando el modo demo está apagado', function () {
    $this->get('/acceso')
        ->assertOk()
        ->assertSee('El acceso aún no está disponible')
        ->assertSee('images/logos/uabc.png', false)
        ->assertDontSee('id="menu-lateral"', false);
});

it('manda al inicio del rol a quien ya tiene sesión y abre la entrada', function () {
    $this->actingAs(User::factory()->padre()->create())
        ->get('/acceso')
        ->assertRedirect(route('familias.inicio'));
});

it('cierra la sesión, la registra en la auditoría y lleva a la entrada', function () {
    $usuario = User::factory()->staff()->create();

    $this->actingAs($usuario)
        ->post('/cerrar-sesion')
        ->assertRedirect(route('entrada'));

    $this->assertGuest();

    $registro = RegistroAuditoria::sole();
    expect($registro->accion)->toBe('sesion.cerrada')
        ->and($registro->user_id)->toBe($usuario->id)
        ->and($registro->rol_efectivo)->toBe('staff')
        ->and($registro->campos)->toBe(['origen' => 'modo_demo']);
});

it('invalida la sesión y regenera el token al cerrar sesión', function () {
    $usuario = User::factory()->staff()->create();

    $this->actingAs($usuario)->withSession(['dato_previo' => 'algo']);
    $tokenAntes = session()->token();

    $this->post('/cerrar-sesion');

    expect(session()->has('dato_previo'))->toBeFalse()
        ->and(session()->token())->not->toBe($tokenAntes);
});

it('manda a la entrada a quien cierra sesión sin tenerla, sin registrar nada', function () {
    $this->post('/cerrar-sesion')->assertRedirect(route('entrada'));

    expect(RegistroAuditoria::count())->toBe(0);
});

it('no cierra la sesión si la auditoría no se puede guardar', function () {
    $usuario = User::factory()->staff()->create();

    // Simula una falla de la base de datos al insertar en la auditoría.
    RegistroAuditoria::creating(fn () => throw new RuntimeException('falla simulada'));

    $this->actingAs($usuario)
        ->from('/staff')
        ->post('/cerrar-sesion')
        ->assertRedirect('/staff')
        ->assertSessionHas('aviso.tipo', 'error');

    $this->assertAuthenticatedAs($usuario);
});
