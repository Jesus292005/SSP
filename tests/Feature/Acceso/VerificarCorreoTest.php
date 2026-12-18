<?php

use App\Models\RegistroAuditoria;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Symfony\Component\Mailer\Exception\TransportException;

// Historia 2 de la 002: verificar el correo (escenarios 4 a 11; FR-018 a FR-020 y FR-026a).

/**
 * Enlace del correo 1 para la cuenta, como lo arma Laravel.
 */
function enlaceDeVerificacion(User $cuenta, int $minutos = 1440): string
{
    return URL::temporarySignedRoute('verification.verify', now()->addMinutes($minutos), [
        'id' => $cuenta->getKey(),
        'hash' => sha1($cuenta->getEmailForVerification()),
    ]);
}

beforeEach(function () {
    Notification::fake();
});

it('lleva a "Revisa tu correo" al padre sin verificar y le muestra su correo', function () {
    $cuenta = User::factory()->padre()->unverified()->create(['email' => 'laura@example.com']);

    $this->actingAs($cuenta)->get(route('familias.inicio'))->assertRedirect(route('verification.notice'));

    $this->get(route('verification.notice'))
        ->assertOk()
        ->assertSee('Revisa tu correo')
        ->assertSee('laura@example.com')
        ->assertSee('href="'.route('verification.comprobar').'"', false)
        ->assertSee('action="'.route('verification.send').'"', false)
        ->assertSee('href="'.route('verification.corregir').'"', false)
        ->assertSee('action="'.route('cerrar-sesion').'"', false);
});

it('verifica el correo con el enlace vigente y lo registra', function () {
    $cuenta = User::factory()->padre()->unverified()->create();

    $this->actingAs($cuenta)
        ->get(enlaceDeVerificacion($cuenta))
        ->assertRedirect(route('familias.inicio'))
        ->assertSessionHas('aviso.tipo', 'exito');

    expect($cuenta->fresh()->hasVerifiedEmail())->toBeTrue();

    $registro = RegistroAuditoria::sole();
    expect($registro->accion)->toBe('correo.verificado')
        ->and($registro->user_id)->toBe($cuenta->id)
        ->and($registro->campos)->toBeNull();

    $this->get(route('familias.inicio'))->assertOk();
});

it('no verifica con un enlace vencido y ofrece reenviarlo', function () {
    $cuenta = User::factory()->padre()->unverified()->create();
    $enlace = enlaceDeVerificacion($cuenta);

    $this->travel(24 * 60 + 1)->minutes();

    $this->actingAs($cuenta)
        ->get($enlace)
        ->assertRedirect(route('verification.notice'))
        ->assertSessionHas('aviso.tipo', 'error');

    expect($cuenta->fresh()->hasVerifiedEmail())->toBeFalse()
        ->and(RegistroAuditoria::count())->toBe(0);
});

it('no verifica con la firma alterada', function () {
    $cuenta = User::factory()->padre()->unverified()->create();

    $this->actingAs($cuenta)
        ->get(enlaceDeVerificacion($cuenta).'0')
        ->assertRedirect(route('verification.notice'))
        ->assertSessionHas('aviso.tipo', 'error');

    expect($cuenta->fresh()->hasVerifiedEmail())->toBeFalse();
});

it('no cambia ninguna cuenta si se abre el enlace de otra', function () {
    $duena = User::factory()->padre()->unverified()->create();
    $otra = User::factory()->padre()->unverified()->create();

    $this->actingAs($otra)
        ->get(enlaceDeVerificacion($duena))
        ->assertRedirect(route('verification.notice'))
        ->assertSessionHas('aviso.tipo', 'error');

    expect($duena->fresh()->hasVerifiedEmail())->toBeFalse()
        ->and($otra->fresh()->hasVerifiedEmail())->toBeFalse();
});

it('no verifica si el correo cambió después de enviar el enlace', function () {
    $cuenta = User::factory()->padre()->unverified()->create(['email' => 'antes@example.com']);
    $enlace = enlaceDeVerificacion($cuenta);
    $cuenta->update(['email' => 'despues@example.com']);

    $this->actingAs($cuenta)->get($enlace)->assertRedirect(route('verification.notice'));

    expect($cuenta->fresh()->hasVerifiedEmail())->toBeFalse();
});

