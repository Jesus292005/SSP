<?php

use App\Enums\OrigenConGoogle;
use App\Models\User;
use Tests\Fixtures\GoogleSimulado;

// Límites de la 004 (FR-030).

it('limita "Continuar con Google" a 30 por minuto', function () {
    GoogleSimulado::responder('persona@example.com');

    foreach (range(1, 30) as $intento) {
        $this->post(route('google.continuar'), ['origen' => 'iniciar_sesion'])->assertRedirectContains('socialite.fake');
    }

    $this->from(route('login'))->post(route('google.continuar'), ['origen' => 'iniciar_sesion'])
        ->assertRedirect(route('login'))
        ->assertSessionHas('aviso.tipo', 'advertencia');
});

it('cuenta juntos "Crea tu cuenta" y "Completa tus datos"', function () {
    GoogleSimulado::regresar('persona@example.com', OrigenConGoogle::Registro);

    foreach (range(1, 5) as $intento) {
        $this->post(route('registro.guardar'))->assertSessionHasErrors();
        $this->post(route('registro.completar.guardar'))->assertSessionHasErrors();
    }

    $this->post(route('registro.completar.guardar'), ['nombre' => 'Laura', 'apellido_paterno' => 'Castro', 'telefono' => '6461234567'])
        ->assertSessionHas('aviso.tipo', 'advertencia');
    expect(User::count())->toBe(0);
});
