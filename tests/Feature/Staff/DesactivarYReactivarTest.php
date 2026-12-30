<?php

use App\Acciones\DesactivarCuentaDeStaff;
use App\Enums\EstadoCuentaStaff;
use App\Enums\MetodoActivacion;
use App\Enums\RolEfectivo;
use App\Models\RegistroAuditoria;
use App\Models\Suplencia;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;

// Historia 4: desactivar y reactivar una cuenta de staff (FR-009, FR-010, FR-023 y FR-031a;
// research §3; contracts/rutas.md).

beforeEach(function () {
    Mail::fake();
    Notification::fake();
    $this->freezeSecond();
    $this->administradora = User::factory()->administradora()->create();
    $this->cuenta = User::factory()->staff()->create([
        'nombre' => 'Jorge', 'apellido_paterno' => 'Ibarra', 'apellido_materno' => 'Luna',
        'activada_en' => Carbon::parse('2026-08-13 20:02:00'),
        'metodo_activacion' => MetodoActivacion::Contrasena,
    ]);
});

it('ofrece "Desactivar" solo en las activas y "Reactivar" solo en las desactivadas', function () {
    $desactivada = User::factory()->desactivado()->create();
    $invitado = User::factory()->invitado()->create();

    $this->actingAs($this->administradora)->get(route('administracion.staff'))
        ->assertSee('action="'.route('administracion.staff.desactivar', $this->cuenta).'"', false)
        ->assertDontSee(route('administracion.staff.reactivar', $this->cuenta))
        ->assertSee('action="'.route('administracion.staff.reactivar', $desactivada).'"', false)
        ->assertDontSee(route('administracion.staff.desactivar', $desactivada))
        ->assertDontSee(route('administracion.staff.desactivar', $invitado))
        ->assertDontSee(route('administracion.staff.reactivar', $invitado));
});

it('la confirmación avisa de la suplencia cuando la persona tiene una', function () {
    $sinSuplencia = User::factory()->staff()->create();
    Suplencia::factory()->programada()->create(['user_id' => $this->cuenta->id, 'otorgada_por' => $this->administradora->id]);

    $this->actingAs($this->administradora)->get(route('administracion.staff'))
        ->assertSee('Jorge Ibarra Luna perderá también sus permisos de administradora.')
        ->assertDontSee($sinSuplencia->nombreCompleto().' perderá también sus permisos de administradora.');
});

it('desactiva la cuenta, cierra sus sesiones, borra sus enlaces y revoca sus suplencias', function () {
    DB::table('sessions')->insert([
        ['id' => 'celular', 'user_id' => $this->cuenta->id, 'payload' => '', 'last_activity' => time()],
        ['id' => 'computadora', 'user_id' => $this->cuenta->id, 'payload' => '', 'last_activity' => time()],
    ]);
    DB::table('password_reset_tokens')->insert(['email' => $this->cuenta->email, 'token' => 'hash', 'created_at' => now()]);
    $vigente = Suplencia::factory()->vigente()->create(['user_id' => $this->cuenta->id, 'otorgada_por' => $this->administradora->id]);
    $programada = Suplencia::factory()->create(['user_id' => $this->cuenta->id, 'otorgada_por' => $this->administradora->id, 'inicio' => now()->addDays(5), 'fin' => now()->addDays(6)]);
    $vencida = Suplencia::factory()->vencida()->create(['user_id' => $this->cuenta->id, 'otorgada_por' => $this->administradora->id]);

    $this->actingAs($this->administradora)
        ->from(route('administracion.staff'))
        ->put(route('administracion.staff.desactivar', $this->cuenta))
        ->assertRedirect(route('administracion.staff'))
        ->assertSessionHas('aviso.tipo', 'exito');

    $this->cuenta->refresh();
    expect($this->cuenta->estado_staff)->toBe(EstadoCuentaStaff::Desactivada)
        ->and($this->cuenta->desactivada_en->equalTo(now()))->toBeTrue()
        ->and(DB::table('sessions')->where('user_id', $this->cuenta->id)->exists())->toBeFalse()
        ->and(DB::table('password_reset_tokens')->where('email', $this->cuenta->email)->exists())->toBeFalse()
        ->and($vigente->fresh()->revocada_en->equalTo(now()))->toBeTrue()
        ->and($vigente->fresh()->revocada_por)->toBe($this->administradora->id)
        ->and($programada->fresh()->revocada_en)->not->toBeNull()
        ->and($vencida->fresh()->revocada_en)->toBeNull();

    $revocadas = RegistroAuditoria::where('accion', 'suplencia.revocada')->orderBy('entidad_id')->get();
    expect($revocadas->pluck('entidad_id')->all())->toBe([$vigente->id, $programada->id])
        ->and($revocadas->pluck('campos')->unique()->values()->all())->toBe([['motivo' => 'cuenta_desactivada']]);

    $desactivada = RegistroAuditoria::where('accion', 'cuenta.desactivada')->sole();
    expect($desactivada->entidad_id)->toBe($this->cuenta->id)
        ->and($desactivada->campos)->toBe(['sesiones_cerradas' => 2]);

    Mail::assertNothingSent();
    Notification::assertNothingSent();
});

