<?php

use App\Enums\EstadoCuentaStaff;
use App\Enums\Rol;
use App\Mail\InvitacionDeStaff;
use App\Models\InvitacionStaff;
use App\Models\RegistroAuditoria;
use App\Models\Suplencia;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Symfony\Component\Mailer\Exception\TransportException;

// Historia 1: invitar staff (FR-001 a FR-004 y FR-029; contracts/rutas.md y contracts/correos.md).

function datosDeInvitacion(array $cambios = []): array
{
    return array_merge([
        'nombre' => 'Daniel',
        'apellido_paterno' => 'Castañeda',
        'apellido_materno' => 'Ruiz',
        'email' => 'daniel.castaneda@example.com',
    ], $cambios);
}

beforeEach(function () {
    Mail::fake();
    Notification::fake();
    $this->administradora = User::factory()->administradora()->create(['nombre' => 'Laura', 'apellido_paterno' => 'Méndez', 'apellido_materno' => null]);
});

it('muestra el botón y la ventana "Invitar staff" a la administradora', function () {
    $this->actingAs($this->administradora)->get(route('administracion.staff'))
        ->assertOk()
        ->assertSee('Invitar staff')
        ->assertSee('Enviar invitación')
        ->assertSee('Recibirá un correo para activar su cuenta con Google o con una contraseña. Solo verá datos de menores en los eventos asignados y mientras estén en curso.')
        ->assertDontSee('Asignar a eventos');
});

it('crea la cuenta de staff sin contraseña y envía el correo 3 con un enlace firmado de 7 días', function () {
    $this->freezeSecond();

    $this->actingAs($this->administradora)->post(route('administracion.staff.invitar'), datosDeInvitacion())
        ->assertRedirect(route('administracion.staff'))
        ->assertSessionHas('aviso.tipo', 'exito');

    $cuenta = User::where('email', 'daniel.castaneda@example.com')->sole();
    expect($cuenta->rol)->toBe(Rol::Staff)
        ->and($cuenta->estado_staff)->toBe(EstadoCuentaStaff::InvitacionEnviada)
        ->and($cuenta->password)->toBeNull()
        ->and($cuenta->email_verified_at)->toBeNull()
        ->and($cuenta->activada_en)->toBeNull();

    $invitacion = InvitacionStaff::sole();
    expect($invitacion->user_id)->toBe($cuenta->id)
        ->and($invitacion->enviada_por)->toBe($this->administradora->id)
        ->and($invitacion->usada_en)->toBeNull()
        ->and($invitacion->expira_en->equalTo(now()->addDays(7)))->toBeTrue()
        ->and(strlen($invitacion->token_hash))->toBe(64);

    Mail::assertSent(InvitacionDeStaff::class, function (InvitacionDeStaff $correo) use ($cuenta, $invitacion) {
        $peticion = Request::create($correo->enlace);
        $token = Str::afterLast(parse_url($correo->enlace, PHP_URL_PATH), '/');

        return $correo->hasTo($cuenta->email)
            && $correo->nombreDeQuienInvita === 'Laura Méndez'
            && $correo->nombre === 'Daniel'
            && URL::hasValidSignature($peticion)
            && str_starts_with($correo->enlace, route('staff.activar', ['token' => $token]))
            && InvitacionStaff::huella($token) === $invitacion->token_hash
            && ! str_contains($correo->enlace, 'daniel');
    });
});

it('no envía el correo 1 ("Confirma tu correo") al invitar', function () {
    $this->actingAs($this->administradora)->post(route('administracion.staff.invitar'), datosDeInvitacion());

    Notification::assertNothingSent();
    Notification::assertNotSentTo(User::where('email', 'daniel.castaneda@example.com')->sole(), VerifyEmail::class);
});

it('registra la cuenta creada y la invitación enviada sin datos personales', function () {
    $this->actingAs($this->administradora)->post(route('administracion.staff.invitar'), datosDeInvitacion());

    $cuenta = User::where('email', 'daniel.castaneda@example.com')->sole();
    $registros = RegistroAuditoria::orderBy('id')->get();

    expect($registros->pluck('accion')->all())->toBe(['cuenta.creada', 'invitacion.enviada'])
        ->and($registros->pluck('entidad_id')->unique()->all())->toBe([$cuenta->id])
        ->and($registros->pluck('user_id')->unique()->all())->toBe([$this->administradora->id])
        ->and($registros[0]->campos)->toBe(['rol' => 'staff'])
        ->and(array_keys($registros[1]->campos))->toBe(['expira_en'])
        ->and(json_encode($registros->pluck('campos')))->not->toContain('daniel');
});

