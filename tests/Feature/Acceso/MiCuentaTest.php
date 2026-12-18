<?php

use App\Models\RegistroAuditoria;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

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

it('cambia el correo con la contraseña, lo deja sin verificar y lleva a "Revisa tu correo"', function () {
    $this->actingAs($this->padre)
        ->put(route('familias.mi-cuenta.datos'), datosDeContacto($this->padre, [
            'email' => ' Nuevo@Example.com ',
            'contrasena_actual' => 'password',
        ]))
        ->assertRedirect(route('verification.notice'))
        ->assertSessionHas('aviso.tipo', 'exito');

    $this->padre->refresh();
    expect($this->padre->email)->toBe('nuevo@example.com')
        ->and($this->padre->hasVerifiedEmail())->toBeFalse();
    Notification::assertSentTo($this->padre, VerifyEmail::class);

    $registro = RegistroAuditoria::sole();
    expect($registro->accion)->toBe('correo.cambiado')
        ->and($registro->campos)->toBeNull()
        ->and(json_encode($registro->toArray()))->not->toContain('example.com');

    $this->get(route('familias.mi-cuenta'))->assertRedirect(route('verification.notice'));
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
]);

it('pide iniciar sesión para "Mi cuenta"', function (string $metodo, string $ruta) {
    $this->call($metodo, route($ruta))->assertRedirect(route('login'));
})->with([
    ['GET', 'familias.mi-cuenta'],
    ['PUT', 'familias.mi-cuenta.datos'],
    ['PUT', 'familias.mi-cuenta.contrasena'],
    ['PUT', 'familias.mi-cuenta.avisos'],
]);
