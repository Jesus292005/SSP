<?php

use App\Enums\EstadoCuentaStaff;
use App\Enums\MetodoActivacion;
use App\Mail\InvitacionDeStaff;
use App\Models\InvitacionStaff;
use App\Models\RegistroAuditoria;
use App\Models\User;
use Database\Factories\InvitacionStaffFactory;
use Illuminate\Support\Facades\URL;
use Laravel\Socialite\Contracts\Factory;
use Laravel\Socialite\Facades\Socialite;
use Tests\Fixtures\GoogleSimulado;

// Historia 3 de la 004: activar la cuenta de staff con Google (FR-021 a FR-026).

function enlaceConGoogle(InvitacionStaff $invitacion, string $ruta = 'staff.activar.google', string $token = InvitacionStaffFactory::TOKEN): string
{
    return URL::temporarySignedRoute($ruta, $invitacion->expira_en, ['token' => $token]);
}

beforeEach(function () {
    $this->invitacion = InvitacionStaff::factory()->create();
    $this->cuenta = $this->invitacion->user;
    GoogleSimulado::responder($this->cuenta->email);
});

it('ofrece activar con Google y dice qué cuenta usar', function () {
    $this->get(enlaceConGoogle($this->invitacion, 'staff.activar'))
        ->assertOk()
        ->assertSee('Activa tu cuenta con Google o creando una contraseña.')
        ->assertSee('action="'.e(enlaceConGoogle($this->invitacion)).'"', false)
        ->assertSee('Usa la cuenta de Google de '.$this->cuenta->email);
});

it('activa la cuenta sin contraseña, inicia sesión y consume la invitación', function () {
    $this->freezeSecond();
    $this->post(enlaceConGoogle($this->invitacion))->assertRedirectContains('socialite.fake');
    $this->get(route('google.regreso'))->assertRedirect(route('staff.cuenta-activada'));

    $cuenta = $this->cuenta->fresh();
    expect($cuenta)
        ->estado_staff->toBe(EstadoCuentaStaff::Activa)
        ->metodo_activacion->toBe(MetodoActivacion::Google)
        ->google_id->toBe(GoogleSimulado::ID)
        ->and($cuenta->tieneContrasena())->toBeFalse()
        ->and($cuenta->hasVerifiedEmail())->toBeTrue()
        ->and($this->invitacion->fresh()->usada_en)->not->toBeNull();
    $this->assertAuthenticatedAs($cuenta);

    $registros = RegistroAuditoria::orderBy('id')->get();
    expect($registros->pluck('accion')->all())->toBe(['cuenta.activada', 'google.vinculado', 'sesion.iniciada'])
        ->and($registros[0]->campos)->toBe(['metodo' => 'google'])
        ->and($registros[2]->campos)->toBe(['origen' => 'activacion']);

    $this->get(route('staff.cuenta-activada'))
        ->assertSee('"Continuar con Google" y la cuenta', false)
        ->assertDontSee('contraseña');

    $this->actingAs(User::factory()->administradora()->create())->get(route('administracion.staff'))->assertSee('con Google');
});

it('rechaza otra cuenta de Google sin consumir la invitación', function (string $motivo, Closure $preparar) {
    $preparar($this->cuenta);

    $this->post(enlaceConGoogle($this->invitacion));
    $this->get(route('google.regreso'))
        ->assertRedirect(enlaceConGoogle($this->invitacion, 'staff.activar'))
        ->assertSessionHas('rechazo_google', $motivo);

    $this->assertGuest();
    expect($this->cuenta->fresh()->estado_staff)->toBe(EstadoCuentaStaff::InvitacionEnviada)
        ->and($this->cuenta->fresh()->google_id)->toBeNull()
        ->and($this->invitacion->fresh()->usada_en)->toBeNull()
        ->and(RegistroAuditoria::count())->toBe(0);
    $this->get(enlaceConGoogle($this->invitacion, 'staff.activar'))->assertOk()->assertSee('role="alert"', false);
})->with([
    'otro correo' => ['correo_distinto_al_de_la_invitacion', fn () => GoogleSimulado::responder('otra@example.com')],
    'en uso' => ['cuenta_de_google_en_uso', fn () => User::factory()->padre()->conGoogle(GoogleSimulado::ID)->create()],
    'sin confirmar' => ['correo_no_confirmado_por_google', fn (User $cuenta) => GoogleSimulado::responder($cuenta->email, datos: ['email_verified' => false])],
]);

it('vuelve a revisar la invitación al regresar de Google', function (Closure $cambiar) {
    $this->post(enlaceConGoogle($this->invitacion));
    $cambiar($this->invitacion);

    $this->get(route('google.regreso'))->assertOk()->assertSee('Este enlace ya no es válido');

    $this->assertGuest();
    expect(User::where('google_id', GoogleSimulado::ID)->exists())->toBeFalse();
})->with([
    'vencida' => [fn (InvitacionStaff $invitacion) => $invitacion->forceFill(['expira_en' => now()->subMinute()])->save()],
    'usada' => [fn (InvitacionStaff $invitacion) => $invitacion->forceFill(['usada_en' => now()])->save()],
    'cancelada' => [fn (InvitacionStaff $invitacion) => $invitacion->user->delete()],
]);

it('no va a Google con un enlace vencido o alterado', function (string $caso) {
    $enlace = match ($caso) {
        'token' => enlaceConGoogle($this->invitacion, token: str_repeat('x', 64)),
        'firma' => enlaceConGoogle($this->invitacion).'0',
        'vencido' => (function () {
            $enlace = enlaceConGoogle($this->invitacion);
            $this->travelTo($this->invitacion->expira_en->addMinute());

            return $enlace;
        })(),
    };

    $this->post($enlace)->assertOk()->assertSee('Este enlace ya no es válido');
})->with(['token', 'firma', 'vencido']);

it('con sesión iniciada lleva al inicio con un aviso', function () {
    $this->actingAs(User::factory()->padre()->create())->post(enlaceConGoogle($this->invitacion))
        ->assertRedirect(route('familias.inicio'))
        ->assertSessionHas('aviso.tipo', 'informativo');
});

it('regresa a la invitación si la persona cancela, y el token no va a Google', function () {
    app()->forgetInstance(Factory::class);
    Socialite::clearResolvedInstances();
    $respuesta = $this->post(enlaceConGoogle($this->invitacion))->assertHeader('Referrer-Policy', 'no-referrer');
    expect($respuesta->headers->get('Location'))->toStartWith('https://accounts.google.com')->not->toContain(InvitacionStaffFactory::TOKEN);

    $this->get(route('google.regreso', ['error' => 'access_denied']))
        ->assertRedirect(enlaceConGoogle($this->invitacion, 'staff.activar'));
});

it('menciona Google en el correo 3 y en el enlace no válido', function () {
    $this->get(route('staff.activar', ['token' => 'x']))->assertSee('o con "Continuar con Google"');

    expect((new InvitacionDeStaff('Laura', 'Daniel', 'https://localhost/x', '25 dic 2026, 18:40'))->render())
        ->toContain('Puedes activar tu cuenta con Google o creando una contraseña.');
});
