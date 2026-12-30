<?php

use App\Models\RegistroAuditoria;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Symfony\Component\Mailer\Exception\TransportException;

// Historia 4 de la 002: "Mi cuenta" del padre (escenarios 1 a 8; FR-025 a FR-029).

/**
 * Datos actuales de la cuenta para el formulario de datos de contacto, con los cambios pedidos.
 *
 * @param  array<string, mixed>  $cambios
 * @return array<string, mixed>
 */
function datosDeContacto(User $cuenta, array $cambios = []): array
{
    return array_merge([
        'nombre' => $cuenta->nombre,
        'apellido_paterno' => $cuenta->apellido_paterno,
        'apellido_materno' => $cuenta->apellido_materno,
        'telefono' => $cuenta->telefono,
        'email' => $cuenta->email,
        'contrasena_actual' => '',
    ], $cambios);
}

beforeEach(function () {
    Notification::fake();
    $this->padre = User::factory()->padre()->create([
        'nombre' => 'Laura',
        'apellido_paterno' => 'Castro',
        'apellido_materno' => 'Vega',
        'telefono' => '6461234567',
        'email' => 'laura@example.com',
    ]);
});

it('muestra los datos, el correo verificado, los avisos, el cambio de contraseña y la privacidad', function () {
    $this->actingAs($this->padre)
        ->get(route('familias.mi-cuenta'))
        ->assertOk()
        ->assertSee('Mi cuenta')
        ->assertSee('value="Laura"', false)
        ->assertSee('value="6461234567"', false)
        ->assertSee('value="laura@example.com"', false)
        ->assertSee('Correo verificado')
        ->assertSee('Solo si cambias tu correo')
        ->assertSee('name="recibe_avisos"', false)
        ->assertSee('Cambiar contraseña')
        ->assertSee('Privacidad');
});

it('muestra "Mi cuenta" en el menú solo a los padres', function () {
    $this->actingAs($this->padre)->get(route('familias.inicio'))
        ->assertSee('href="'.route('familias.mi-cuenta').'"', false);

    $this->actingAs(User::factory()->staff()->create())->get(route('staff.inicio'))
        ->assertDontSee('Mi cuenta');
});

it('guarda nombre, apellidos y teléfono y registra solo los nombres de los campos que cambiaron', function () {
    $this->actingAs($this->padre)
        ->from(route('familias.mi-cuenta'))
        ->put(route('familias.mi-cuenta.datos'), datosDeContacto($this->padre, [
            'nombre' => 'Laura Elena',
            'telefono' => '646 765-4321',
        ]))
        ->assertRedirect(route('familias.mi-cuenta'))
        ->assertSessionHas('aviso.tipo', 'exito');

    $this->padre->refresh();
    expect($this->padre->nombre)->toBe('Laura Elena')
        ->and($this->padre->telefono)->toBe('6467654321')
        ->and($this->padre->hasVerifiedEmail())->toBeTrue();

    $registro = RegistroAuditoria::sole();
    expect($registro->accion)->toBe('cuenta.editada')
        ->and($registro->campos)->toBe(['nombre' => null, 'telefono' => null]);
    Notification::assertNothingSent();
});

it('no registra nada si se guarda sin cambios', function () {
    $this->actingAs($this->padre)
        ->put(route('familias.mi-cuenta.datos'), datosDeContacto($this->padre))
        ->assertSessionHas('aviso.tipo', 'exito');

    expect(RegistroAuditoria::count())->toBe(0);
});

