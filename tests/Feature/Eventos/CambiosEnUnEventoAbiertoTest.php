<?php

use App\Acciones\EditarEvento;
use App\Acciones\LimitarEnviosDeLaAdministradora;
use App\Mail\AsignacionAUnEvento;
use App\Mail\CambioEnElEvento;
use App\Models\Evento;
use App\Models\RegistroAuditoria;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\ValidationException;
use Tests\Fixtures\InscripcionesSimuladas;

// Historia 4: cambiar un evento con inscripciones abiertas y correo 8 (007, FR-005, FR-006 y FR-029 a FR-033).

beforeEach(function () {
    Mail::fake();
    $this->travelTo(Carbon::parse('2026-11-02 10:00'));
    $this->administradora = User::factory()->administradora()->create();
    $this->evento = Evento::factory()->inscripcionesAbiertas()->create(['nombre' => 'Feria', 'fecha' => '2026-11-27']);
    $this->staff = User::factory()->staff()->create();
    $this->evento->staff()->attach($this->staff);
    $this->padre = User::factory()->padre()->sinAvisos()->create();
    InscripcionesSimuladas::padres([$this->padre->id]);
    $this->clave = LimitarEnviosDeLaAdministradora::PREFIJO_DE_LA_CLAVE.$this->administradora->id;

    $this->guardar = fn (array $cambios): TestResponse => $this->actingAs($this->administradora)
        ->put(route('administracion.eventos.actualizar', $this->evento), [...$this->evento->datosParaAuditar(), 'staff' => [$this->staff->id], ...$cambios]);
});

it('envía un solo correo 8 a cada padre inscrito y al staff que ya estaba, con el dato anterior y el nuevo', function () {
    ($this->guardar)(['lugar' => 'Auditorio', 'fecha' => '2026-12-04', 'hora_fin' => '12:00'])->assertSessionHasNoErrors();

    $cambios = [
        ['dato' => 'Fecha', 'antes' => 'Viernes 27 de noviembre de 2026', 'despues' => 'Viernes 4 de diciembre de 2026'],
        ['dato' => 'Horario', 'antes' => '09:00 – 13:00', 'despues' => '09:00 – 12:00'],
        ['dato' => 'Lugar', 'antes' => 'E40 Sala A', 'despues' => 'Auditorio'],
    ];
    Mail::assertSentCount(2);
    Mail::assertSent(CambioEnElEvento::class, fn (CambioEnElEvento $correo) => $correo->hasTo($this->padre->email) && ! $correo->paraStaff && $correo->cambios === $cambios && $correo->hasSubject('Cambio en el Feria'));
    Mail::assertSent(CambioEnElEvento::class, fn (CambioEnElEvento $correo) => $correo->hasTo($this->staff->email) && $correo->paraStaff && $correo->cambios === $cambios);
    expect(RateLimiter::attempts($this->clave))->toEqual(1);
});

it('no envía el correo 8 si cambia otro dato o nada', function (array $cambios) {
    ($this->guardar)($cambios)->assertSessionHasNoErrors();

    Mail::assertNothingSent();
    expect(RateLimiter::attempts($this->clave))->toEqual(0);
})->with([
    'nada' => [[]],
    'nombre, textos y cupo' => [['nombre' => 'Otra feria', 'tematica' => 'Otra', 'que_llevar' => 'Nada', 'cupo' => '40']],
]);

it('no avisa del cambio al staff invitado ni al desactivado', function () {
    $this->evento->staff()->sync([User::factory()->invitado()->create()->id, User::factory()->desactivado()->create()->id]);
    InscripcionesSimuladas::padres([]);

    ($this->guardar)(['lugar' => 'Auditorio', 'staff' => []])->assertSessionHasNoErrors();

    Mail::assertNothingSent();
    expect(RateLimiter::attempts($this->clave))->toEqual(0);
});

