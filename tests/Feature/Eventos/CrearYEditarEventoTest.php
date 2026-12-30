<?php

use App\Enums\EstadoEvento;
use App\Models\Evento;
use App\Models\RegistroAuditoria;
use App\Models\Suplencia;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

// Historia 1: preparar un evento en borrador (007, FR-001 a FR-005, FR-034 y FR-035).

beforeEach(function () {
    Mail::fake();
    $this->travelTo(Carbon::parse('2026-11-02 10:00'));
    $this->administradora = User::factory()->administradora()->create();
});

/**
 * @return array<string, mixed>
 */
function datosDeEvento(array $cambios = []): array
{
    return [
        'nombre' => 'Feria de volcanes',
        'tematica' => 'Volcanes de bicarbonato.',
        'que_llevar' => 'Agua.',
        'fecha' => '2026-11-27',
        'hora_inicio' => '09:00',
        'hora_fin' => '13:00',
        'lugar' => 'E40 Sala A',
        'cupo' => '25',
        ...$cambios,
    ];
}

it('muestra el formulario con sus campos y las personas de staff que se pueden asignar', function () {
    User::factory()->staff()->create(['nombre' => 'Ana', 'apellido_paterno' => 'Robles', 'apellido_materno' => null]);
    User::factory()->invitado()->create(['nombre' => 'Daniel', 'apellido_paterno' => 'Castañeda', 'apellido_materno' => null]);
    User::factory()->desactivado()->create(['nombre' => 'Mariana', 'apellido_paterno' => 'Estrada', 'apellido_materno' => null]);

    $this->actingAs($this->administradora)->get(route('administracion.eventos.crear'))
        ->assertOk()
        ->assertSeeInOrder(['Nombre del evento', 'Temática y actividades', 'Qué llevar', 'Fecha', 'Hora de inicio', 'Hora de fin', 'Lugar', 'Cupo', 'Staff asignado', 'Daniel Castañeda', 'Invitación enviada', 'Ana Robles', 'Abrir inscripciones al guardar'])
        ->assertDontSee('Mariana Estrada');
});

it('avisa cuando no hay staff que asignar', function () {
    $this->actingAs($this->administradora)->get(route('administracion.eventos.crear'))
        ->assertSee('Todavía no hay personas de staff que asignar.');
});

it('crea un borrador con sus códigos al azar, su staff y su auditoría, sin correos', function () {
    $persona = User::factory()->staff()->create();
    User::factory()->padre()->create();

    $respuesta = $this->actingAs($this->administradora)
        ->post(route('administracion.eventos.guardar'), datosDeEvento(['staff' => [$persona->id]]));

    $evento = Evento::sole();
    $respuesta->assertRedirect(route('administracion.eventos.ver', $evento))->assertSessionHas('aviso.tipo', 'exito');
    expect($evento->estado)->toBe(EstadoEvento::Borrador)
        ->and($evento->datosParaAuditar())->toBe([
            'nombre' => 'Feria de volcanes', 'fecha' => '2026-11-27', 'hora_inicio' => '09:00', 'hora_fin' => '13:00',
            'lugar' => 'E40 Sala A', 'tematica' => 'Volcanes de bicarbonato.', 'que_llevar' => 'Agua.', 'cupo' => 25,
        ])
        ->and($evento->creado_por)->toBe($this->administradora->id)
        ->and(strlen($evento->token_entrada))->toBe(64)
        ->and(strlen($evento->secreto_salida))->toBe(64)
        ->and($evento->token_entrada)->not->toBe($evento->secreto_salida)
        ->and($evento->staff->modelKeys())->toBe([$persona->id]);

    $registro = RegistroAuditoria::where('accion', 'evento.creado')->sole();
    expect($registro->campos)->toEqual($evento->datosParaAuditar())
        ->and($registro->entidad_id)->toBe($evento->id)
        ->and($registro->rol_efectivo)->toBe('administradora')
        ->and(json_encode(RegistroAuditoria::all()))->not->toContain($evento->token_entrada)->not->toContain($evento->secreto_salida)
        ->and(RegistroAuditoria::where('accion', 'evento.staff_asignado')->sole()->campos)->toEqual(['user_id' => $persona->id]);
    Mail::assertNothingSent();
});

it('guarda un borrador solo con fecha y cupo, y le pone el nombre automático', function () {
    $this->actingAs($this->administradora)
        ->post(route('administracion.eventos.guardar'), ['fecha' => '2026-11-27', 'cupo' => '20', 'nombre' => '', 'hora_inicio' => '', 'hora_fin' => '', 'lugar' => ''])
        ->assertSessionHasNoErrors();

    $evento = Evento::sole();
    expect($evento->nombre)->toBe('Evento del 27 de noviembre')
        ->and($evento->hora_inicio)->toBeNull()
        ->and($evento->lugar)->toBeNull();

    $this->get(route('administracion.eventos'))->assertSee('Horario por definir')->assertSee('Lugar por definir');
});

