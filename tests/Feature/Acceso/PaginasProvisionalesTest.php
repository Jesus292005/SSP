<?php

use App\Enums\Rol;
use App\Models\User;

// Tabla "Accesos denegados que deben tener prueba" de contracts/rutas.md (FR-018, FR-019).

dataset('paginas de cada rol', [
    'administración' => ['/administracion', Rol::Administradora],
    'staff' => ['/staff', Rol::Staff],
    'familias' => ['/familias', Rol::Padre],
]);

it('muestra a cada rol su página provisional', function (string $url, Rol $rol) {
    $usuario = User::factory()->{$rol->value}()->create();

    $this->actingAs($usuario)->get($url)->assertOk();
})->with('paginas de cada rol');

it('niega con 403 la página de un rol a los otros dos roles', function (string $url, Rol $rolDuenio) {
    $otrosRoles = array_filter(Rol::cases(), fn (Rol $rol) => $rol !== $rolDuenio);

    foreach ($otrosRoles as $rol) {
        $this->actingAs(User::factory()->{$rol->value}()->create())
            ->get($url)
            ->assertForbidden();
    }
})->with('paginas de cada rol');

it('manda a iniciar sesión a quien no tiene sesión', function (string $url) {
    $this->get($url)->assertRedirect(route('login'));
})->with('paginas de cada rol');

it('redirige la raíz a la página del rol con sesión', function (string $url, Rol $rol) {
    $this->actingAs(User::factory()->{$rol->value}()->create())
        ->get('/')
        ->assertRedirect($url);
})->with('paginas de cada rol');

it('redirige la raíz a iniciar sesión sin sesión', function () {
    $this->get('/')->assertRedirect(route('login'));
});

it('muestra en la página provisional un estado vacío dentro del layout', function () {
    $this->actingAs(User::factory()->staff()->create())
        ->get('/staff')
        ->assertSee('id="menu-lateral"', false)
        ->assertSee('data-componente="estado-vacio"', false);
});