it('valida los datos de contacto', function (array $cambios, string $campo) {
    $this->actingAs($this->padre)
        ->from(route('familias.mi-cuenta'))
        ->put(route('familias.mi-cuenta.datos'), datosDeContacto($this->padre, $cambios))
        ->assertRedirect(route('familias.mi-cuenta'))
        ->assertSessionHasErrors($campo);

    expect($this->padre->fresh()->only(['nombre', 'apellido_paterno', 'telefono', 'email']))->toBe([
        'nombre' => 'Laura', 'apellido_paterno' => 'Castro', 'telefono' => '6461234567', 'email' => 'laura@example.com',
    ]);
})->with([
    'nombre vacío' => [['nombre' => ''], 'nombre'],
    'apellido paterno vacío' => [['apellido_paterno' => ''], 'apellido_paterno'],
    'teléfono corto' => [['telefono' => '64612'], 'telefono'],
    'correo sin formato' => [['email' => 'laura', 'contrasena_actual' => 'password'], 'email'],
]);

it('pide la contraseña actual correcta para cambiar el correo', function (string $contrasena) {
    $this->actingAs($this->padre)
        ->from(route('familias.mi-cuenta'))
        ->put(route('familias.mi-cuenta.datos'), datosDeContacto($this->padre, [
            'email' => 'nuevo@example.com',
            'contrasena_actual' => $contrasena,
        ]))
        ->assertSessionHasErrors('contrasena_actual')
        ->assertSessionMissing('_old_input.contrasena_actual');

    expect($this->padre->fresh()->email)->toBe('laura@example.com')
        ->and(RegistroAuditoria::count())->toBe(0);
    Notification::assertNothingSent();
})->with(['sin contraseña' => '', 'incorrecta' => 'otra-contrasena']);

it('deja el correo nuevo pendiente y conserva el anterior verificado', function () {
    $this->actingAs($this->padre)
        ->from(route('familias.mi-cuenta'))
        ->put(route('familias.mi-cuenta.datos'), datosDeContacto($this->padre, [
            'email' => ' Nuevo@Example.com ',
            'contrasena_actual' => 'password',
        ]))
        ->assertRedirect(route('familias.mi-cuenta'))
        ->assertSessionHas('aviso.tipo', 'exito');

    $this->padre->refresh();
    expect($this->padre->email)->toBe('laura@example.com')
        ->and($this->padre->correo_pendiente)->toBe('nuevo@example.com')
        ->and($this->padre->hasVerifiedEmail())->toBeTrue();
    Notification::assertSentTo($this->padre, VerifyEmail::class, fn ($correo, $canales, User $destinataria) => $destinataria->routeNotificationFor('mail') === 'nuevo@example.com'
        && str_contains($correo->toMail($destinataria)->viewData['enlace'], sha1('nuevo@example.com')));

    $registro = RegistroAuditoria::sole();
    expect($registro->accion)->toBe('correo.cambio_solicitado')
        ->and($registro->campos)->toBeNull()
        ->and(json_encode($registro->toArray()))->not->toContain('example.com');

    $this->get(route('familias.mi-cuenta'))
        ->assertOk()
        ->assertSee('Correo verificado')
        ->assertSee('Falta verificar tu correo nuevo')
        ->assertSee('nuevo@example.com')
        ->assertSee('value="laura@example.com"', false)
        ->assertSee('action="'.route('familias.mi-cuenta.correo.reenviar').'"', false)
        ->assertSee('action="'.route('familias.mi-cuenta.correo.cancelar').'"', false);
});

it('no entra ni recupera la contraseña con el correo pendiente', function () {
    $this->padre->forceFill(['correo_pendiente' => 'nuevo@example.com'])->save();

    $this->post(route('login.store'), ['email' => 'nuevo@example.com', 'password' => 'password'])->assertSessionHasErrors('email');
    $this->assertGuest();

    $this->post(route('password.email'), ['email' => 'nuevo@example.com']);
    Notification::assertNothingSent();

    $this->post(route('password.email'), ['email' => 'laura@example.com']);
    Notification::assertSentTo($this->padre, ResetPassword::class, fn ($correo, $canales, User $destinataria) => $destinataria->email === 'laura@example.com');

    $this->post(route('login.store'), ['email' => 'laura@example.com', 'password' => 'password']);
    $this->assertAuthenticatedAs($this->padre);
});