it('no guarda datos inválidos, señala el campo y conserva lo escrito', function (array $cambios, string $campo, string $mensaje) {
    $this->actingAs($this->administradora)
        ->from(route('administracion.eventos.crear'))
        ->post(route('administracion.eventos.guardar'), datosDeEvento($cambios))
        ->assertRedirect(route('administracion.eventos.crear'))
        ->assertSessionHasErrors([$campo => $mensaje]);

    expect(Evento::count())->toBe(0)->and(RegistroAuditoria::count())->toBe(0);
    $this->followingRedirects()->from(route('administracion.eventos.crear'))
        ->post(route('administracion.eventos.guardar'), datosDeEvento($cambios))
        ->assertSee($mensaje)
        ->assertSee($campo === 'que_llevar' ? 'Feria de volcanes' : 'Volcanes de bicarbonato.');
})->with([
    'sin fecha' => [['fecha' => ''], 'fecha', 'El campo fecha es obligatorio.'],
    'fecha con otro formato' => [['fecha' => '27/11/2026'], 'fecha', 'El campo fecha no tiene un formato válido.'],
    'fecha pasada' => [['fecha' => '2026-11-01'], 'fecha', 'La fecha no puede haber pasado.'],
    'sin cupo' => [['cupo' => ''], 'cupo', 'El campo cupo es obligatorio.'],
    'cupo en cero' => [['cupo' => '0'], 'cupo', 'El campo cupo debe estar entre 1 y 999.'],
    'cupo muy grande' => [['cupo' => '1000'], 'cupo', 'El campo cupo debe estar entre 1 y 999.'],
    'cupo con decimales' => [['cupo' => '2.5'], 'cupo', 'El campo cupo debe ser un número entero.'],
    'fin antes del inicio' => [['hora_fin' => '08:00'], 'hora_fin', 'La hora de fin debe ser posterior a la de inicio.'],
    'fin igual al inicio' => [['hora_fin' => '09:00'], 'hora_fin', 'La hora de fin debe ser posterior a la de inicio.'],
    'solo hora de inicio' => [['hora_fin' => ''], 'hora_fin', 'Escribe también la hora de fin.'],
    'solo hora de fin' => [['hora_inicio' => ''], 'hora_inicio', 'Escribe también la hora de inicio.'],
    'nombre muy largo' => [['nombre' => str_repeat('a', 121)], 'nombre', 'El campo nombre del evento no debe tener más de 120 caracteres.'],
    'lugar muy largo' => [['lugar' => str_repeat('a', 256)], 'lugar', 'El campo lugar no debe tener más de 255 caracteres.'],
    'qué llevar muy largo' => [['que_llevar' => str_repeat('a', 2001)], 'que_llevar', 'El campo qué llevar no debe tener más de 2000 caracteres.'],
]);

it('acepta un evento para hoy', function () {
    $this->actingAs($this->administradora)
        ->post(route('administracion.eventos.guardar'), datosDeEvento(['fecha' => '2026-11-02']))
        ->assertSessionHasNoErrors();
});

it('conserva desmarcadas todas las casillas de staff cuando regresa con errores', function () {
    $persona = User::factory()->staff()->create();
    $evento = Evento::factory()->create();
    $evento->staff()->attach($persona);
    $editar = route('administracion.eventos.editar', $evento);

    $casilla = '/value="'.$persona->id.'"\s+checked/';

    expect($this->actingAs($this->administradora)->get($editar)->getContent())->toMatch($casilla);

    $html = $this->followingRedirects()->from($editar)
        ->put(route('administracion.eventos.actualizar', $evento), datosDeEvento(['cupo' => '']))
        ->assertSee('El campo cupo es obligatorio.')
        ->getContent();
    expect($html)->not->toMatch($casilla);
});

it('edita un borrador y audita solo lo que cambió, con el valor anterior y el nuevo', function () {
    $evento = Evento::factory()->create(['nombre' => 'Feria', 'fecha' => '2026-11-27', 'lugar' => null]);

    $this->actingAs($this->administradora)
        ->put(route('administracion.eventos.actualizar', $evento), [...$evento->datosParaAuditar(), 'lugar' => 'E45', 'cupo' => '30'])
        ->assertRedirect(route('administracion.eventos.ver', $evento));

    expect($evento->refresh()->lugar)->toBe('E45')->and($evento->cupo)->toBe(30);
    expect(RegistroAuditoria::sole()->campos)->toEqual([
        'lugar' => ['antes' => null, 'despues' => 'E45'],
        'cupo' => ['antes' => 25, 'despues' => 30],
    ]);
    Mail::assertNothingSent();
});