it('normaliza el correo a minúsculas y sin espacios', function () {
    $this->actingAs($this->administradora)->post(route('administracion.staff.invitar'), datosDeInvitacion(['email' => '  Daniel.Castaneda@EXAMPLE.com ']));

    expect(User::where('email', 'daniel.castaneda@example.com')->exists())->toBeTrue();
});

it('acepta la invitación sin apellido materno', function () {
    $this->actingAs($this->administradora)->post(route('administracion.staff.invitar'), datosDeInvitacion(['apellido_materno' => '']))
        ->assertSessionHasNoErrors();

    expect(User::where('email', 'daniel.castaneda@example.com')->sole()->apellido_materno)->toBeNull();
});

it('rechaza datos faltantes o inválidos con los errores en la bolsa "invitar"', function () {
    $this->actingAs($this->administradora)
        ->from(route('administracion.staff'))
        ->post(route('administracion.staff.invitar'), ['nombre' => '', 'apellido_paterno' => '', 'email' => 'no-es-correo'])
        ->assertRedirect(route('administracion.staff'))
        ->assertSessionHasErrorsIn('invitar', ['nombre', 'apellido_paterno', 'email'])
        ->assertSessionHasInput('email', 'no-es-correo');

    expect(User::where('rol', Rol::Staff)->exists())->toBeFalse();
    Mail::assertNothingSent();
});

it('rechaza un correo que ya pertenece a una cuenta de cualquier rol', function (string $rol) {
    User::factory()->{$rol}()->create(['email' => 'daniel.castaneda@example.com']);

    $this->actingAs($this->administradora)->post(route('administracion.staff.invitar'), datosDeInvitacion())
        ->assertSessionHasErrorsIn('invitar', ['email']);

    expect(InvitacionStaff::exists())->toBeFalse();
    Mail::assertNothingSent();
})->with(['administradora', 'staff', 'padre', 'invitado']);

it('vuelve a abrir la ventana con lo escrito si hay errores', function () {
    $this->actingAs($this->administradora)
        ->from(route('administracion.staff'))
        ->post(route('administracion.staff.invitar'), datosDeInvitacion(['email' => 'no-es-correo']));

    $this->actingAs($this->administradora)->get(route('administracion.staff'))
        ->assertSee('data-abrir-invitar="true"', false)
        ->assertSee('value="Daniel"', false);
});

it('no guarda nada si falla el envío del correo y vuelve a abrir la ventana con lo escrito', function () {
    Mail::shouldReceive('to')->andThrow(new TransportException('falla simulada'));

    $this->actingAs($this->administradora)
        ->from(route('administracion.staff'))
        ->post(route('administracion.staff.invitar'), datosDeInvitacion())
        ->assertRedirect(route('administracion.staff'))
        ->assertSessionHas('aviso.tipo', 'error')
        ->assertSessionHas('abrir_invitar', true)
        ->assertSessionHasInput('email', 'daniel.castaneda@example.com');

    expect(User::where('rol', Rol::Staff)->exists())->toBeFalse()
        ->and(InvitacionStaff::exists())->toBeFalse()
        ->and(RegistroAuditoria::exists())->toBeFalse();
});

it('niega invitar a la suplente, al staff y a los padres', function (string $quien) {
    $usuario = match ($quien) {
        'suplente' => Suplencia::factory()->vigente()->create()->user,
        'staff' => User::factory()->staff()->create(),
        'padre' => User::factory()->padre()->create(),
    };

    $this->actingAs($usuario)->post(route('administracion.staff.invitar'), datosDeInvitacion())
        ->assertForbidden();

    expect(User::where('email', 'daniel.castaneda@example.com')->exists())->toBeFalse();
    Mail::assertNothingSent();
})->with(['suplente', 'staff', 'padre']);

it('no muestra "Invitar staff" a la suplente', function () {
    $suplente = Suplencia::factory()->vigente()->create()->user;

    $this->actingAs($suplente)->get(route('administracion.staff'))
        ->assertOk()
        ->assertDontSee('Invitar staff');
});

it('manda a iniciar sesión a quien invita sin sesión', function () {
    $this->post(route('administracion.staff.invitar'), datosDeInvitacion())
        ->assertRedirect(route('login'));
});
