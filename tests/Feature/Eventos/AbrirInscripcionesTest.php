<?php

use App\Acciones\AbrirInscripciones;
use App\Enums\EstadoEvento;
use App\Mail\AsignacionAUnEvento;
use App\Mail\NuevoEvento;
use App\Models\Evento;
use App\Models\RegistroAuditoria;
use App\Models\Suplencia;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

// Historia 2: abrir inscripciones y correos 4 y 9 (007, FR-008, FR-009, FR-011, FR-021 y FR-029 a FR-031).

beforeEach(function () {
    Mail::fake();
    $this->travelTo(Carbon::parse('2026-11-02 10:00'));
    $this->administradora = User::factory()->administradora()->create();
});

it('abre un borrador completo, guarda el momento y lo registra', function () {
    $evento = Evento::factory()->create();

    $this->actingAs($this->administradora)->from(route('administracion.eventos'))
        ->post(route('administracion.eventos.abrir', $evento))
        ->assertRedirect(route('administracion.eventos'))
        ->assertSessionHas('aviso.tipo', 'exito');

    expect($evento->refresh()->estado)->toBe(EstadoEvento::InscripcionesAbiertas)
        ->and($evento->inscripciones_abiertas_en->format('Y-m-d H:i'))->toBe('2026-11-02 10:00')
        ->and(RegistroAuditoria::sole()->accion)->toBe('evento.inscripciones_abiertas');
});

it('envía el correo 4 solo a los padres verificados con los avisos activados', function () {
    $padres = User::factory()->padre()->count(2)->create();
    User::factory()->padre()->unverified()->create();
    User::factory()->padre()->sinAvisos()->create();
    User::factory()->staff()->create();
    $evento = Evento::factory()->create(['nombre' => 'Feria']);

    $this->actingAs($this->administradora)->post(route('administracion.eventos.abrir', $evento));

    Mail::assertSentCount(2);
    foreach ($padres as $padre) {
        Mail::assertSent(NuevoEvento::class, fn (NuevoEvento $correo) => $correo->hasTo($padre->email)
            && count($correo->to) === 1 && $correo->cc === [] && $correo->bcc === []
            && $correo->hasSubject('Nuevo evento: Feria'));
    }
});

it('envía el correo 9 a todo el staff asignado con la cuenta activa', function () {
    $activa = User::factory()->staff()->create();
    $evento = Evento::factory()->create(['nombre' => 'Evento del 27 de noviembre']);
    $evento->staff()->attach([$activa->id, User::factory()->invitado()->create()->id]);
    User::factory()->staff()->create();

    $this->actingAs($this->administradora)->post(route('administracion.eventos.abrir', $evento));

    Mail::assertSentCount(1);
    Mail::assertSent(AsignacionAUnEvento::class, fn (AsignacionAUnEvento $correo) => $correo->hasTo($activa->email)
        && $correo->hasSubject('Te asignaron al Evento del 27 de noviembre'));
});

it('no abre un borrador al que le faltan datos: lleva a editar con los errores en su campo', function () {
    User::factory()->padre()->create();
    $evento = Evento::factory()->incompleto()->create();

    $this->actingAs($this->administradora)->post(route('administracion.eventos.abrir', $evento))
        ->assertRedirect(route('administracion.eventos.editar', $evento))
        ->assertSessionHasErrors(['hora_inicio', 'hora_fin', 'lugar'])
        ->assertSessionHas('aviso.tipo', 'advertencia');

    $this->followingRedirects()->post(route('administracion.eventos.abrir', $evento))
        ->assertSee('Escribe el lugar para abrir inscripciones.')
        ->assertSee('Faltan datos para abrir inscripciones');
    expect($evento->refresh()->estado)->toBe(EstadoEvento::Borrador)->and(RegistroAuditoria::count())->toBe(0);
    Mail::assertNothingSent();
});

it('no abre un borrador con la fecha pasada', function () {
    $evento = Evento::factory()->create(['fecha' => '2026-11-01']);

    $this->actingAs($this->administradora)->post(route('administracion.eventos.abrir', $evento))->assertSessionHasErrors('fecha');

    expect($evento->refresh()->estado)->toBe(EstadoEvento::Borrador);
});

it('crea y abre en una sola operación', function () {
    User::factory()->padre()->create();
    $persona = User::factory()->staff()->create();

    $this->actingAs($this->administradora)->post(route('administracion.eventos.guardar'), [
        'fecha' => '2026-11-27', 'hora_inicio' => '09:00', 'hora_fin' => '13:00', 'lugar' => 'E40', 'cupo' => '25', 'staff' => [$persona->id], 'abrir' => '1',
    ])->assertSessionHasNoErrors();

    expect(Evento::sole()->estado)->toBe(EstadoEvento::InscripcionesAbiertas)
        ->and(RegistroAuditoria::orderBy('id')->pluck('accion')->all())->toBe(['evento.creado', 'evento.staff_asignado', 'evento.inscripciones_abiertas']);
    Mail::assertSent(NuevoEvento::class, 1);
    Mail::assertSent(AsignacionAUnEvento::class, 1);
});

