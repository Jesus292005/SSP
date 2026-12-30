<?php

use App\Acciones\CancelarEvento;
use App\Enums\EstadoEvento;
use App\Mail\EventoCancelado;
use App\Models\Evento;
use App\Models\RegistroAuditoria;
use App\Models\Suplencia;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\Fixtures\InscripcionesSimuladas;

// Historia 5: cancelar un evento y correo 6 (007, FR-010, FR-011, FR-031 y FR-032).

beforeEach(function () {
    Mail::fake();
    $this->travelTo(Carbon::parse('2026-11-02 10:00'));
    $this->administradora = User::factory()->administradora()->create();
    $this->evento = Evento::factory()->inscripcionesAbiertas()->create(['nombre' => 'Evento del 27 de noviembre', 'fecha' => '2026-11-27']);
});

it('pide confirmación con un mensaje opcional y advierte que no se puede deshacer', function () {
    $this->actingAs($this->administradora)->get(route('administracion.eventos.cancelar', $this->evento))
        ->assertOk()
        ->assertSee('No se puede deshacer.')
        ->assertSee('Mensaje para las familias')
        ->assertSee('Opcional.');
});

it('cancela, guarda el mensaje y avisa a los inscritos y al staff activo', function () {
    $padres = User::factory()->padre()->count(2)->create();
    User::factory()->padre()->create();
    InscripcionesSimuladas::padres($padres->modelKeys());
    $staff = User::factory()->staff()->create();
    $this->evento->staff()->attach([$staff->id, User::factory()->invitado()->create()->id]);

    $this->actingAs($this->administradora)
        ->put(route('administracion.eventos.cancelar.guardar', $this->evento), ['mensaje' => "Cierra el edificio.\r\nPronto habrá otra fecha."])
        ->assertRedirect(route('administracion.eventos.ver', $this->evento));

    $mensaje = "Cierra el edificio.\nPronto habrá otra fecha.";
    expect($this->evento->refresh()->estado)->toBe(EstadoEvento::Cancelado)
        ->and($this->evento->mensaje_cancelacion)->toBe($mensaje)
        ->and($this->evento->cancelado_en->format('Y-m-d H:i'))->toBe('2026-11-02 10:00')
        ->and(RegistroAuditoria::sole()->accion)->toBe('evento.cancelado')
        ->and(RegistroAuditoria::sole()->campos)->toEqual(['mensaje' => $mensaje]);

    Mail::assertSentCount(3);
    foreach ([...$padres, $staff] as $cuenta) {
        Mail::assertSent(EventoCancelado::class, fn (EventoCancelado $correo) => $correo->hasTo($cuenta->email)
            && $correo->hasSubject('Se canceló el Evento del 27 de noviembre') && $correo->mensaje === $mensaje);
    }

    $this->get(route('administracion.eventos.ver', $this->evento))->assertSee('Este evento se canceló')->assertSee('Pronto habrá otra fecha.');
    $this->get(route('administracion.eventos'))->assertDontSee('Evento del 27 de noviembre');
    $this->get(route('administracion.eventos', ['filtro' => 'todos']))->assertSee('Evento del 27 de noviembre');
});

it('cancela sin mensaje', function () {
    $this->actingAs($this->administradora)->put(route('administracion.eventos.cancelar.guardar', $this->evento), ['mensaje' => ''])->assertSessionHasNoErrors();

    expect($this->evento->refresh()->estado)->toBe(EstadoEvento::Cancelado)->and($this->evento->mensaje_cancelacion)->toBeNull();
});

it('no acepta un mensaje de más de 1,000 caracteres', function () {
    $this->actingAs($this->administradora)
        ->put(route('administracion.eventos.cancelar.guardar', $this->evento), ['mensaje' => str_repeat('a', 1001)])
        ->assertSessionHasErrors('mensaje');

    expect($this->evento->refresh()->estado)->toBe(EstadoEvento::InscripcionesAbiertas);
});

it('escribe el correo 6 con el nombre, la fecha y el mensaje como texto', function () {
    $this->evento->forceFill(['mensaje_cancelacion' => "<b>Hola</b>\nAdiós"]);

    expect((new EventoCancelado($this->evento))->render())
        ->toContain('Evento del 27 de noviembre')
        ->toContain('viernes 27 de noviembre de 2026')
        ->toContain('&lt;b&gt;Hola')->toContain("<br />\nAdiós");

    $this->evento->forceFill(['mensaje_cancelacion' => null]);
    expect((new EventoCancelado($this->evento))->render())->not->toContain('Mensaje de la administradora');
});

it('rechaza cancelar un evento en otro estado', function (string $estado) {
    $evento = Evento::factory()->{$estado}()->create();

    $this->actingAs($this->administradora)->get(route('administracion.eventos.cancelar', $evento))->assertForbidden();
    $this->put(route('administracion.eventos.cancelar.guardar', $evento))->assertForbidden();

    expect($evento->refresh()->mensaje_cancelacion)->toBeNull();
    Mail::assertNothingSent();
})->with(['incompleto', 'enCurso', 'finalizado', 'cancelado']);

it('cancela y avisa una sola vez aunque lleguen dos peticiones', function () {
    $this->evento->staff()->attach(User::factory()->staff()->create());
    $copia = Evento::find($this->evento->id);

    app(CancelarEvento::class)->ejecutar($this->administradora, $this->evento, null);

    expect(fn () => app(CancelarEvento::class)->ejecutar($this->administradora, $copia, 'Otro'))->toThrow(AuthorizationException::class);
    Mail::assertSentCount(1);
});

it('deja cancelar a la suplente y lo niega al staff y a los padres', function () {
    foreach (['staff', 'padre'] as $rol) {
        $this->actingAs(User::factory()->{$rol}()->create())->get(route('administracion.eventos.cancelar', $this->evento))->assertForbidden();
        $this->put(route('administracion.eventos.cancelar.guardar', $this->evento))->assertForbidden();
    }
    expect($this->evento->refresh()->estado)->toBe(EstadoEvento::InscripcionesAbiertas);

    $this->actingAs(Suplencia::factory()->vigente()->create()->user)->put(route('administracion.eventos.cancelar.guardar', $this->evento));
    expect($this->evento->refresh()->estado)->toBe(EstadoEvento::Cancelado);
});
