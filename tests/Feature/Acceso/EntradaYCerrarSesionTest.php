<?php

use App\Models\User;

// La 002 reemplaza la entrada provisional de la 001 por "Iniciar sesión" (FR-011; research
// §10). Las pruebas del cierre de sesión pasaron a CerrarSesionTest, con su destino nuevo.

it('ya no tiene la entrada provisional', function () {
    $this->get('/acceso')->assertNotFound();
});

it('lleva a iniciar sesión a quien abre la raíz sin sesión', function () {
    $this->get('/')->assertRedirect(route('login'));
});

it('lleva a iniciar sesión a quien abre una página con sesión sin tenerla', function (string $ruta) {
    $this->get(route($ruta))->assertRedirect(route('login'));
})->with(['administracion.inicio', 'staff.inicio', 'familias.inicio']);

it('lleva al inicio de su rol a quien ya tiene sesión y abre la raíz', function () {
    $this->actingAs(User::factory()->padre()->create())
        ->get('/')
        ->assertRedirect(route('familias.inicio'));
});
