<?php

use App\Models\RegistroAuditoria;
use App\Models\Suplencia;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Tests\Fixtures\GoogleSimulado;

// Historia 1 de la 004: entrar con Google (FR-001 a FR-010).

it('deja entrar a cada rol y lo lleva a su página inicial', function (string $rol, string $inicio) {
    $cuenta = User::factory()->{$rol}()->conGoogle(GoogleSimulado::ID)->create();

    GoogleSimulado::regresar($cuenta->email)->assertRedirect(route($inicio))->assertSessionMissing('aviso');

    $this->assertAuthenticatedAs($cuenta);
    expect(RegistroAuditoria::sole())
        ->accion->toBe('sesion.iniciada')
        ->user_id->toBe($cuenta->id)
        ->campos->toBe(['origen' => 'google']);
})->with([
    'administradora' => ['administradora', 'administracion.inicio'],
    'staff' => ['staff', 'staff.inicio'],
    'padre' => ['padre', 'familias.inicio'],
]);

it('lleva a la suplente vigente a su página inicial', function () {
    $cuenta = Suplencia::factory()->vigente()->create()->user;

    GoogleSimulado::regresar($cuenta->email)->assertRedirect(route($cuenta->rutaInicio()));
});

it('regresa a la página que la persona intentaba abrir', function () {
    $cuenta = User::factory()->padre()->create();
    $this->get(route('familias.mi-cuenta'))->assertRedirect(route('login'));

    GoogleSimulado::regresar($cuenta->email)->assertRedirect(route('familias.mi-cuenta'));
});

it('vincula la cuenta la primera vez sin tocar la contraseña ni el correo', function () {
    $cuenta = User::factory()->padre()->create(['email' => 'laura.castro@example.com']);

    GoogleSimulado::regresar('Laura.Castro@Example.com');

    $despues = $cuenta->fresh();
    expect($despues->google_id)->toBe(GoogleSimulado::ID)
        ->and($despues->password)->toBe($cuenta->password)
        ->and($despues->email)->toBe('laura.castro@example.com')
        ->and(RegistroAuditoria::orderBy('id')->pluck('accion')->all())->toBe(['google.vinculado', 'sesion.iniciada']);

    Auth::logout();
    $this->post(route('login.store'), ['email' => $cuenta->email, 'password' => 'password'])->assertRedirect(route('familias.inicio'));
});

it('busca primero por la cuenta de Google y después por el correo', function () {
    $vinculada = User::factory()->padre()->conGoogle(GoogleSimulado::ID)->create(['email' => 'anterior@example.com']);
    User::factory()->padre()->create(['email' => 'nuevo@example.com']);

    GoogleSimulado::regresar('nuevo@example.com');

    $this->assertAuthenticatedAs($vinculada);
    expect($vinculada->fresh()->email)->toBe('anterior@example.com');
});

it('deja entrar a la administradora que nunca creó su contraseña', function () {
    $cuenta = User::factory()->administradora()->sinContrasena()->create();

    GoogleSimulado::regresar($cuenta->email)->assertRedirect(route('administracion.inicio'));

    expect($cuenta->fresh()->tieneContrasena())->toBeFalse();
});

it('regenera la sesión y no deja una cookie de "Recordarme"', function () {
    $cuenta = User::factory()->padre()->create();
    $this->get(route('login'));
    $antes = session()->getId();

    $respuesta = GoogleSimulado::regresar($cuenta->email);

    expect(session()->getId())->not->toBe($antes);
    $respuesta->assertCookieMissing(Auth::guard('web')->getRecallerName());
});
