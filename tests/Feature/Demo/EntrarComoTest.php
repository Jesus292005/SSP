<?php

use App\Enums\Rol;
use App\Models\RegistroAuditoria;
use App\Models\Suplencia;
use App\Models\User;

// Selector "Entrar como…" del modo demo (FR-040 a FR-042, FR-053).

// Con APP_ENV=local Laravel verifica el token CSRF (también en las pruebas). Se envía un
// token conocido, guardado en la sesión, para probar el flujo con la protección activa.
const TOKEN_DE_PRUEBA = 'token-csrf-de-prueba-0123456789abcdef0123';

beforeEach(function () {
    $this->arrancarCon('local', true);
});

it('muestra un estado vacío con la indicación de preparar el demo si no hay usuarios', function () {
    $this->get('/demo/entrar-como')
        ->assertOk()
        ->assertSee('data-componente="estado-vacio"', false)
        ->assertSee('demo:preparar');
});

it('agrupa a los usuarios por rol, sin pedir contraseña', function () {
    User::factory()->administradora()->create(['nombre' => 'Patricia', 'apellido_paterno' => 'Robles']);
    User::factory()->staff()->create(['nombre' => 'Daniel', 'apellido_paterno' => 'Castañeda']);
    User::factory()->padre()->create(['nombre' => 'Martha', 'apellido_paterno' => 'Soto']);

    $this->get('/demo/entrar-como')
        ->assertOk()
        ->assertSeeInOrder(['Administradora', 'Patricia Robles', 'Staff', 'Daniel Castañeda', 'Padres', 'Martha Soto'])
        ->assertSee('name="user_id"', false)
        ->assertDontSee('type="password"', false);
});

it('no pone el identificador del usuario en la URL', function () {
    User::factory()->staff()->create();

    $this->get('/demo/entrar-como')
        ->assertSee('method="POST"', false)
        ->assertDontSee('entrar-como?', false)
        ->assertDontSee('entrar-como/', false);
});

it('inicia la sesión, regenera el identificador, audita y lleva al inicio del rol', function (Rol $rol, string $inicio) {
    $usuario = User::factory()->create(['rol' => $rol]);
    $this->withSession(['_token' => TOKEN_DE_PRUEBA])->get('/demo/entrar-como');
    $sesionAntes = session()->getId();

    $this->post('/demo/entrar-como', ['_token' => TOKEN_DE_PRUEBA, 'user_id' => $usuario->id])
        ->assertRedirect($inicio);

    $this->assertAuthenticatedAs($usuario);
    expect(session()->getId())->not->toBe($sesionAntes);

    $registro = RegistroAuditoria::sole();
    expect($registro->accion)->toBe('sesion.iniciada')
        ->and($registro->user_id)->toBe($usuario->id)
        ->and($registro->rol_efectivo)->toBe($rol->value)
        ->and($registro->campos)->toBe(['origen' => 'modo_demo']);
})->with([
    'administradora' => [Rol::Administradora, '/administracion'],
    'staff' => [Rol::Staff, '/staff'],
    'padre' => [Rol::Padre, '/familias'],
]);

it('vuelve al selector con un aviso de error si el usuario no existe', function () {
    $this->withSession(['_token' => TOKEN_DE_PRUEBA])
        ->from('/demo/entrar-como')
        ->post('/demo/entrar-como', ['_token' => TOKEN_DE_PRUEBA, 'user_id' => 999999])
        ->assertRedirect(route('demo.selector'))
        ->assertSessionHas('aviso.tipo', 'error');

    $this->assertGuest();
    expect(RegistroAuditoria::count())->toBe(0);
});

it('lista solo las cuentas de staff que pueden entrar (003)', function () {
    User::factory()->staff()->create(['nombre' => 'Activa', 'apellido_paterno' => 'Staff']);
    User::factory()->invitado()->create(['nombre' => 'Invitada', 'apellido_paterno' => 'Staff']);
    User::factory()->desactivado()->create(['nombre' => 'Desactivada', 'apellido_paterno' => 'Staff']);
    User::factory()->administradora()->create(['nombre' => 'Patricia', 'apellido_paterno' => 'Robles']);
    User::factory()->padre()->create(['nombre' => 'Martha', 'apellido_paterno' => 'Soto']);

    $this->get('/demo/entrar-como')
        ->assertSee('Activa Staff')
        ->assertSee('Patricia Robles')
        ->assertSee('Martha Soto')
        ->assertDontSee('Invitada Staff')
        ->assertDontSee('Desactivada Staff');
});

it('no deja entrar como una cuenta de staff sin activar o desactivada (003)', function (string $estado) {
    $cuenta = User::factory()->{$estado}()->create();

    $this->withSession(['_token' => TOKEN_DE_PRUEBA])
        ->post('/demo/entrar-como', ['_token' => TOKEN_DE_PRUEBA, 'user_id' => $cuenta->id])
        ->assertRedirect(route('demo.selector'))
        ->assertSessionHas('aviso.tipo', 'error');

    $this->assertGuest();
})->with(['invitado', 'desactivado']);

it('la suplente entra con sus permisos de suplente (003)', function () {
    $suplente = Suplencia::factory()->vigente()->create()->user;

    $this->withSession(['_token' => TOKEN_DE_PRUEBA])
        ->post('/demo/entrar-como', ['_token' => TOKEN_DE_PRUEBA, 'user_id' => $suplente->id])
        ->assertRedirect(route('administracion.inicio'));

    expect(RegistroAuditoria::sole()->rol_efectivo)->toBe('suplente');
    $this->get(route('administracion.staff'))->assertOk()->assertSee('Suplente');
});

it('rechaza con 419 la elección sin token CSRF y no inicia sesión', function () {
    $usuario = User::factory()->administradora()->create();

    $this->post('/demo/entrar-como', ['user_id' => $usuario->id])->assertStatus(419);

    $this->withSession(['_token' => TOKEN_DE_PRUEBA])
        ->post('/demo/entrar-como', ['_token' => 'token-equivocado', 'user_id' => $usuario->id])
        ->assertStatus(419);

    $this->assertGuest();
    expect(RegistroAuditoria::count())->toBe(0);
});

it('lleva a iniciar sesión, con la franja "Modo demo", a quien entra sin sesión (002)', function () {
    $this->get('/')->assertRedirect(route('login'));

    $this->get(route('login'))
        ->assertSee('data-aviso-modo-demo', false)
        ->assertSee(route('demo.selector'), false);
});

it('muestra el aviso "Modo demo" en las pantallas con sesión y en el selector', function () {
    $this->actingAs(User::factory()->staff()->create())
        ->get('/staff')
        ->assertSee('Modo demo')
        ->assertSee(route('demo.selector'), false);
});
