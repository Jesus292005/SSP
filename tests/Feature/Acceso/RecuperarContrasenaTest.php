<?php

use App\Models\RegistroAuditoria;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Symfony\Component\Mailer\Exception\TransportException;

// Historia 3 de la 002: recuperar la contraseña (escenarios 1 a 6; FR-021 a FR-024; SC-004 y SC-005).

/**
 * Pide el enlace y devuelve la página que ve la persona después de la redirección, sin el
 * token CSRF ni otros valores que cambian en cada petición.
 */
function pedirEnlace(string $correo): string
{
    $html = test()->from(route('password.request'))
        ->followingRedirects()
        ->post(route('password.email'), ['email' => $correo])
        ->assertOk()
        ->getContent();

    return (string) preg_replace(['/name="_token" value="[^"]+"/', '/value="[^"]*@[^"]*"/'], '', (string) $html);
}

/**
 * Enlace del correo 2 que recibió la cuenta.
 */
function enlaceDeRecuperacion(User $cuenta): string
{
    $enlace = null;

    Notification::assertSentTo($cuenta, ResetPassword::class, function (ResetPassword $correo) use ($cuenta, &$enlace): bool {
        $enlace = $correo->toMail($cuenta)->viewData['enlace'];

        return true;
    });

    return (string) $enlace;
}

/**
 * @param  array<string, string>  $cambios
 * @return array<string, string>
 */
function datosDeNuevaContrasena(string $enlace, array $cambios = []): array
{
    $consulta = [];
    parse_str((string) parse_url($enlace, PHP_URL_QUERY), $consulta);

    return array_merge([
        'token' => Str::afterLast((string) parse_url($enlace, PHP_URL_PATH), '/'),
        'email' => Crypt::decryptString((string) $consulta['cuenta']),
        'password' => 'contrasena-nueva',
        'password_confirmation' => 'contrasena-nueva',
    ], $cambios);
}

beforeEach(function () {
    Notification::fake();
});

it('muestra el formulario para pedir el enlace, con el regreso a iniciar sesión', function () {
    $this->get(route('password.request'))
        ->assertOk()
        ->assertSee('Recupera tu contraseña')
        ->assertSee('autocomplete="email"', false)
        ->assertSee('href="'.route('login').'"', false);
});

it('responde igual con un correo registrado, uno no registrado y uno que repite antes de un minuto', function () {
    $cuenta = User::factory()->padre()->create(['email' => 'laura@example.com']);

    $registrado = pedirEnlace('laura@example.com');
    $repetido = pedirEnlace('laura@example.com');
    $noRegistrado = pedirEnlace('nadie@example.com');

    expect($registrado)->toContain('Revisa tu correo')
        ->toContain('Enviar de nuevo')
        ->and($noRegistrado)->toBe($registrado)
        ->and($repetido)->toBe($registrado);

    Notification::assertSentToTimes($cuenta, ResetPassword::class, 1);
    Notification::assertCount(1);
});

it('conserva el correo para "Enviar de nuevo"', function () {
    $this->from(route('password.request'))
        ->post(route('password.email'), ['email' => 'laura@example.com'])
        ->assertRedirect(route('password.request'))
        ->assertSessionHas('enlace_enviado', true)
        ->assertSessionHasInput('email', 'laura@example.com');
});

it('limita a seis los pedidos por hora desde la misma IP', function () {
    foreach (range(1, 6) as $pedido) {
        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => "persona{$pedido}@example.com"])
            ->assertSessionHas('enlace_enviado', true);
    }

    $this->from(route('password.request'))
        ->post(route('password.email'), ['email' => 'persona7@example.com'])
        ->assertRedirect(route('password.request'))
        ->assertSessionHas('aviso.tipo', 'advertencia')
        ->assertSessionMissing('enlace_enviado');
});

it('no pone el correo en el enlace del correo 2', function () {
    $cuenta = User::factory()->padre()->create(['email' => 'laura@example.com']);
    pedirEnlace($cuenta->email);

    $enlace = enlaceDeRecuperacion($cuenta);

    expect($enlace)->toStartWith(url('/restablecer-contrasena/'))
        ->not->toContain('laura')
        ->not->toContain('email=')
        ->not->toContain(urlencode('laura@example.com'));
});

it('cambia la contraseña con el enlace, cierra todas las sesiones y lo registra', function () {
    $cuenta = User::factory()->padre()->create();
    $otra = User::factory()->padre()->create();
    foreach ([[$cuenta, 'sesion-1'], [$cuenta, 'sesion-2'], [$otra, 'sesion-3']] as [$duena, $id]) {
        DB::table('sessions')->insert(['id' => $id, 'user_id' => $duena->id, 'payload' => '', 'last_activity' => time()]);
    }
    pedirEnlace($cuenta->email);
    $enlace = enlaceDeRecuperacion($cuenta);

    $this->get($enlace)
        ->assertOk()
        ->assertSee('Crea una nueva contraseña')
        ->assertSee('type="hidden"', false)
        ->assertSee('autocomplete="new-password"', false);

    $this->post(route('password.update'), datosDeNuevaContrasena($enlace))
        ->assertRedirect(route('login'))
        ->assertSessionHas('aviso.tipo', 'exito');

    expect(Hash::check('contrasena-nueva', $cuenta->fresh()->password))->toBeTrue()
        ->and(DB::table('sessions')->where('user_id', $cuenta->id)->count())->toBe(0)
        ->and(DB::table('sessions')->where('user_id', $otra->id)->count())->toBe(1);

    $registro = RegistroAuditoria::sole();
    expect($registro->accion)->toBe('contrasena.restablecida')
        ->and($registro->user_id)->toBe($cuenta->id)
        ->and($registro->campos)->toBeNull();

    $this->post(route('login.store'), ['email' => $cuenta->email, 'password' => 'contrasena-nueva'])
        ->assertRedirect(route('familias.inicio'));
});

