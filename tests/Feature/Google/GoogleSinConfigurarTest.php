<?php

use App\Mail\InvitacionDeStaff;
use App\Models\InvitacionStaff;
use App\Models\User;
use Database\Factories\InvitacionStaffFactory;
use Illuminate\Support\Facades\URL;

// Sin credenciales de Google, el sistema funciona como antes de la 004 (FR-002c).

beforeEach(function (): void {
    config(['services.google.client_secret' => null]);
    $this->invitacion = InvitacionStaff::factory()->create();
});

it('no menciona Google en ninguna pantalla ni en el correo 3', function () {
    $enlace = URL::temporarySignedRoute('staff.activar', $this->invitacion->expira_en, ['token' => InvitacionStaffFactory::TOKEN]);

    foreach ([route('login'), route('registro'), $enlace, route('staff.activar', ['token' => 'x'])] as $pagina) {
        $this->get($pagina)->assertOk()->assertDontSee('Google');
    }

    $this->actingAs(User::factory()->administradora()->create())->get(route('administracion.staff'))
        ->assertSee('Recibirá un correo para crear su contraseña.')
        ->assertDontSee('Google');
    $this->actingAs(User::factory()->staff()->create())->withSession(['cuenta_activada' => true])->get(route('staff.cuenta-activada'))
        ->assertOk()->assertDontSee('Google');

    expect((new InvitacionDeStaff('Laura', 'Daniel', $enlace, '25 dic 2026, 18:40'))->render())
        ->not->toContain('Google');
});

it('responde 404 en las rutas de Google', function () {
    $this->post(route('google.continuar'), ['origen' => 'iniciar_sesion'])->assertNotFound();
    $this->get(route('google.regreso'))->assertNotFound();
    $this->post(URL::temporarySignedRoute('staff.activar.google', $this->invitacion->expira_en, ['token' => InvitacionStaffFactory::TOKEN]))->assertNotFound();
});