it('no guarda nada si se pide abrir y falta el horario o el lugar', function () {
    $this->actingAs($this->administradora)->post(route('administracion.eventos.guardar'), ['fecha' => '2026-11-27', 'cupo' => '25', 'abrir' => '1'])
        ->assertSessionHasErrors(['hora_inicio', 'hora_fin', 'lugar']);

    expect(Evento::count())->toBe(0);
});

it('edita y abre un borrador en una sola operación, con los datos nuevos en el correo', function () {
    User::factory()->padre()->create();
    $evento = Evento::factory()->create();

    $this->actingAs($this->administradora)
        ->put(route('administracion.eventos.actualizar', $evento), [...$evento->datosParaAuditar(), 'lugar' => 'Auditorio', 'abrir' => '1'])
        ->assertSessionHasNoErrors();

    expect($evento->refresh()->estado)->toBe(EstadoEvento::InscripcionesAbiertas);
    Mail::assertSent(NuevoEvento::class, fn (NuevoEvento $correo) => $correo->lugar === 'Auditorio');
});

it('no abre un borrador con la fecha pasada desde "Editar", aunque la fecha no cambie', function () {
    $evento = Evento::factory()->create(['fecha' => '2026-10-20']);

    $this->actingAs($this->administradora)
        ->put(route('administracion.eventos.actualizar', $evento), [...$evento->datosParaAuditar(), 'abrir' => '1'])
        ->assertSessionHasErrors('fecha');
});

it('rechaza abrir un evento que no está en borrador', function (string $estado) {
    User::factory()->padre()->create();
    $evento = Evento::factory()->{$estado}()->create();

    $this->actingAs($this->administradora)->post(route('administracion.eventos.abrir', $evento))->assertForbidden();

    Mail::assertNothingSent();
})->with(['inscripcionesAbiertas', 'enCurso', 'finalizado', 'cancelado']);

it('abre y avisa una sola vez aunque lleguen dos peticiones con el mismo borrador', function () {
    User::factory()->padre()->create();
    $evento = Evento::factory()->create();
    $copia = Evento::find($evento->id);

    app(AbrirInscripciones::class)->ejecutar($this->administradora, $evento);

    expect(fn () => app(AbrirInscripciones::class)->ejecutar($this->administradora, $copia))->toThrow(AuthorizationException::class);
    Mail::assertSentCount(1);
});

it('escribe el correo 4 con los datos del evento, el consentimiento y el enlace para dejar los avisos', function () {
    $html = (new NuevoEvento(Evento::factory()->create(['fecha' => '2026-11-27', 'tematica' => "Volcanes\n<b>y lava</b>"]), 25))->render();

    expect($html)->toContain('Viernes 27 de noviembre de 2026')->toContain('09:00 – 13:00')->toContain('E40 Sala A')
        ->toContain('Volcanes<br />')->toContain('&lt;b&gt;y lava')
        ->toContain('Agua y una gorra.')
        ->toMatch('#Lugares disponibles:</strong> 25#')
        ->toContain('consentimiento')
        ->toContain('Confirmar asistencia')->toContain(route('familias.eventos'))
        ->toContain('Dejar de recibir avisos de nuevos eventos')->toContain(route('familias.mi-cuenta'));
});

it('omite la temática y qué llevar en el correo 4 si están vacíos', function () {
    $html = (new NuevoEvento(Evento::factory()->create(['tematica' => null, 'que_llevar' => null]), 25))->render();

    expect($html)->not->toContain('Temática y actividades')->not->toContain('Qué llevar');
});

it('escribe el correo 9 con los datos del evento y "Ver mis eventos"', function () {
    $html = (new AsignacionAUnEvento(Evento::factory()->create(['fecha' => '2026-11-27'])))->render();

    expect($html)->toContain('Viernes 27 de noviembre de 2026')->toContain('09:00 – 13:00')->toContain('E40 Sala A')
        ->toContain('solo cuando la administradora comience el evento')
        ->toContain('Ver mis eventos')->toContain(route('staff.inicio'));
});

it('deja abrir a la suplente y lo niega al staff y a los padres', function () {
    $evento = Evento::factory()->create();

    foreach (['staff', 'padre'] as $rol) {
        $this->actingAs(User::factory()->{$rol}()->create())->post(route('administracion.eventos.abrir', $evento))->assertForbidden();
    }
    expect($evento->refresh()->estado)->toBe(EstadoEvento::Borrador);

    $this->actingAs(Suplencia::factory()->vigente()->create()->user)->post(route('administracion.eventos.abrir', $evento));
    expect($evento->refresh()->estado)->toBe(EstadoEvento::InscripcionesAbiertas);
});