it('no acepta el enlace dos veces', function () {
    $cuenta = User::factory()->padre()->create();
    pedirEnlace($cuenta->email);
    $enlace = enlaceDeRecuperacion($cuenta);

    $this->post(route('password.update'), datosDeNuevaContrasena($enlace));

    $this->get($enlace)->assertOk()->assertSee('El enlace venció o ya se usó');
    $this->post(route('password.update'), datosDeNuevaContrasena($enlace, ['password' => 'otra-nueva-1', 'password_confirmation' => 'otra-nueva-1']))
        ->assertOk()
        ->assertSee('El enlace venció o ya se usó');

    expect(Hash::check('contrasena-nueva', $cuenta->fresh()->password))->toBeTrue();
});

it('no acepta el enlace después de 60 minutos', function () {
    $cuenta = User::factory()->padre()->create();
    pedirEnlace($cuenta->email);
    $enlace = enlaceDeRecuperacion($cuenta);

    $this->travel(61)->minutes();

    $this->get($enlace)
        ->assertOk()
        ->assertSee('El enlace venció o ya se usó')
        ->assertSee('href="'.route('password.request').'"', false);
    $this->post(route('password.update'), datosDeNuevaContrasena($enlace))->assertSee('El enlace venció o ya se usó');

    expect(Hash::check('password', $cuenta->fresh()->password))->toBeTrue();
});

it('no acepta un enlace con la cuenta alterada', function () {
    $cuenta = User::factory()->padre()->create();
    pedirEnlace($cuenta->email);
    $enlace = enlaceDeRecuperacion($cuenta);

    $this->get(Str::before($enlace, '?').'?cuenta=alterada')->assertOk()->assertSee('El enlace venció o ya se usó');
    $this->get(Str::before($enlace, '?'))->assertOk()->assertSee('El enlace venció o ya se usó');
});

it('deja sin efecto el enlace anterior al pedir uno nuevo', function () {
    $cuenta = User::factory()->padre()->create();
    pedirEnlace($cuenta->email);
    $anterior = enlaceDeRecuperacion($cuenta);

    $this->travel(61)->seconds();
    Notification::fake();
    pedirEnlace($cuenta->email);
    $nuevo = enlaceDeRecuperacion($cuenta);

    expect($nuevo)->not->toBe($anterior);
    $this->get($anterior)->assertSee('El enlace venció o ya se usó');
    $this->get($nuevo)->assertSee('Crea una nueva contraseña');
});

it('valida la contraseña nueva', function (array $cambios) {
    $cuenta = User::factory()->padre()->create();
    pedirEnlace($cuenta->email);
    $enlace = enlaceDeRecuperacion($cuenta);

    $this->from($enlace)
        ->post(route('password.update'), datosDeNuevaContrasena($enlace, $cambios))
        ->assertRedirect($enlace)
        ->assertSessionHasErrors('password');

    expect(Hash::check('password', $cuenta->fresh()->password))->toBeTrue();
})->with([
    'corta' => [['password' => 'corta12', 'password_confirmation' => 'corta12']],
    'sin confirmar' => [['password_confirmation' => 'distinta-123']],
]);

it('deja crear su primera contraseña a la cuenta que no tiene', function () {
    $cuenta = User::factory()->administradora()->sinContrasena()->create();
    $token = Password::broker()->createToken($cuenta);
    $enlace = route('password.reset', ['token' => $token, 'cuenta' => Crypt::encryptString($cuenta->email)]);

    $this->post(route('password.update'), datosDeNuevaContrasena($enlace))->assertRedirect(route('login'));

    expect($cuenta->fresh()->tieneContrasena())->toBeTrue();
});

it('lleva a su página inicial a quien ya tiene sesión', function (string $ruta) {
    $this->actingAs(User::factory()->staff()->create())
        ->get(route($ruta, ['token' => 'cualquiera']))
        ->assertRedirect(route('staff.inicio'));
})->with(['password.request', 'password.reset']);

it('deja pedir el enlace a quien está bloqueado por intentos de inicio de sesión', function () {
    $cuenta = User::factory()->padre()->create();
    foreach (range(1, 6) as $intento) {
        $this->post(route('login.store'), ['email' => $cuenta->email, 'password' => 'otra-contrasena']);
    }

    pedirEnlace($cuenta->email);

    Notification::assertSentTo($cuenta, ResetPassword::class);
});

it('responde igual aunque falle el envío del correo 2', function () {
    $cuenta = User::factory()->padre()->create();
    Notification::shouldReceive('send')->andThrow(new TransportException('falla simulada con '.$cuenta->email));
    // Se registra la falla con un texto fijo, sin el mensaje que trae el correo.
    Log::shouldReceive('error')->once()->with('No se pudo enviar un correo.', ['causa' => TransportException::class]);

    $this->from(route('password.request'))
        ->post(route('password.email'), ['email' => $cuenta->email])
        ->assertRedirect(route('password.request'))
        ->assertSessionHas('enlace_enviado', true);
});

it('descarta el correo pendiente al restablecer la contraseña', function () {
    Notification::fake();
    $cuenta = User::factory()->padre()->conCorreoPendiente()->create();
    pedirEnlace($cuenta->email);

    $this->post(route('password.update'), datosDeNuevaContrasena(enlaceDeRecuperacion($cuenta)))->assertRedirect(route('login'));

    expect($cuenta->fresh()->correo_pendiente)->toBeNull()
        ->and(RegistroAuditoria::where('accion', 'correo.cambio_cancelado')->sole()->campos)->toBe(['motivo' => 'contrasena_restablecida']);
});
