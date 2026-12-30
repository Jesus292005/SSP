<?php

use App\Enums\OrigenConGoogle;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Tests\Fixtures\GoogleSimulado;

// Ida y regreso de Google (004, FR-002, FR-015 a FR-017 y FR-025; contracts/rutas.md, "Regreso").

it('manda a Google con selector de cuentas, PKCE, permisos mínimos y sin referer', function () {
    $respuesta = $this->post(route('google.continuar'), ['origen' => 'iniciar_sesion'])
        ->assertRedirectContains('https://accounts.google.com/')
        ->assertHeader('Referrer-Policy', 'no-referrer');

    parse_str((string) parse_url((string) $respuesta->headers->get('Location'), PHP_URL_QUERY), $parametros);
    expect($parametros)
        ->prompt->toBe('select_account')
        ->code_challenge_method->toBe('S256')
        ->redirect_uri->toBe(rtrim((string) config('app.url'), '/').'/google/regreso')
        ->and(explode(' ', $parametros['scope']))->toEqualCanonicalizing(['openid', 'profile', 'email'])
        ->and($parametros['state'])->not->toBeEmpty();
});

it('no acepta un origen desconocido ni el de la activación', function (?string $origen) {
    $this->from(route('login'))->post(route('google.continuar'), ['origen' => $origen])->assertSessionHasErrors('origen');
})->with([null, 'otro', 'activacion']);

it('rechaza un regreso sin proceso, con otro state o sin él', function (?string $state, bool $conProceso) {
    if ($conProceso) {
        $this->post(route('google.continuar'), ['origen' => 'registro']);
    }

    $this->get(route('google.regreso', array_filter(['state' => $state, 'code' => 'x'])))
        ->assertRedirect(route('login'))
        ->assertSessionHas('aviso.titulo', 'No pudimos continuar con Google');
    $this->assertGuest();
})->with([['alterado', true], [null, true], ['alterado', false]]);

it('atiende cada regreso una sola vez', function () {
    $cuenta = User::factory()->padre()->create();
    GoogleSimulado::regresar($cuenta->email);
    auth()->logout();

    $this->get(route('google.regreso'))->assertRedirect(route('login'));
    $this->assertGuest();
});

it('regresa a la pantalla de origen si la persona cancela o Google falla', function (string $origen, string $pantalla) {
    $this->post(route('google.continuar'), ['origen' => $origen]);
    $this->get(route('google.regreso', ['error' => 'access_denied']))
        ->assertRedirect(route($pantalla))
        ->assertSessionHas('aviso.tipo', 'informativo')
        ->assertSessionMissing(['state', 'code_verifier']);

    $this->post(route('google.continuar'), ['origen' => $origen]);
    $this->get(route('google.regreso', ['error' => 'server_error']))
        ->assertRedirect(route($pantalla))
        ->assertSessionHas('aviso.titulo', 'Google no está disponible');
})->with([['iniciar_sesion', 'login'], ['registro', 'registro']]);

it('registra una falla de Google sin su mensaje', function () {
    Log::shouldReceive('error')->once()->with('No se pudo continuar con Google.', ['causa' => RuntimeException::class]);
    GoogleSimulado::fallar(fn () => throw new RuntimeException('codigo-secreto de persona@example.com'));
    $this->post(route('google.continuar'), ['origen' => OrigenConGoogle::IniciarSesion->value]);

    $this->get(route('google.regreso'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('aviso.tipo', 'error');
});

it('trata como falla una respuesta sin identificador o sin correo', function (array $datos) {
    GoogleSimulado::regresar('persona@example.com', datos: $datos)
        ->assertSessionHas('aviso.titulo', 'Google no está disponible');
})->with([[['sub' => null]], [['email' => null]]]);
