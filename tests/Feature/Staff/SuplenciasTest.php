<?php

use App\Enums\RolEfectivo;
use App\Mail\NombramientoDeSuplente;
use App\Models\RegistroAuditoria;
use App\Models\Suplencia;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Symfony\Component\Mailer\Exception\TransportException;

// Historia 5: nombrar y quitar suplentes (FR-016 a FR-026; research §7 y §9; contracts/rutas.md).

beforeEach(function () {
    Mail::fake();
    $this->travelTo(Carbon::parse('2026-08-10 09:30:20'));
    $this->administradora = User::factory()->administradora()->create(['nombre' => 'Laura', 'apellido_paterno' => 'Méndez', 'apellido_materno' => null]);
    $this->cuenta = User::factory()->staff()->create(['nombre' => 'Paola', 'apellido_paterno' => 'Lugo', 'apellido_materno' => 'Ramos']);
});

function suplenciaDe(User $cuenta, User $administradora, string $estado = 'vigente'): Suplencia
{
    return Suplencia::factory()->{$estado}()->create(['user_id' => $cuenta->id, 'otorgada_por' => $administradora->id]);
}

function periodo(string $inicio = '2026-08-12T18:40', string $fin = '2026-08-20T09:00'): array
{
    return ['inicio' => $inicio, 'fin' => $fin];
}

it('muestra las suplencias programadas y vigentes, sin vencidas ni revocadas', function () {
    $otra = User::factory()->staff()->create(['nombre' => 'Jorge', 'apellido_paterno' => 'Ibarra', 'apellido_materno' => 'Luna']);
    $vencida = User::factory()->staff()->create(['nombre' => 'Vencida', 'apellido_paterno' => 'Persona']);
    $revocada = User::factory()->staff()->create(['nombre' => 'Revocada', 'apellido_paterno' => 'Persona']);
    Suplencia::factory()->create(['user_id' => $this->cuenta->id, 'otorgada_por' => $this->administradora->id, 'inicio' => '2026-08-12 18:40:00', 'fin' => '2026-08-20 09:00:00']);
    suplenciaDe($otra, $this->administradora, 'vigente');
    suplenciaDe($vencida, $this->administradora, 'vencida');
    Suplencia::factory()->revocada()->create(['user_id' => $revocada->id, 'otorgada_por' => $this->administradora->id, 'revocada_por' => $this->administradora->id]);

    $html = $this->actingAs($this->administradora)->get(route('administracion.staff'))->getContent();
    $apartado = Str::between($html, 'id="titulo-suplencias"', '</section>');

    expect($apartado)->toContain('Del 12 ago 2026, 18:40 al 20 ago 2026, 09:00')
        ->toContain('Programada')
        ->toContain('Vigente')
        ->not->toContain('Vencida Persona')
        ->not->toContain('Revocada Persona');
    expect(strpos($apartado, 'Jorge Ibarra Luna'))->toBeLessThan(strpos($apartado, 'Paola Lugo Ramos'));
});

it('indica cuando no hay suplencias', function () {
    $this->actingAs($this->administradora)->get(route('administracion.staff'))
        ->assertSee('Nadie tiene permisos de administradora en este momento.');
});

it('ofrece "Dar permisos de administradora" solo en las filas activas', function () {
    $invitado = User::factory()->invitado()->create();
    $desactivado = User::factory()->desactivado()->create();

    $this->actingAs($this->administradora)->get(route('administracion.staff'))
        ->assertSee(route('administracion.staff.suplencias.crear', $this->cuenta))
        ->assertDontSee(route('administracion.staff.suplencias.crear', $invitado))
        ->assertDontSee(route('administracion.staff.suplencias.crear', $desactivado));
});

it('muestra el formulario con el nombre de la persona', function () {
    $this->actingAs($this->administradora)->get(route('administracion.staff.suplencias.crear', $this->cuenta))
        ->assertOk()
        ->assertSee('Dar permisos de administradora')
        ->assertSee('Paola Lugo Ramos')
        ->assertSee('type="datetime-local"', false)
        ->assertSee('Inicio')
        ->assertSee('Fin');
});