it('permite registrar una dirección que otra cuenta tiene pendiente', function () {
    $this->padre->forceFill(['correo_pendiente' => 'nuevo@example.com'])->save();

    $this->post(route('registro.guardar'), [
        'nombre' => 'Ana', 'apellido_paterno' => 'Ruiz', 'telefono' => '6461112233', 'email' => 'nuevo@example.com',
        'password' => 'contrasena-nueva', 'password_confirmation' => 'contrasena-nueva',
    ])->assertSessionHasNoErrors();

    expect(User::where('email', 'nuevo@example.com')->exists())->toBeTrue();
});

it('reenvía el correo 1 a la dirección pendiente, con límite', function () {
    $this->padre->forceFill(['correo_pendiente' => 'nuevo@example.com'])->save();
    $this->actingAs($this->padre)->from(route('familias.mi-cuenta'));

    $this->post(route('familias.mi-cuenta.correo.reenviar'))
        ->assertRedirect(route('familias.mi-cuenta'))
        ->assertSessionHas('aviso.tipo', 'exito');
    $this->post(route('familias.mi-cuenta.correo.reenviar'))->assertSessionHas('aviso.tipo', 'advertencia');

    Notification::assertSentToTimes($this->padre, VerifyEmail::class, 1);
    Notification::assertSentTo($this->padre, VerifyEmail::class, fn ($correo, $canales, User $destinataria) => $destinataria->email === 'nuevo@example.com');
});

it('no reenvía ni cancela nada sin un correo pendiente', function () {
    $this->actingAs($this->padre)->from(route('familias.mi-cuenta'));

    $this->post(route('familias.mi-cuenta.correo.reenviar'))->assertRedirect(route('familias.mi-cuenta'))->assertSessionMissing('aviso');
    $this->delete(route('familias.mi-cuenta.correo.cancelar'))->assertRedirect(route('familias.mi-cuenta'))->assertSessionMissing('aviso');

    Notification::assertNothingSent();
    expect(RegistroAuditoria::count())->toBe(0);
});

it('avisa si no se pudo enviar el correo a la dirección pendiente', function (string $metodo, string $ruta, array $datos, string $tipo) {
    $this->padre->forceFill(['correo_pendiente' => 'nuevo@example.com'])->save();
    Notification::shouldReceive('send')->andThrow(new TransportException('nuevo@example.com rechazado'));

    $this->actingAs($this->padre)
        ->from(route('familias.mi-cuenta'))
        ->call($metodo, route($ruta), datosDeContacto($this->padre, $datos))
        ->assertRedirect(route('familias.mi-cuenta'))
        ->assertSessionHas('aviso.tipo', $tipo);

    expect($this->padre->fresh()->correo_pendiente)->not->toBeNull();
})->with([
    'al cambiarlo' => ['PUT', 'familias.mi-cuenta.datos', ['email' => 'otro@example.com', 'contrasena_actual' => 'password'], 'advertencia'],
    'al reenviar' => ['POST', 'familias.mi-cuenta.correo.reenviar', [], 'error'],
]);

it('cancela el cambio de correo y lo registra', function () {
    $this->padre->forceFill(['correo_pendiente' => 'nuevo@example.com'])->save();

    $this->actingAs($this->padre)
        ->from(route('familias.mi-cuenta'))
        ->delete(route('familias.mi-cuenta.correo.cancelar'))
        ->assertRedirect(route('familias.mi-cuenta'))
        ->assertSessionHas('aviso.tipo', 'exito');

    expect($this->padre->fresh()->only(['email', 'correo_pendiente']))->toBe(['email' => 'laura@example.com', 'correo_pendiente' => null]);
    $registro = RegistroAuditoria::sole();
    expect($registro->accion)->toBe('correo.cambio_cancelado')
        ->and($registro->campos)->toBe(['motivo' => 'cancelado']);
});

