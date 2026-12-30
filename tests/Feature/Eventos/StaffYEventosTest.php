<?php

use App\Enums\EstadoCuentaStaff;
use App\Mail\InvitacionDeStaff;
use App\Models\Evento;
use App\Models\InvitacionStaff;
use App\Models\RegistroAuditoria;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Symfony\Component\Mailer\Exception\TransportException;

// Historia 3: las pantallas de staff de la 003 con los eventos (007, FR-023 a FR-026).

beforeEach(function () {
    Mail::fake();
    $this->travelTo(Carbon::parse('2026-10-20 10:00'));
    $this->administradora = User::factory()->administradora()->create();
});

/**
 * @return array<string, mixed>
 */
function datosDeInvitacionConEventos(array $eventos): array
{
    return ['nombre' => 'Daniel', 'apellido_paterno' => 'Castañeda', 'apellido_materno' => '', 'email' => 'daniel@example.com', 'eventos' => $eventos];
}

it('ofrece en "Invitar staff" los borradores y los eventos con inscripciones abiertas', function () {
    Evento::factory()->create(['nombre' => 'Taller borrador']);
    Evento::factory()->inscripcionesAbiertas()->create(['nombre' => 'Taller abierto']);
    foreach (['enCurso', 'finalizado', 'cancelado'] as $estado) {
        Evento::factory()->{$estado}()->create(['nombre' => 'Taller no asignable']);
    }

    $this->actingAs($this->administradora)->get(route('administracion.staff'))
        ->assertSee('Asignar a eventos (opcional)')
        ->assertSee('Taller borrador')->assertSee('Taller abierto')->assertDontSee('Taller no asignable');
});

it('no muestra "Asignar a eventos" si no hay ninguno', function () {
    $this->actingAs($this->administradora)->get(route('administracion.staff'))->assertDontSee('Asignar a eventos');
});

it('invita y asigna en una sola operación, y solo envía el correo 3', function () {
    $eventos = [Evento::factory()->create()->id, Evento::factory()->inscripcionesAbiertas()->create()->id];

    $this->actingAs($this->administradora)->post(route('administracion.staff.invitar'), datosDeInvitacionConEventos($eventos))->assertSessionHasNoErrors();

    $cuenta = User::where('email', 'daniel@example.com')->sole();
    expect($cuenta->eventosAsignados()->orderBy('eventos.id')->pluck('eventos.id')->all())->toBe($eventos)
        ->and(RegistroAuditoria::where('accion', 'evento.staff_asignado')->count())->toBe(2);
    Mail::assertSentCount(1);
    Mail::assertSent(InvitacionDeStaff::class);
});

it('no invita si un evento ya no admite staff, y conserva lo marcado', function (string $estado) {
    $abierto = Evento::factory()->inscripcionesAbiertas()->create();
    $evento = Evento::factory()->{$estado}()->create();

    $this->actingAs($this->administradora)->from(route('administracion.staff'))
        ->post(route('administracion.staff.invitar'), datosDeInvitacionConEventos([$abierto->id, $evento->id]))
        ->assertSessionHasErrors(['eventos.1'], null, 'invitar');

    expect(User::where('email', 'daniel@example.com')->exists())->toBeFalse();
    $html = $this->followingRedirects()->from(route('administracion.staff'))
        ->post(route('administracion.staff.invitar'), datosDeInvitacionConEventos([$abierto->id, $evento->id]))
        ->assertSee('ya no está disponible')
        ->getContent();
    expect($html)->toMatch('/name="eventos\[\]" value="'.$abierto->id.'"\s+checked/');
})->with(['enCurso', 'finalizado', 'cancelado']);

it('no deja la cuenta ni las asignaciones si falla el correo de invitación', function () {
    $evento = Evento::factory()->create();
    Mail::shouldReceive('to->send')->andThrow(new TransportException('falla'));

    $this->actingAs($this->administradora)->post(route('administracion.staff.invitar'), datosDeInvitacionConEventos([$evento->id]));

    expect($evento->staff()->count())->toBe(0)->and(User::where('email', 'daniel@example.com')->exists())->toBeFalse();
});