it('nombra a la suplente, envía el correo 10 y lo registra', function () {
    $this->actingAs($this->administradora)
        ->post(route('administracion.staff.suplencias.guardar', $this->cuenta), periodo())
        ->assertRedirect(route('administracion.staff'))
        ->assertSessionHas('aviso.tipo', 'exito');

    $suplencia = Suplencia::sole();
    expect($suplencia->user_id)->toBe($this->cuenta->id)
        ->and($suplencia->otorgada_por)->toBe($this->administradora->id)
        ->and($suplencia->inicio->format('Y-m-d H:i:s'))->toBe('2026-08-12 18:40:00')
        ->and($suplencia->fin->format('Y-m-d H:i:s'))->toBe('2026-08-20 09:00:00')
        ->and($suplencia->revocada_en)->toBeNull();

    Mail::assertSent(NombramientoDeSuplente::class, fn (NombramientoDeSuplente $correo) => $correo->hasTo($this->cuenta->email)
        && $correo->nombreDeQuienNombra === 'Laura Méndez'
        && $correo->nombre === 'Paola'
        && $correo->inicio === '12 ago 2026, 18:40'
        && $correo->fin === '20 ago 2026, 09:00'
        && $correo->enlace === route('login'));

    $registro = RegistroAuditoria::sole();
    expect($registro->accion)->toBe('suplencia.otorgada')
        ->and($registro->user_id)->toBe($this->administradora->id)
        ->and($registro->entidad_id)->toBe($suplencia->id)
        ->and($registro->campos)->toEqual(['user_id' => $this->cuenta->id, 'inicio' => '2026-08-12 18:40:00', 'fin' => '2026-08-20 09:00:00']);
});

it('el correo 10 dice qué puede y qué no puede hacer la suplente', function () {
    $html = (new NombramientoDeSuplente('Laura Méndez', 'Paola', '12 ago 2026, 18:40', '20 ago 2026, 09:00', route('login')))->render();

    expect($html)->toContain('Laura Méndez te dio permisos de administradora del 12 ago 2026, 18:40 al 20 ago 2026, 09:00')
        ->toContain('Los permisos vencen solos al terminar el periodo')
        ->toContain('nombrar suplentes')
        ->toContain('Iniciar sesión');
});

it('acepta un inicio en el minuto actual', function () {
    $this->actingAs($this->administradora)
        ->post(route('administracion.staff.suplencias.guardar', $this->cuenta), periodo('2026-08-10T09:30', '2026-08-10T18:00'))
        ->assertSessionHasNoErrors();

    expect($this->cuenta->fresh()->rolEfectivo())->toBe(RolEfectivo::Suplente);
});

it('rechaza un periodo no válido con el mensaje en español', function (array $datos, string $campo, string $mensaje) {
    $this->actingAs($this->administradora)
        ->from(route('administracion.staff.suplencias.crear', $this->cuenta))
        ->post(route('administracion.staff.suplencias.guardar', $this->cuenta), $datos)
        ->assertRedirect(route('administracion.staff.suplencias.crear', $this->cuenta))
        ->assertSessionHasErrors([$campo => $mensaje]);

    expect(Suplencia::exists())->toBeFalse();
    Mail::assertNothingSent();
})->with([
    'inicio pasado' => [periodo('2026-08-10T09:29', '2026-08-11T09:00'), 'inicio', 'El inicio no puede estar en el pasado.'],
    'fin igual al inicio' => [periodo('2026-08-12T18:40', '2026-08-12T18:40'), 'fin', 'El fin debe ser posterior al inicio.'],
    'fin antes del inicio' => [periodo('2026-08-12T18:40', '2026-08-11T18:40'), 'fin', 'El fin debe ser posterior al inicio.'],
    'sin inicio' => [periodo('', '2026-08-11T18:40'), 'inicio', 'El campo inicio es obligatorio.'],
    'inicio que no es fecha' => [periodo('mañana', '2026-08-11T18:40'), 'inicio', 'El campo inicio debe ser una fecha y hora válidas.'],
]);

