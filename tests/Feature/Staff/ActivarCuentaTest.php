<?php

use App\Enums\EstadoCuentaStaff;
use App\Enums\MetodoActivacion;
use App\Models\InvitacionStaff;
use App\Models\RegistroAuditoria;
use App\Models\Suplencia;
use App\Models\User;
use Database\Factories\InvitacionStaffFactory;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

// Historia 1: activar la cuenta desde la invitación (FR-004, FR-006 a FR-009, FR-012 y FR-034;
// research §5; contracts/rutas.md).

function enlaceDeActivacion(InvitacionStaff $invitacion, string $token = InvitacionStaffFactory::TOKEN): string
{
    return URL::temporarySignedRoute('staff.activar', $invitacion->expira_en, ['token' => $token]);
}

function contrasenasValidas(): array
{
    return ['password' => 'una-contrasena-segura', 'password_confirmation' => 'una-contrasena-segura'];
}

beforeEach(function () {
    $this->invitacion = InvitacionStaff::factory()->create();
    $this->cuenta = $this->invitacion->user;
});

it('muestra "Activa tu cuenta" con el correo fijo y sin Google', function () {
    $this->get(enlaceDeActivacion($this->invitacion))
        ->assertOk()
        ->assertSee('Activa tu cuenta')
        ->assertSee($this->cuenta->email)
        ->assertSee('Es el correo con el que te invitaron; no se puede cambiar')
        ->assertSee('Nueva contraseña')
        ->assertSee('Confirmar contraseña')
        ->assertSee('Crear contraseña y entrar')
        ->assertDontSee('Google');
});

it('activa la cuenta, inicia sesión y muestra "Tu cuenta está lista"', function () {
    $this->freezeSecond();
    $enlace = enlaceDeActivacion($this->invitacion);
    $this->get($enlace);
    $sesionAnterior = session()->getId();

    $this->post($enlace, contrasenasValidas())
        ->assertRedirect(route('staff.cuenta-activada'));

    $this->cuenta->refresh();
    expect($this->cuenta->estado_staff)->toBe(EstadoCuentaStaff::Activa)
        ->and($this->cuenta->activada_en->equalTo(now()))->toBeTrue()
        ->and($this->cuenta->metodo_activacion)->toBe(MetodoActivacion::Contrasena)
        ->and($this->cuenta->email_verified_at)->not->toBeNull()
        ->and(password_verify('una-contrasena-segura', (string) $this->cuenta->password))->toBeTrue()
        ->and($this->invitacion->fresh()->usada_en->equalTo(now()))->toBeTrue()
        ->and(session()->getId())->not->toBe($sesionAnterior);
    $this->assertAuthenticatedAs($this->cuenta);

    $this->get(route('staff.cuenta-activada'))
        ->assertOk()
        ->assertSee('Tu cuenta está lista')
        ->assertSee('Ir a mis eventos')
        ->assertSee(route('staff.inicio'))
        ->assertDontSee('Te asignaron a')
        ->assertDontSee('Google');
});

it('registra la activación y el inicio de sesión', function () {
    $this->post(enlaceDeActivacion($this->invitacion), contrasenasValidas());

    $registros = RegistroAuditoria::orderBy('id')->get();
    expect($registros->pluck('accion')->all())->toBe(['cuenta.activada', 'sesion.iniciada'])
        ->and($registros->pluck('user_id')->unique()->all())->toBe([$this->cuenta->id])
        ->and($registros[0]->entidad_id)->toBe($this->cuenta->id)
        ->and($registros[0]->campos)->toBe(['metodo' => 'contrasena'])
        ->and($registros[1]->campos)->toBe(['origen' => 'activacion']);
});

it('sin el aviso de la activación, "Tu cuenta está lista" lleva al inicio', function () {
    $this->actingAs(User::factory()->staff()->create())->get(route('staff.cuenta-activada'))
        ->assertRedirect(route('staff.inicio'));
});

it('autoriza "Tu cuenta está lista" como página de staff', function () {
    $this->get(route('staff.cuenta-activada'))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->padre()->create())->get(route('staff.cuenta-activada'))->assertForbidden();
    $this->actingAs(Suplencia::factory()->vigente()->create()->user)
        ->withSession(['cuenta_activada' => true])
        ->get(route('staff.cuenta-activada'))
        ->assertOk();
});