it('una sesión abierta de la cuenta desactivada pide iniciar sesión en la petición siguiente', function () {
    config(['session.driver' => 'database']);
    app('session')->forgetDrivers();

    $this->post(route('login.store'), ['email' => $this->cuenta->email, 'password' => 'password'])
        ->assertRedirect(route('staff.inicio'));
    $sesion = session()->getId();
    expect(DB::table('sessions')->where('id', $sesion)->value('user_id'))->toBe($this->cuenta->id);

    // Como un navegador aparte: sin la sesión ni el usuario que la prueba guarda en memoria, solo
    // con la cookie. La guardia de sesión usa session.store, así que también se olvida.
    $navegadorDeLaCuenta = function () use ($sesion) {
        app('auth')->forgetGuards();
        app('session')->forgetDrivers();
        app()->forgetInstance('session.store');

        return $this->withCookie(config('session.cookie'), $sesion)->get(route('staff.inicio'));
    };

    $navegadorDeLaCuenta()->assertOk();

    app(DesactivarCuentaDeStaff::class)->ejecutar($this->administradora, $this->cuenta);

    $navegadorDeLaCuenta()->assertRedirect(route('login'));
});

it('no deja iniciar sesión a una cuenta desactivada y lo registra con el motivo', function () {
    $this->cuenta->update(['estado_staff' => EstadoCuentaStaff::Desactivada, 'desactivada_en' => now()]);

    $this->post(route('login.store'), ['email' => $this->cuenta->email, 'password' => 'password'])
        ->assertSessionHasErrors(['email' => 'Tu cuenta está desactivada. Comunícate con la administradora del programa.']);

    $this->assertGuest();
    $registro = RegistroAuditoria::sole();
    expect($registro->accion)->toBe('sesion.fallida')
        ->and($registro->user_id)->toBe($this->cuenta->id)
        ->and($registro->campos)->toBe(['motivo' => 'cuenta_desactivada']);
});

it('con la contraseña incorrecta da el mensaje genérico a una cuenta desactivada', function () {
    $this->cuenta->update(['estado_staff' => EstadoCuentaStaff::Desactivada, 'desactivada_en' => now()]);

    $this->post(route('login.store'), ['email' => $this->cuenta->email, 'password' => 'incorrecta'])
        ->assertSessionHasErrors(['email' => 'El correo o la contraseña no son correctos.']);

    expect(RegistroAuditoria::sole()->campos)->toBeNull();
});

it('no envía el correo 2 a una cuenta desactivada', function () {
    $this->cuenta->update(['estado_staff' => EstadoCuentaStaff::Desactivada, 'desactivada_en' => now()]);

    $this->post(route('password.email'), ['email' => $this->cuenta->email])
        ->assertSessionHas('enlace_enviado', true);

    Notification::assertNotSentTo($this->cuenta, ResetPassword::class);
});