it('conserva el correo pendiente al guardar otros datos', function () {
    $this->padre->forceFill(['correo_pendiente' => 'nuevo@example.com'])->save();

    $this->actingAs($this->padre)->put(route('familias.mi-cuenta.datos'), datosDeContacto($this->padre, ['telefono' => '6467654321']));

    expect($this->padre->fresh()->only(['telefono', 'correo_pendiente']))->toBe(['telefono' => '6467654321', 'correo_pendiente' => 'nuevo@example.com']);
    Notification::assertNothingSent();
});

it('limita los cambios de correo, pero no los demás datos', function () {
    $this->actingAs($this->padre)->from(route('familias.mi-cuenta'));

    foreach (range(1, 6) as $numero) {
        $this->put(route('familias.mi-cuenta.datos'), datosDeContacto($this->padre, ['email' => "nuevo{$numero}@example.com", 'contrasena_actual' => 'password']))
            ->assertSessionHas('aviso.tipo', 'exito');
    }
    $this->put(route('familias.mi-cuenta.datos'), datosDeContacto($this->padre, ['email' => 'nuevo7@example.com', 'contrasena_actual' => 'password']))
        ->assertSessionHas('aviso.tipo', 'advertencia');
    expect($this->padre->fresh()->correo_pendiente)->toBe('nuevo6@example.com');

    $this->put(route('familias.mi-cuenta.datos'), datosDeContacto($this->padre, ['telefono' => '6467654321']))
        ->assertSessionHas('aviso.tipo', 'exito');
});

it('no acepta el correo de otra cuenta', function () {
    User::factory()->padre()->create(['email' => 'ocupado@example.com']);

    $this->actingAs($this->padre)
        ->put(route('familias.mi-cuenta.datos'), datosDeContacto($this->padre, [
            'email' => 'ocupado@example.com',
            'contrasena_actual' => 'password',
        ]))
        ->assertSessionHasErrors('email');

    expect($this->padre->fresh()->email)->toBe('laura@example.com');
});

it('cambia la contraseña, conserva la sesión actual y cierra las demás', function () {
    $tokenAnterior = $this->padre->getRememberToken();
    $this->actingAs($this->padre)->get(route('familias.mi-cuenta'));
    $sesionActual = session()->getId();
    foreach ([[$this->padre, $sesionActual], [$this->padre, 'otro-dispositivo']] as [$duena, $id]) {
        DB::table('sessions')->insert(['id' => $id, 'user_id' => $duena->id, 'payload' => '', 'last_activity' => time()]);
    }

    // Se manda la cookie de sesión, como un navegador, para que la petición siga en la misma sesión.
    $this->withCookie(config('session.cookie'), $sesionActual)
        ->from(route('familias.mi-cuenta'))
        ->put(route('familias.mi-cuenta.contrasena'), [
            'contrasena_actual' => 'password',
            'password' => 'contrasena-nueva',
            'password_confirmation' => 'contrasena-nueva',
        ])
        ->assertRedirect(route('familias.mi-cuenta'))
        ->assertSessionHas('aviso.tipo', 'exito');

    expect($this->padre->fresh()->getRememberToken())->not->toBe($tokenAnterior)->not->toBeEmpty();
    expect(Hash::check('contrasena-nueva', $this->padre->fresh()->password))->toBeTrue()
        ->and(DB::table('sessions')->where('user_id', $this->padre->id)->pluck('id')->all())->toBe([$sesionActual]);
    $this->assertAuthenticatedAs($this->padre);

    $registro = RegistroAuditoria::sole();
    expect($registro->accion)->toBe('contrasena.cambiada')
        ->and($registro->campos)->toBeNull();
});