it('rechaza una contraseña corta o que no coincide sin consumir el enlace', function (array $datos, string $campo) {
    $enlace = enlaceDeActivacion($this->invitacion);

    $this->from($enlace)->post($enlace, $datos)
        ->assertRedirect($enlace)
        ->assertSessionHasErrors($campo);

    expect($this->cuenta->fresh()->estado_staff)->toBe(EstadoCuentaStaff::InvitacionEnviada)
        ->and($this->invitacion->fresh()->usada_en)->toBeNull();
    $this->assertGuest();
})->with([
    'corta' => [['password' => 'corta', 'password_confirmation' => 'corta'], 'password'],
    'no coincide' => [['password' => 'una-contrasena-segura', 'password_confirmation' => 'otra-contrasena'], 'password'],
    'vacía' => [['password' => '', 'password_confirmation' => ''], 'password'],
]);

it('lleva a "Este enlace ya no es válido" con un enlace que no sirve', function (string $caso) {
    $enlace = match ($caso) {
        'vencido' => (function () {
            $enlace = enlaceDeActivacion($this->invitacion);
            $this->travel(7)->days();
            $this->travel(1)->minutes();

            return $enlace;
        })(),
        'usado' => (function () {
            $this->invitacion->update(['usada_en' => now()]);

            return enlaceDeActivacion($this->invitacion);
        })(),
        'reemplazado' => (function () {
            $enlace = enlaceDeActivacion($this->invitacion);
            $this->invitacion->delete();
            InvitacionStaff::factory()->conToken('otro-token')->create(['user_id' => $this->cuenta->id]);

            return $enlace;
        })(),
        'cancelado' => (function () {
            $enlace = enlaceDeActivacion($this->invitacion);
            $this->cuenta->delete();

            return $enlace;
        })(),
        'firma alterada' => enlaceDeActivacion($this->invitacion).'0',
        'token alterado' => URL::temporarySignedRoute('staff.activar', now()->addDay(), ['token' => 'token-inventado']),
    };

    $this->get($enlace)
        ->assertOk()
        ->assertSee('Este enlace ya no es válido')
        ->assertSee('Ir a iniciar sesión')
        ->assertDontSee('Crear contraseña y entrar');

    $this->post($enlace, contrasenasValidas())
        ->assertOk()
        ->assertSee('Este enlace ya no es válido');

    $this->assertGuest();
    expect(RegistroAuditoria::where('accion', 'cuenta.activada')->exists())->toBeFalse();
})->with(['vencido', 'usado', 'reemplazado', 'cancelado', 'firma alterada', 'token alterado']);

it('con una sesión iniciada lleva al inicio con un aviso y no consume el enlace', function () {
    $padre = User::factory()->padre()->create();
    $enlace = enlaceDeActivacion($this->invitacion);

    $this->actingAs($padre)->get($enlace)
        ->assertRedirect(route('familias.inicio'))
        ->assertSessionHas('aviso.tipo', 'informativo');

    $this->actingAs($padre)->post($enlace, contrasenasValidas())
        ->assertRedirect(route('familias.inicio'));

    expect($this->invitacion->fresh()->usada_en)->toBeNull()
        ->and($this->cuenta->fresh()->estado_staff)->toBe(EstadoCuentaStaff::InvitacionEnviada);
});

it('no deja iniciar sesión a una invitación sin aceptar y lo registra como intento fallido', function () {
    $this->post(route('login.store'), ['email' => $this->cuenta->email, 'password' => 'cualquier-cosa'])
        ->assertSessionHasErrors(['email' => 'El correo o la contraseña no son correctos.']);

    $this->assertGuest();
    $registro = RegistroAuditoria::sole();
    expect($registro->accion)->toBe('sesion.fallida')
        ->and($registro->user_id)->toBe($this->cuenta->id);
});

it('no envía el correo 2 a una invitación sin aceptar y responde lo mismo de siempre', function () {
    Notification::fake();

    $this->post(route('password.email'), ['email' => $this->cuenta->email])
        ->assertSessionHas('enlace_enviado', true);

    Notification::assertNotSentTo($this->cuenta, ResetPassword::class);
});

it('limita los intentos a 10 por minuto', function () {
    $enlace = URL::temporarySignedRoute('staff.activar', now()->addDay(), ['token' => 'token-inventado']);

    foreach (range(1, 10) as $intento) {
        $this->get($enlace)->assertOk();
    }

    $this->get($enlace)->assertRedirect()->assertSessionHas('aviso.tipo', 'advertencia');
});

it('sí envía el correo 2 a una cuenta de staff activa', function () {
    Notification::fake();
    $activa = User::factory()->staff()->create();

    $this->post(route('password.email'), ['email' => $activa->email]);

    Notification::assertSentTo($activa, ResetPassword::class);
});