it('reactiva la cuenta: vuelve a entrar con su contraseña y las suplencias no vuelven', function () {
    $suplencia = Suplencia::factory()->vigente()->create(['user_id' => $this->cuenta->id, 'otorgada_por' => $this->administradora->id]);
    app(DesactivarCuentaDeStaff::class)->ejecutar($this->administradora, $this->cuenta);
    RegistroAuditoria::query()->delete();

    $this->actingAs($this->administradora)
        ->from(route('administracion.staff'))
        ->put(route('administracion.staff.reactivar', $this->cuenta))
        ->assertRedirect(route('administracion.staff'))
        ->assertSessionHas('aviso.tipo', 'exito');

    $this->cuenta->refresh();
    expect($this->cuenta->estado_staff)->toBe(EstadoCuentaStaff::Activa)
        ->and($this->cuenta->desactivada_en)->toBeNull()
        ->and($this->cuenta->activada_en->format('Y-m-d H:i'))->toBe('2026-08-13 20:02')
        ->and($this->cuenta->metodo_activacion)->toBe(MetodoActivacion::Contrasena)
        ->and($suplencia->fresh()->revocada_en)->not->toBeNull()
        ->and($this->cuenta->rolEfectivo())->toBe(RolEfectivo::Staff);

    $registro = RegistroAuditoria::sole();
    expect($registro->accion)->toBe('cuenta.reactivada')
        ->and($registro->campos)->toBeNull();

    auth()->guard('web')->logout();
    $this->post(route('login.store'), ['email' => $this->cuenta->email, 'password' => 'password'])
        ->assertRedirect(route('staff.inicio'));
    Mail::assertNothingSent();
    Notification::assertNothingSent();
});

it('rechaza desactivar una cuenta que no está activa y reactivar una que no está desactivada', function () {
    $desactivada = User::factory()->desactivado()->create();
    $invitado = User::factory()->invitado()->create();

    $this->actingAs($this->administradora)->put(route('administracion.staff.desactivar', $desactivada))->assertForbidden();
    $this->actingAs($this->administradora)->put(route('administracion.staff.desactivar', $invitado))->assertForbidden();
    $this->actingAs($this->administradora)->put(route('administracion.staff.reactivar', $this->cuenta))->assertForbidden();
    $this->actingAs($this->administradora)->put(route('administracion.staff.reactivar', $invitado))->assertForbidden();

    expect(RegistroAuditoria::exists())->toBeFalse();
});

it('responde 404 con una cuenta que no es staff', function (string $rol) {
    $cuenta = User::factory()->{$rol}()->create();

    $this->actingAs($this->administradora)->put(route('administracion.staff.desactivar', $cuenta))->assertNotFound();
    $this->actingAs($this->administradora)->put(route('administracion.staff.reactivar', $cuenta))->assertNotFound();
})->with(['administradora', 'padre']);

it('niega desactivar y reactivar a la suplente, al staff y a los padres', function (string $quien) {
    $desactivada = User::factory()->desactivado()->create();
    $usuario = match ($quien) {
        'suplente' => Suplencia::factory()->vigente()->create()->user,
        'staff' => User::factory()->staff()->create(),
        'padre' => User::factory()->padre()->create(),
    };

    $this->actingAs($usuario)->put(route('administracion.staff.desactivar', $this->cuenta))->assertForbidden();
    $this->actingAs($usuario)->put(route('administracion.staff.reactivar', $desactivada))->assertForbidden();

    expect($this->cuenta->fresh()->estado_staff)->toBe(EstadoCuentaStaff::Activa)
        ->and($desactivada->fresh()->estado_staff)->toBe(EstadoCuentaStaff::Desactivada);
})->with(['suplente', 'staff', 'padre']);

it('manda a iniciar sesión sin sesión', function () {
    $this->put(route('administracion.staff.desactivar', $this->cuenta))->assertRedirect(route('login'));
    $this->put(route('administracion.staff.reactivar', $this->cuenta))->assertRedirect(route('login'));
});