it('a quien se agrega en la misma edición solo le envía el correo 9, y cuenta un solo envío', function () {
    $nueva = User::factory()->staff()->create();

    ($this->guardar)(['lugar' => 'Auditorio', 'staff' => [$this->staff->id, $nueva->id]]);

    Mail::assertSentCount(3);
    Mail::assertSent(AsignacionAUnEvento::class, fn (AsignacionAUnEvento $correo) => $correo->hasTo($nueva->email) && $correo->lugar === 'Auditorio');
    Mail::assertNotSent(CambioEnElEvento::class, fn (CambioEnElEvento $correo) => $correo->hasTo($nueva->email));
    expect(RateLimiter::attempts($this->clave))->toEqual(1);
});

it('no avisa del cambio a quien se quita en la misma edición', function () {
    ($this->guardar)(['lugar' => 'Auditorio', 'staff' => []]);

    Mail::assertSentCount(1);
    Mail::assertNotSent(CambioEnElEvento::class, fn (CambioEnElEvento $correo) => $correo->hasTo($this->staff->email));
});

it('no baja el cupo por debajo de los confirmados y dice cuántos hay', function (string $cupo, bool $valido) {
    InscripcionesSimuladas::conteo(12);

    $respuesta = ($this->guardar)(['cupo' => $cupo]);

    $valido
        ? $respuesta->assertSessionHasNoErrors()
        : $respuesta->assertSessionHasErrors(['cupo' => 'El cupo no puede ser menor que los menores confirmados (12).']);
    expect($this->evento->refresh()->cupo)->toBe($valido ? (int) $cupo : 25);
})->with([['11', false], ['12', true], ['40', true]]);

it('no deja vacíos la fecha, el horario, el lugar ni el cupo', function (string $campo) {
    ($this->guardar)([$campo => ''])->assertSessionHasErrors($campo);

    expect($this->evento->refresh()->{$campo})->not->toBeNull();
    Mail::assertNothingSent();
})->with(['fecha', 'hora_inicio', 'hora_fin', 'lugar', 'cupo']);

it('no deja incompleto un evento que otra persona abrió mientras se editaba', function () {
    app(EditarEvento::class)->ejecutar($this->administradora, $this->evento, [...$this->evento->datosParaAuditar(), 'lugar' => null], [], false);
})->throws(ValidationException::class);

it('no guarda si otra persona ya lo canceló', function () {
    Evento::query()->update(['estado' => 'cancelado']);

    app(EditarEvento::class)->ejecutar($this->administradora, $this->evento, $this->evento->datosParaAuditar(), [], false);
})->throws(AuthorizationException::class);

it('ignora "Abrir inscripciones" en un evento que ya está abierto', function () {
    ($this->guardar)(['abrir' => '1'])->assertSessionHasNoErrors()->assertSessionHas('aviso.titulo', 'Cambios guardados');

    Mail::assertNothingSent();
});

it('no guarda nada al superar los 30 envíos por hora, y conserva lo escrito', function () {
    RateLimiter::increment($this->clave, 3600, 30);

    ($this->guardar)(['lugar' => 'Auditorio'])
        ->assertSessionHas('aviso.titulo', 'Espera unos minutos')
        ->assertSessionHasInput('lugar', 'Auditorio');

    expect($this->evento->refresh()->lugar)->toBe('E40 Sala A')->and(RegistroAuditoria::count())->toBe(0);
    Mail::assertNothingSent();
});

it('escribe el correo 8 de los padres con cómo desconfirmar, y el del staff sin eso', function () {
    $cambios = [['dato' => 'Lugar', 'antes' => 'E40 <b>A</b>', 'despues' => 'Auditorio']];

    expect((new CambioEnElEvento($this->evento, $cambios, paraStaff: false))->render())
        ->toContain('Antes: E40 &lt;b&gt;A')->toContain('Auditorio')
        ->toContain('desconfirma')->toContain('Ver evento')->toContain(route('familias.eventos'))
        ->and((new CambioEnElEvento($this->evento, $cambios, paraStaff: true))->render())
        ->not->toContain('desconfirma')->toContain('Ver mis eventos')->toContain(route('staff.inicio'));
});