it('no deja registro al guardar sin cambios, aunque el navegador cambie los saltos de línea', function () {
    $evento = Evento::factory()->create(['tematica' => "Uno\nDos"]);

    $this->actingAs($this->administradora)
        ->put(route('administracion.eventos.actualizar', $evento), [...$evento->datosParaAuditar(), 'tematica' => "Uno\r\nDos"])
        ->assertSessionHasNoErrors();

    expect(RegistroAuditoria::count())->toBe(0);
});

it('actualiza el nombre automático con la fecha y respeta el escrito a mano', function (string $nombre, ?string $enviado, string $esperado) {
    $evento = Evento::factory()->create(['nombre' => $nombre, 'fecha' => '2026-11-27']);

    $this->actingAs($this->administradora)
        ->put(route('administracion.eventos.actualizar', $evento), [...$evento->datosParaAuditar(), 'nombre' => $enviado, 'fecha' => '2026-12-04']);

    expect($evento->refresh()->nombre)->toBe($esperado);
})->with([
    'automático' => ['Evento del 27 de noviembre', 'Evento del 27 de noviembre', 'Evento del 4 de diciembre'],
    'a mano' => ['Feria de volcanes', 'Feria de volcanes', 'Feria de volcanes'],
    'borrado' => ['Feria de volcanes', '', 'Evento del 4 de diciembre'],
    'automático cambiado a mano' => ['Evento del 27 de noviembre', 'Feria', 'Feria'],
]);

it('permite guardar un evento cuya fecha ya pasó sin cambiarla, pero no moverla a otra pasada', function () {
    $evento = Evento::factory()->create(['nombre' => 'Feria', 'fecha' => '2026-10-20']);
    $datos = $evento->datosParaAuditar();

    $this->actingAs($this->administradora)
        ->put(route('administracion.eventos.actualizar', $evento), [...$datos, 'lugar' => 'Otro'])
        ->assertSessionHasNoErrors();
    $this->put(route('administracion.eventos.actualizar', $evento), [...$datos, 'fecha' => '2026-10-21'])
        ->assertSessionHasErrors('fecha');

    expect($evento->refresh()->lugar)->toBe('Otro')->and($evento->fecha->format('Y-m-d'))->toBe('2026-10-20');
});

it('rechaza editar un evento en curso, finalizado o cancelado', function (string $estado) {
    $evento = Evento::factory()->{$estado}()->create();

    $this->actingAs($this->administradora)->get(route('administracion.eventos.editar', $evento))->assertForbidden();
    $this->put(route('administracion.eventos.actualizar', $evento), datosDeEvento())->assertForbidden();

    expect($evento->refresh()->nombre)->not->toBe('Feria de volcanes');
})->with(['enCurso', 'finalizado', 'cancelado']);

it('muestra como texto el código escrito en los campos', function () {
    $evento = Evento::factory()->create([
        'nombre' => '<script>alert(1)</script>', 'lugar' => '<b>Sala</b>', 'tematica' => "<i>Uno</i>\nDos", 'que_llevar' => '<img src=x>',
    ]);

    foreach (['administracion.eventos.ver', 'administracion.eventos.editar'] as $ruta) {
        $this->actingAs($this->administradora)->get(route($ruta, $evento))
            ->assertDontSee('<script>alert(1)', false)
            ->assertDontSee('<b>Sala', false)
            ->assertDontSee('<i>Uno', false)
            ->assertDontSee('<img src=x>', false);
    }
});

it('deja a la suplente vigente crear y editar, y lo registra con su rol efectivo', function () {
    $suplente = Suplencia::factory()->vigente()->create()->user;

    $this->actingAs($suplente)->post(route('administracion.eventos.guardar'), datosDeEvento())->assertSessionHasNoErrors();
    $this->put(route('administracion.eventos.actualizar', Evento::sole()), datosDeEvento(['cupo' => '10']))->assertSessionHasNoErrors();

    expect(RegistroAuditoria::pluck('rol_efectivo')->unique()->all())->toBe(['suplente'])
        ->and(Evento::sole()->cupo)->toBe(10);
});

it('niega crear y editar al staff y a los padres, sin cambiar nada', function (string $rol) {
    $evento = Evento::factory()->create(['nombre' => 'Original']);
    $this->actingAs(User::factory()->{$rol}()->create());

    $this->get(route('administracion.eventos.crear'))->assertForbidden();
    $this->post(route('administracion.eventos.guardar'), datosDeEvento())->assertForbidden();
    $this->get(route('administracion.eventos.editar', $evento))->assertForbidden();
    $this->put(route('administracion.eventos.actualizar', $evento), datosDeEvento())->assertForbidden();

    expect(Evento::sole()->nombre)->toBe('Original');
})->with(['staff', 'padre']);