it('rechaza un periodo que se cruza con otra suplencia de la misma persona', function (string $inicio, string $fin) {
    Suplencia::factory()->create(['user_id' => $this->cuenta->id, 'otorgada_por' => $this->administradora->id, 'inicio' => '2026-08-12 18:40:00', 'fin' => '2026-08-20 09:00:00']);

    $this->actingAs($this->administradora)
        ->post(route('administracion.staff.suplencias.guardar', $this->cuenta), periodo($inicio, $fin))
        ->assertSessionHasErrors(['inicio' => 'Esta persona ya tiene permisos de administradora en parte de ese periodo.']);

    expect(Suplencia::count())->toBe(1);
    Mail::assertNothingSent();
})->with([
    'dentro' => ['2026-08-14T00:00', '2026-08-15T00:00'],
    'empieza antes' => ['2026-08-11T00:00', '2026-08-13T00:00'],
    'termina después' => ['2026-08-19T00:00', '2026-08-25T00:00'],
    'lo cubre' => ['2026-08-11T00:00', '2026-08-25T00:00'],
]);

it('acepta un periodo contiguo o que se cruza con una suplencia revocada', function () {
    Suplencia::factory()->create(['user_id' => $this->cuenta->id, 'otorgada_por' => $this->administradora->id, 'inicio' => '2026-08-12 18:40:00', 'fin' => '2026-08-20 09:00:00']);
    Suplencia::factory()->revocada()->create(['user_id' => $this->cuenta->id, 'otorgada_por' => $this->administradora->id, 'revocada_por' => $this->administradora->id, 'inicio' => '2026-08-21 00:00:00', 'fin' => '2026-08-30 00:00:00']);

    $this->actingAs($this->administradora)
        ->post(route('administracion.staff.suplencias.guardar', $this->cuenta), periodo('2026-08-20T09:00', '2026-08-25T00:00'))
        ->assertSessionHasNoErrors();

    expect(Suplencia::count())->toBe(3);
});

it('permite varias suplentes a la vez', function () {
    $otra = User::factory()->staff()->create();
    suplenciaDe($otra, $this->administradora, 'vigente');

    $this->actingAs($this->administradora)
        ->post(route('administracion.staff.suplencias.guardar', $this->cuenta), periodo('2026-08-10T09:30', '2026-08-11T09:00'))
        ->assertSessionHasNoErrors();

    expect($otra->fresh()->rolEfectivo())->toBe(RolEfectivo::Suplente)
        ->and($this->cuenta->fresh()->rolEfectivo())->toBe(RolEfectivo::Suplente);
});

it('no da permisos a una cuenta que no está activa', function (string $estado) {
    $cuenta = User::factory()->{$estado}()->create();

    $this->actingAs($this->administradora)->get(route('administracion.staff.suplencias.crear', $cuenta))->assertForbidden();
    $this->actingAs($this->administradora)
        ->post(route('administracion.staff.suplencias.guardar', $cuenta), periodo())
        ->assertForbidden();

    expect(Suplencia::exists())->toBeFalse();
})->with(['invitado', 'desactivado']);

it('no guarda la suplencia si falla el envío del correo', function () {
    Mail::shouldReceive('to')->andThrow(new TransportException('falla simulada'));

    $this->actingAs($this->administradora)
        ->from(route('administracion.staff.suplencias.crear', $this->cuenta))
        ->post(route('administracion.staff.suplencias.guardar', $this->cuenta), periodo())
        ->assertRedirect(route('administracion.staff.suplencias.crear', $this->cuenta))
        ->assertSessionHas('aviso.tipo', 'error')
        ->assertSessionHasInput('inicio', '2026-08-12T18:40');

    expect(Suplencia::exists())->toBeFalse()
        ->and(RegistroAuditoria::exists())->toBeFalse();
});