it('lleva a la página inicial sin cambios a quien ya verificó', function () {
    $cuenta = User::factory()->padre()->create();
    $verificadaEn = $cuenta->email_verified_at;

    $this->actingAs($cuenta)
        ->get(enlaceDeVerificacion($cuenta))
        ->assertRedirect(route('familias.inicio'))
        ->assertSessionMissing('aviso');

    expect($cuenta->fresh()->email_verified_at->equalTo($verificadaEn))->toBeTrue()
        ->and(RegistroAuditoria::count())->toBe(0);

    $this->get(route('verification.notice'))->assertRedirect(route('familias.inicio'));
});

it('pide iniciar sesión para usar el enlace y lo completa al entrar', function () {
    $cuenta = User::factory()->padre()->unverified()->create();
    $enlace = enlaceDeVerificacion($cuenta);

    $this->get($enlace)->assertRedirect(route('login'));

    $this->post(route('login.store'), ['email' => $cuenta->email, 'password' => 'password'])
        ->assertRedirect($enlace);

    $this->get($enlace)->assertRedirect(route('familias.inicio'));
    expect($cuenta->fresh()->hasVerifiedEmail())->toBeTrue();
});

it('reenvía el correo 1 y limita los reenvíos a uno por minuto y seis por hora', function () {
    $cuenta = User::factory()->padre()->unverified()->create();
    $this->actingAs($cuenta)->from(route('verification.notice'));

    $this->post(route('verification.send'))
        ->assertRedirect(route('verification.notice'))
        ->assertSessionHas('aviso.tipo', 'exito');
    Notification::assertSentToTimes($cuenta, VerifyEmail::class, 1);

    $this->post(route('verification.send'))->assertSessionHas('aviso.tipo', 'advertencia');
    Notification::assertSentToTimes($cuenta, VerifyEmail::class, 1);

    foreach (range(2, 6) as $envio) {
        $this->travel(61)->seconds();
        $this->post(route('verification.send'))->assertSessionHas('aviso.tipo', 'exito');
    }
    Notification::assertSentToTimes($cuenta, VerifyEmail::class, 6);

    $this->travel(61)->seconds();
    $this->post(route('verification.send'))->assertSessionHas('aviso.tipo', 'advertencia');
    Notification::assertSentToTimes($cuenta, VerifyEmail::class, 6);
});

it('muestra un aviso de error si no se puede reenviar el correo 1', function () {
    $cuenta = User::factory()->padre()->unverified()->create();
    Notification::shouldReceive('send')->andThrow(new TransportException('falla simulada'));

    $this->actingAs($cuenta)
        ->from(route('verification.notice'))
        ->post(route('verification.send'))
        ->assertRedirect(route('verification.notice'))
        ->assertSessionHas('aviso.tipo', 'error');
});

it('"Ya verifiqué mi correo" regresa con un aviso si aún no verifica', function () {
    $this->actingAs(User::factory()->padre()->unverified()->create())
        ->from(route('verification.notice'))
        ->get(route('verification.comprobar'))
        ->assertRedirect(route('verification.notice'))
        ->assertSessionHas('aviso.tipo', 'informativo')
        ->assertSessionHas('aviso.titulo', 'Aún no verificamos tu correo');
});

it('"Ya verifiqué mi correo" lleva a la página inicial a quien ya verificó', function () {
    $this->actingAs(User::factory()->padre()->create())
        ->get(route('verification.comprobar'))
        ->assertRedirect(route('familias.inicio'))
        ->assertSessionHas('aviso.tipo', 'exito');
});

it('no deja a la administradora ni al staff usar las rutas de verificación', function (string $estado, string $metodo, string $ruta) {
    $cuenta = User::factory()->{$estado}()->create();
    $direccion = $ruta === 'verification.verify' ? enlaceDeVerificacion($cuenta) : route($ruta);

    $this->actingAs($cuenta)->call($metodo, $direccion)->assertForbidden();
})->with(['administradora', 'staff'])->with([
    ['GET', 'verification.notice'],
    ['GET', 'verification.comprobar'],
    ['POST', 'verification.send'],
    ['GET', 'verification.verify'],
    ['GET', 'verification.corregir'],
    ['PUT', 'verification.corregir.guardar'],
]);

