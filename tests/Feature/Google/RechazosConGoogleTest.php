<?php

use App\Enums\MotivoDeRechazoConGoogle;
use App\Enums\OrigenConGoogle;
use App\Models\RegistroAuditoria;
use App\Models\User;
use Tests\Fixtures\GoogleSimulado;

// Rechazos al entrar con Google (004, FR-011 a FR-014; contracts/rutas.md, "Mensajes de rechazo").

it('rechaza, explica el motivo en "Iniciar sesión" y lo registra sin cambiar la cuenta', function (string $motivo, Closure $crear, OrigenConGoogle $origen) {
    $cuenta = $crear();
    $antes = $cuenta?->fresh()->getAttributes();

    GoogleSimulado::regresar('persona@example.com', $origen)
        ->assertRedirect(route('login'))
        ->assertSessionHas('rechazo_google', $motivo);

    $this->assertGuest();
    $this->get(route('login'))->assertSee(MotivoDeRechazoConGoogle::from($motivo)->mensaje());
    expect($cuenta?->fresh()->getAttributes())->toBe($antes)
        ->and(RegistroAuditoria::sole())
        ->accion->toBe('sesion.fallida')
        ->user_id->toBe($cuenta?->id)
        ->campos->toEqual(['origen' => 'google', 'motivo' => $motivo]);
})->with([
    'desactivada' => ['cuenta_desactivada', fn () => User::factory()->desactivado()->create(['email' => 'persona@example.com'])],
    'invitada' => ['invitacion_sin_aceptar', fn () => User::factory()->invitado()->create(['email' => 'persona@example.com'])],
    'otra cuenta de Google' => ['otra_cuenta_de_google', fn () => User::factory()->padre()->conGoogle('999')->create(['email' => 'persona@example.com'])],
])->with([OrigenConGoogle::IniciarSesion, OrigenConGoogle::Registro]);

it('ofrece crear una cuenta si el correo no tiene una', function () {
    GoogleSimulado::regresar('persona@example.com')->assertRedirect(route('login'));

    $this->get(route('login'))
        ->assertSee('No hay una cuenta con ese correo.')
        ->assertSee('crea tu cuenta')
        ->assertSee('espera la invitación de la administradora');
    expect(User::count())->toBe(0)
        ->and(RegistroAuditoria::sole())
        ->user_id->toBeNull()
        ->campos->toEqual(['origen' => 'google', 'motivo' => 'sin_cuenta']);
});

it('rechaza en la pantalla de origen un correo que Google no confirma, sin registrarlo', function (OrigenConGoogle $origen, string $pantalla, mixed $valor) {
    $cuenta = User::factory()->padre()->create();

    GoogleSimulado::regresar($cuenta->email, $origen, datos: ['email_verified' => $valor])
        ->assertRedirect(route($pantalla))
        ->assertSessionHas('rechazo_google', 'correo_no_confirmado_por_google');

    $this->assertGuest();
    expect($cuenta->fresh()->tieneGoogle())->toBeFalse()->and(RegistroAuditoria::count())->toBe(0);
})->with([
    [OrigenConGoogle::IniciarSesion, 'login'],
    [OrigenConGoogle::Registro, 'registro'],
])->with(['falso' => false, 'texto' => 'false', 'sin dato' => null]);

it('con sesión iniciada lleva a la página inicial', function () {
    $this->actingAs(User::factory()->padre()->create());

    $this->post(route('google.continuar'), ['origen' => 'registro'])->assertRedirect(route('familias.inicio'));
    $this->get(route('google.regreso'))->assertRedirect(route('familias.inicio'));
    $this->get(route('registro.completar'))->assertRedirect(route('familias.inicio'));
    $this->post(route('registro.completar.guardar'))->assertRedirect(route('familias.inicio'));
});