it('muestra "Te asignaron a" al activar la cuenta, sin borradores', function () {
    $persona = User::factory()->staff()->create();
    Evento::factory()->create(['nombre' => 'Taller borrador'])->staff()->attach($persona);
    Evento::factory()->cancelado()->create(['nombre' => 'Taller cancelado'])->staff()->attach($persona);
    Evento::factory()->inscripcionesAbiertas()->create(['nombre' => 'Taller abierto', 'fecha' => '2026-11-27'])->staff()->attach($persona);

    $this->actingAs($persona)->withSession(['cuenta_activada' => true])->get(route('staff.cuenta-activada'))
        ->assertSeeInOrder(['Te asignaron a', 'Taller abierto', 'Viernes 27 de noviembre de 2026 · 09:00 – 13:00'])
        ->assertDontSee('Taller borrador')
        ->assertDontSee('Taller cancelado');
});

it('no muestra "Te asignaron a" sin eventos', function () {
    $this->actingAs(User::factory()->staff()->create())->withSession(['cuenta_activada' => true])->get(route('staff.cuenta-activada'))
        ->assertOk()->assertDontSee('Te asignaron a');
});

it('muestra en la lista de staff las fechas de sus eventos sin terminar, o un guion', function () {
    $con = User::factory()->staff()->create();
    $sin = User::factory()->staff()->create();
    $con->eventosAsignados()->attach([
        Evento::factory()->create(['fecha' => '2026-11-27'])->id,
        Evento::factory()->enCurso()->create(['fecha' => '2026-10-20'])->id,
        Evento::factory()->finalizado()->create(['fecha' => '2026-09-25'])->id,
        Evento::factory()->cancelado()->create(['fecha' => '2026-12-18'])->id,
    ]);

    $html = $this->actingAs($this->administradora)->get(route('administracion.staff'))->getContent();
    $fila = fn (User $cuenta): string => Str::before(Str::after($html, 'data-cuenta="'.$cuenta->id.'"'), 'data-cuenta="');

    expect($fila($con))->toContain('20 oct · 27 nov')->not->toContain('25 sep')->not->toContain('18 dic')
        ->and($fila($sin))->toContain('—');
});

it('al desactivar la quita de los eventos que no comienzan, la conserva en los demás y lo registra', function () {
    $persona = User::factory()->staff()->create();
    $porEstado = [];
    foreach (['incompleto', 'inscripcionesAbiertas', 'enCurso', 'finalizado', 'cancelado'] as $estado) {
        $porEstado[$estado] = Evento::factory()->{$estado}()->create()->id;
    }
    $persona->eventosAsignados()->attach($porEstado);

    $this->actingAs($this->administradora)->get(route('administracion.staff'))->assertSee('Se quitará de los eventos que no han comenzado.');
    $this->put(route('administracion.staff.desactivar', $persona))->assertSessionHasNoErrors();

    $conservados = [$porEstado['enCurso'], $porEstado['finalizado'], $porEstado['cancelado']];
    $bajas = RegistroAuditoria::where('accion', 'evento.staff_quitado')->orderBy('id')->get();
    expect($persona->eventosAsignados()->orderBy('eventos.id')->pluck('eventos.id')->all())->toBe($conservados)
        ->and($bajas->pluck('entidad_id')->all())->toBe([$porEstado['incompleto'], $porEstado['inscripcionesAbiertas']])
        ->and($bajas->first()->campos)->toEqual(['user_id' => $persona->id, 'motivo' => 'cuenta_desactivada']);

    $this->put(route('administracion.staff.reactivar', $persona));
    expect($persona->refresh()->estado_staff)->toBe(EstadoCuentaStaff::Activa)
        ->and($persona->eventosAsignados()->count())->toBe(3);
    Mail::assertNothingSent();
});

it('borra las asignaciones al cancelar la invitación', function () {
    $persona = InvitacionStaff::factory()->create()->user;
    Evento::factory()->create()->staff()->attach($persona);

    $this->actingAs($this->administradora)->delete(route('administracion.staff.cancelar-invitacion', $persona))->assertSessionHasNoErrors();

    expect(DB::table('evento_staff')->count())->toBe(0)->and(Evento::count())->toBe(1);
});
