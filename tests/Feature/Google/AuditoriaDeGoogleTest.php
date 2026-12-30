<?php

use App\Enums\OrigenConGoogle;
use App\Models\InvitacionStaff;
use App\Models\RegistroAuditoria;
use App\Models\User;
use Database\Factories\InvitacionStaffFactory;
use Illuminate\Support\Facades\URL;
use Tests\Fixtures\GoogleSimulado;

// Auditoría de la 004 (FR-027 a FR-029). Las acciones y sus campos se prueban en cada historia.

it('no guarda correos, nombres ni identificadores de Google', function () {
    $cuenta = User::factory()->padre()->unverified()->create();
    GoogleSimulado::regresar($cuenta->email);
    auth()->logout();
    GoogleSimulado::regresar('sin.cuenta@example.com', id: '222');

    $registros = RegistroAuditoria::all()->toJson();
    expect($registros)->not->toContain('@')->not->toContain(GoogleSimulado::ID)->not->toContain('222"')->not->toContain($cuenta->nombre);
});

it('si la auditoría falla, no hay cambio ni sesión y regresa a "Iniciar sesión"', function () {
    $cuenta = User::factory()->padre()->create();
    RegistroAuditoria::creating(fn () => throw new RuntimeException('falla simulada'));

    GoogleSimulado::regresar($cuenta->email)->assertRedirect(route('login'))->assertSessionHas('aviso.tipo', 'error');

    $this->assertGuest();
    expect($cuenta->fresh()->tieneGoogle())->toBeFalse();
});

it('si la auditoría falla al registrarse o activar, no se crea ni se activa nada', function () {
    GoogleSimulado::regresar('laura@example.com', OrigenConGoogle::Registro);
    $invitacion = InvitacionStaff::factory()->create();
    $cuentas = User::count();
    RegistroAuditoria::creating(fn () => throw new RuntimeException('falla simulada'));

    $this->post(route('registro.completar.guardar'), ['nombre' => 'Laura', 'apellido_paterno' => 'Castro', 'telefono' => '6461234567']);
    $this->assertGuest();
    expect(User::count())->toBe($cuentas);

    GoogleSimulado::responder($invitacion->user->email);
    $this->post(URL::temporarySignedRoute('staff.activar.google', $invitacion->expira_en, ['token' => InvitacionStaffFactory::TOKEN]));
    $this->get(route('google.regreso'))->assertRedirect(route('login'));
    $this->assertGuest();
    expect($invitacion->fresh()->usada_en)->toBeNull()->and($invitacion->user->fresh()->tieneGoogle())->toBeFalse();
});
