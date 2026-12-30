<?php

use App\Enums\Rol;
use App\Models\User;

// Layout común y menú lateral (FR-013 a FR-018, FR-055, FR-056). Los comportamientos de
// JavaScript se prueban por su HTML y atributos (constitución v1.4.0, "Pruebas y calidad");
// su interacción se revisa a mano con los pasos J1 a J3 de quickstart.md.

dataset('roles con su página', [
    'administradora' => [Rol::Administradora, '/administracion'],
    'staff' => [Rol::Staff, '/staff'],
    'padre' => [Rol::Padre, '/familias'],
]);

it('muestra los logotipos, el programa, el subtítulo y la descripción del rol', function (Rol $rol, string $url) {
    $usuario = User::factory()->{$rol->value}()->create(['nombre' => 'Lucía', 'apellido_paterno' => 'Ortega']);

    $this->actingAs($usuario)->get($url)
        ->assertOk()
        ->assertSee('images/logos/uabc.png', false)
        ->assertSee('images/logos/fiad.png', false)
        ->assertSee('Explorando, creando e innovando')
        ->assertSee($rol->subtituloMenu())
        ->assertSee('Menú')
        ->assertSee($rol->descripcion())
        ->assertSee('Lucía Ortega')
        ->assertSee('LO')
        ->assertSee('Cerrar sesión');
})->with('roles con su página');

it('muestra cada opción del menú solo a los roles indicados y resalta la actual', function () {
    config(['menu.opciones' => [
        ['texto' => 'Opción solo de staff', 'icono' => 'calendario', 'ruta' => 'staff.inicio', 'roles' => ['staff']],
    ]]);

    $this->actingAs(User::factory()->staff()->create())->get('/staff')
        ->assertSee('Opción solo de staff')
        ->assertSee('aria-current="page"', false);

    $this->actingAs(User::factory()->padre()->create())->get('/familias')
        ->assertDontSee('Opción solo de staff');

    $this->actingAs(User::factory()->administradora()->create())->get('/administracion')
        ->assertDontSee('Opción solo de staff');
});

it('mantiene marcada la opción en sus subpáginas (007)', function () {
    config(['menu.opciones' => [
        ['texto' => 'Staff', 'icono' => 'insignia', 'ruta' => 'administracion.staff', 'roles' => ['administradora']],
    ]]);
    $cuenta = User::factory()->staff()->create();

    $this->actingAs(User::factory()->administradora()->create())->get(route('administracion.staff.editar', $cuenta))
        ->assertSee('aria-current="page"', false);
});

it('no marca como actual una opción de otra ruta', function () {
    config(['menu.opciones' => [
        ['texto' => 'Otra sección', 'icono' => 'documento', 'ruta' => 'raiz', 'roles' => ['staff']],
    ]]);

    $this->actingAs(User::factory()->staff()->create())->get('/staff')
        ->assertSee('Otra sección')
        ->assertDontSee('aria-current="page"', false);
});

it('muestra a la administradora solo las opciones declaradas para su rol', function () {
    // En la 001 no había ninguna; la 003 agrega "Staff"; la 007, "Eventos", y la 016, "Auditoría" (config/menu.php).
    $html = $this->actingAs(User::factory()->administradora()->create())->get('/administracion')->getContent();

    expect(substr_count($html, 'data-opcion-menu'))->toBe(3)
        ->and($html)->toContain('href="'.route('administracion.eventos').'"')
        ->and($html)->toContain('href="'.route('administracion.staff').'"');
});

it('tiene el botón de menú móvil accesible y áreas táctiles de 44 px', function () {
    config(['menu.opciones' => [
        ['texto' => 'Opción de prueba', 'icono' => 'calendario', 'ruta' => 'staff.inicio', 'roles' => ['staff']],
    ]]);

    $html = $this->actingAs(User::factory()->staff()->create())->get('/staff')->getContent();

    expect($html)
        ->toContain('aria-controls="menu-lateral"')
        ->toContain('x-bind:aria-expanded="abierto.toString()"')
        ->toContain('aria-label="Abrir menú"')
        ->toMatch('/data-opcion-menu[^>]*class="[^"]*min-h-11/')
        ->toMatch('/aria-label="Abrir menú"[^>]*class="[^"]*min-h-11[^"]*min-w-11/');
});

it('arma el menú móvil con cierre por Escape, fondo, "X", foco y transición', function () {
    $html = $this->actingAs(User::factory()->staff()->create())->get('/staff')->getContent();

    expect($html)
        // El panel es el que controla el botón.
        ->toContain('id="menu-lateral"')
        // Escape, clic en el fondo oscurecido y botón "X".
        ->toContain('x-on:keydown.escape.window="cerrar()"')
        ->toMatch('/data-fondo-menu[^>]*x-on:click="cerrar\(\)"|x-on:click="cerrar\(\)"[^>]*data-fondo-menu/')
        ->toContain('aria-label="Cerrar menú"')
        // El foco vuelve al botón de menú (x-ref) y pasa al panel al abrir.
        ->toContain('x-ref="botonMenu"')
        ->toContain('$refs.botonMenu.focus()')
        ->toContain('x-ref="panelMenu"')
        // Se desliza desde la izquierda; en escritorio queda fijo y visible.
        ->toContain('-translate-x-full')
        ->toContain('transition-[translate,visibility]')
        ->toContain('lg:translate-x-0');
});

it('aguanta un nombre largo y la falta de apellido materno en el pie del menú', function () {
    $usuario = User::factory()->sinApellidoMaterno()->staff()->create([
        'nombre' => 'María de los Ángeles Guadalupe',
        'apellido_paterno' => 'Fernández-Villaseñor',
    ]);

    $this->actingAs($usuario)->get('/staff')
        ->assertSee('María de los Ángeles Guadalupe Fernández-Villaseñor')
        ->assertSee('MF')
        ->assertSee('truncate', false);
});