it('valida el cambio de contraseña en su propio formulario', function (array $datos, string $campo) {
    $this->actingAs($this->padre)
        ->from(route('familias.mi-cuenta'))
        ->put(route('familias.mi-cuenta.contrasena'), $datos)
        ->assertRedirect(route('familias.mi-cuenta'))
        ->assertSessionHasErrorsIn('cambiarContrasena', $campo);

    expect(Hash::check('password', $this->padre->fresh()->password))->toBeTrue()
        ->and(RegistroAuditoria::count())->toBe(0);
})->with([
    'actual incorrecta' => [['contrasena_actual' => 'otra', 'password' => 'contrasena-nueva', 'password_confirmation' => 'contrasena-nueva'], 'contrasena_actual'],
    'corta' => [['contrasena_actual' => 'password', 'password' => 'corta12', 'password_confirmation' => 'corta12'], 'password'],
    'sin coincidir' => [['contrasena_actual' => 'password', 'password' => 'contrasena-nueva', 'password_confirmation' => 'distinta-123'], 'password'],
]);

it('apaga y enciende los avisos de nuevos eventos y lo registra', function () {
    $this->actingAs($this->padre)->from(route('familias.mi-cuenta'));

    $this->put(route('familias.mi-cuenta.avisos'), ['recibe_avisos' => '0'])
        ->assertRedirect(route('familias.mi-cuenta'))
        ->assertSessionHas('aviso.tipo', 'exito');
    expect($this->padre->fresh()->recibe_avisos)->toBeFalse();

    $this->put(route('familias.mi-cuenta.avisos'), ['recibe_avisos' => '1']);
    expect($this->padre->fresh()->recibe_avisos)->toBeTrue();

    expect(RegistroAuditoria::orderBy('id')->pluck('campos')->all())->toBe([
        ['recibe_avisos' => false],
        ['recibe_avisos' => true],
    ]);
});

it('valida el valor de los avisos', function () {
    $this->actingAs($this->padre)
        ->put(route('familias.mi-cuenta.avisos'), ['recibe_avisos' => 'quizá'])
        ->assertSessionHasErrors('recibe_avisos');

    expect($this->padre->fresh()->recibe_avisos)->toBeTrue();
});

it('niega "Mi cuenta" a la administradora y al staff', function (string $estado, string $metodo, string $ruta) {
    $cuenta = User::factory()->{$estado}()->create();
    $telefonoAntes = $cuenta->telefono;

    $this->actingAs($cuenta)
        ->call($metodo, route($ruta), ['telefono' => '6460000000', 'recibe_avisos' => '0'])
        ->assertForbidden();

    expect($cuenta->fresh()->telefono)->toBe($telefonoAntes);
})->with(['administradora', 'staff'])->with([
    ['GET', 'familias.mi-cuenta'],
    ['PUT', 'familias.mi-cuenta.datos'],
    ['PUT', 'familias.mi-cuenta.contrasena'],
    ['PUT', 'familias.mi-cuenta.avisos'],
    ['POST', 'familias.mi-cuenta.correo.reenviar'],
    ['DELETE', 'familias.mi-cuenta.correo.cancelar'],
]);

it('lleva a "Revisa tu correo" al padre sin verificar', function (string $metodo, string $ruta) {
    $this->actingAs(User::factory()->padre()->unverified()->create())
        ->call($metodo, route($ruta))
        ->assertRedirect(route('verification.notice'));
})->with([
    ['GET', 'familias.mi-cuenta'],
    ['PUT', 'familias.mi-cuenta.datos'],
    ['PUT', 'familias.mi-cuenta.contrasena'],
    ['PUT', 'familias.mi-cuenta.avisos'],
    ['POST', 'familias.mi-cuenta.correo.reenviar'],
    ['DELETE', 'familias.mi-cuenta.correo.cancelar'],
]);

it('pide iniciar sesión para "Mi cuenta"', function (string $metodo, string $ruta) {
    $this->call($metodo, route($ruta))->assertRedirect(route('login'));
})->with([
    ['GET', 'familias.mi-cuenta'],
    ['PUT', 'familias.mi-cuenta.datos'],
    ['PUT', 'familias.mi-cuenta.contrasena'],
    ['PUT', 'familias.mi-cuenta.avisos'],
    ['POST', 'familias.mi-cuenta.correo.reenviar'],
    ['DELETE', 'familias.mi-cuenta.correo.cancelar'],
]);