it('nunca muestra "Revisa tu correo" a la administradora ni al staff', function (string $estado, string $inicio) {
    $this->actingAs(User::factory()->{$estado}()->create())
        ->get(route($inicio))
        ->assertOk();
})->with([
    ['administradora', 'administracion.inicio'],
    ['staff', 'staff.inicio'],
]);

it('pide iniciar sesión en las rutas de verificación', function (string $metodo, string $ruta) {
    $this->call($metodo, route($ruta))->assertRedirect(route('login'));
})->with([
    ['GET', 'verification.notice'],
    ['GET', 'verification.comprobar'],
    ['POST', 'verification.send'],
    ['GET', 'verification.corregir'],
    ['PUT', 'verification.corregir.guardar'],
]);

it('corrige el correo con la contraseña, lo deja sin verificar y reenvía el correo 1', function () {
    $cuenta = User::factory()->padre()->unverified()->create(['email' => 'mal@example.com']);

    $this->actingAs($cuenta)
        ->get(route('verification.corregir'))
        ->assertOk()
        ->assertSee('autocomplete="current-password"', false);

    $this->put(route('verification.corregir.guardar'), ['email' => ' Bien@Example.com ', 'contrasena_actual' => 'password'])
        ->assertRedirect(route('verification.notice'))
        ->assertSessionHas('aviso.tipo', 'exito');

    $cuenta->refresh();
    expect($cuenta->email)->toBe('bien@example.com')
        ->and($cuenta->hasVerifiedEmail())->toBeFalse();
    Notification::assertSentTo($cuenta, VerifyEmail::class);

    $registro = RegistroAuditoria::sole();
    expect($registro->accion)->toBe('correo.cambiado')
        ->and($registro->campos)->toBeNull()
        ->and(json_encode($registro->toArray()))->not->toContain('example.com');
});

it('no corrige el correo con la contraseña incorrecta o un correo de otra cuenta', function (array $datos, string $campo) {
    User::factory()->padre()->create(['email' => 'ocupado@example.com']);
    $cuenta = User::factory()->padre()->unverified()->create(['email' => 'mal@example.com']);

    $this->actingAs($cuenta)
        ->from(route('verification.corregir'))
        ->put(route('verification.corregir.guardar'), $datos)
        ->assertRedirect(route('verification.corregir'))
        ->assertSessionHasErrors($campo)
        ->assertSessionMissing('_old_input.contrasena_actual');

    expect($cuenta->fresh()->email)->toBe('mal@example.com')
        ->and(RegistroAuditoria::count())->toBe(0);
    Notification::assertNothingSent();
})->with([
    'contraseña incorrecta' => [['email' => 'bien@example.com', 'contrasena_actual' => 'otra'], 'contrasena_actual'],
    'sin contraseña' => [['email' => 'bien@example.com', 'contrasena_actual' => ''], 'contrasena_actual'],
    'correo de otra cuenta' => [['email' => 'Ocupado@example.com', 'contrasena_actual' => 'password'], 'email'],
    'correo sin formato' => [['email' => 'bien', 'contrasena_actual' => 'password'], 'email'],
]);

it('limita "Corregir mi correo" a seis envíos por hora por cuenta', function () {
    $cuenta = User::factory()->padre()->unverified()->create(['email' => 'mal@example.com']);
    $this->actingAs($cuenta)->from(route('verification.corregir'));

    foreach (range(1, 6) as $envio) {
        $this->put(route('verification.corregir.guardar'), ['email' => 'bien@example.com', 'contrasena_actual' => 'otra'])
            ->assertSessionHasErrors('contrasena_actual');
    }

    $this->put(route('verification.corregir.guardar'), ['email' => 'bien@example.com', 'contrasena_actual' => 'password'])
        ->assertRedirect(route('verification.corregir'))
        ->assertSessionHas('aviso.tipo', 'advertencia');

    expect($cuenta->fresh()->email)->toBe('mal@example.com');
    Notification::assertNothingSent();
});

it('lleva a "Mi cuenta" a quien ya verificó y abre corregir mi correo', function () {
    $this->actingAs(User::factory()->padre()->create())
        ->get(route('verification.corregir'))
        ->assertRedirect(route('familias.mi-cuenta'));
});