it('quita una suplencia sin enviar correo y lo registra', function (string $estado) {
    $suplencia = suplenciaDe($this->cuenta, $this->administradora, $estado);

    $this->actingAs($this->administradora)
        ->from(route('administracion.staff'))
        ->delete(route('administracion.suplencias.quitar', $suplencia))
        ->assertRedirect(route('administracion.staff'))
        ->assertSessionHas('aviso.tipo', 'exito');

    $suplencia->refresh();
    expect($suplencia->revocada_en->equalTo(now()))->toBeTrue()
        ->and($suplencia->revocada_por)->toBe($this->administradora->id)
        ->and($this->cuenta->fresh()->rolEfectivo())->toBe(RolEfectivo::Staff);

    $registro = RegistroAuditoria::sole();
    expect($registro->accion)->toBe('suplencia.revocada')
        ->and($registro->entidad_id)->toBe($suplencia->id)
        ->and($registro->campos)->toBe(['motivo' => 'quitada']);
    Mail::assertNothingSent();
})->with(['vigente', 'programada']);

it('la suplente pierde los permisos en la petición siguiente', function () {
    $suplencia = suplenciaDe($this->cuenta, $this->administradora);
    $this->actingAs($this->cuenta)->get(route('administracion.staff'))->assertOk();

    $this->actingAs($this->administradora)->delete(route('administracion.suplencias.quitar', $suplencia));

    $this->actingAs($this->cuenta->fresh())->get(route('administracion.staff'))->assertForbidden();
});

it('rechaza quitar una suplencia vencida o revocada', function (string $estado) {
    $suplencia = Suplencia::factory()->{$estado}()->create(['user_id' => $this->cuenta->id, 'otorgada_por' => $this->administradora->id, 'revocada_por' => $estado === 'revocada' ? $this->administradora->id : null]);

    $this->actingAs($this->administradora)->delete(route('administracion.suplencias.quitar', $suplencia))
        ->assertForbidden();

    expect(RegistroAuditoria::exists())->toBeFalse();
})->with(['vencida', 'revocada']);

it('muestra "Quitar" a la administradora y no a la suplente', function () {
    $suplencia = suplenciaDe($this->cuenta, $this->administradora);
    $accion = 'action="'.route('administracion.suplencias.quitar', $suplencia).'"';

    $this->actingAs($this->administradora)->get(route('administracion.staff'))->assertSee($accion, false);
    $this->actingAs($this->cuenta)->get(route('administracion.staff'))
        ->assertOk()
        ->assertSee('Paola Lugo Ramos')
        ->assertDontSee($accion, false)
        ->assertDontSee('Quitar');
});

it('niega las tres rutas a la suplente, al staff y a los padres', function (string $quien) {
    $suplencia = suplenciaDe($this->cuenta, $this->administradora);
    $usuario = match ($quien) {
        'suplente' => suplenciaDe(User::factory()->staff()->create(), $this->administradora)->user,
        'staff' => User::factory()->staff()->create(),
        'padre' => User::factory()->padre()->create(),
    };

    $this->actingAs($usuario)->get(route('administracion.staff.suplencias.crear', $this->cuenta))->assertForbidden();
    $this->actingAs($usuario)->post(route('administracion.staff.suplencias.guardar', $this->cuenta), periodo())->assertForbidden();
    $this->actingAs($usuario)->delete(route('administracion.suplencias.quitar', $suplencia))->assertForbidden();

    expect($suplencia->fresh()->revocada_en)->toBeNull()
        ->and(Suplencia::count())->toBe($quien === 'suplente' ? 2 : 1);
})->with(['suplente', 'staff', 'padre']);

it('manda a iniciar sesión sin sesión', function () {
    $suplencia = suplenciaDe($this->cuenta, $this->administradora);

    $this->get(route('administracion.staff.suplencias.crear', $this->cuenta))->assertRedirect(route('login'));
    $this->post(route('administracion.staff.suplencias.guardar', $this->cuenta), periodo())->assertRedirect(route('login'));
    $this->delete(route('administracion.suplencias.quitar', $suplencia))->assertRedirect(route('login'));
});

it('responde 404 con una cuenta que no es staff', function (string $rol) {
    $cuenta = User::factory()->{$rol}()->create();

    $this->actingAs($this->administradora)->get(route('administracion.staff.suplencias.crear', $cuenta))->assertNotFound();
    $this->actingAs($this->administradora)->post(route('administracion.staff.suplencias.guardar', $cuenta), periodo())->assertNotFound();
})->with(['administradora', 'padre']);
