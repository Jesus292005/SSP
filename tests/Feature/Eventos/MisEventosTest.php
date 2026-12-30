<?php

use App\Models\Evento;
use App\Models\Suplencia;
use App\Models\User;
use Illuminate\Support\Carbon;

// Historia 3: "Mis eventos" (007, FR-019, FR-021 y FR-022; diseños S01 y S10).

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-10-30 08:00'));
    $this->persona = User::factory()->staff()->create();
});

it('muestra solo los eventos asignados, sin borradores, en orden y con su texto', function () {
    $eventos = [
        Evento::factory()->finalizado()->create(['nombre' => 'Taller finalizado']),
        Evento::factory()->inscripcionesAbiertas()->create(['nombre' => 'Taller próximo']),
        Evento::factory()->enCurso()->create(['nombre' => 'Taller en curso']),
        Evento::factory()->create(['nombre' => 'Taller borrador']),
        Evento::factory()->cancelado()->create(['nombre' => 'Taller suspendido', 'fecha' => '2026-08-01', 'mensaje_cancelacion' => 'Aviso para familias']),
    ];
    $this->persona->eventosAsignados()->attach(array_map(fn (Evento $evento) => $evento->id, $eventos));
    Evento::factory()->enCurso()->create(['nombre' => 'Taller ajeno']);

    $this->actingAs($this->persona)->get(route('staff.inicio'))
        ->assertOk()
        ->assertSeeInOrder([
            'Mis eventos',
            'Taller en curso', 'En curso', '09:00 – 13:00 · E40 Sala A',
            'Taller próximo', 'Aún no comienza', 'Podrás ver la lista y los datos de los menores cuando la administradora comience el evento.', 'Entrar al evento',
            'Taller finalizado', 'Finalizado', 'Ya no tienes acceso a los datos de este evento.',
            'Taller suspendido', 'Cancelado',
        ])
        ->assertDontSee('Taller borrador')
        ->assertDontSee('Taller ajeno');
});

it('deja de mostrar el evento en la siguiente petición al quitar a la persona', function () {
    $evento = Evento::factory()->inscripcionesAbiertas()->create(['nombre' => 'Taller próximo']);
    $evento->staff()->attach($this->persona);
    $this->actingAs($this->persona)->get(route('staff.inicio'))->assertSee('Taller próximo');

    $evento->staff()->detach($this->persona);
    $this->get(route('staff.inicio'))->assertDontSee('Taller próximo');
});

it('explica que ahí aparecerán los eventos cuando no hay ninguno, aunque tenga un borrador', function () {
    Evento::factory()->create()->staff()->attach($this->persona);

    $this->actingAs($this->persona)->get(route('staff.inicio'))
        ->assertSee('Aquí aparecen los eventos a los que te asigne la administradora.')
        ->assertSee('data-componente="estado-vacio"', false);
});

it('da a la suplente "Eventos" y "Mis eventos", con solo sus asignaciones', function () {
    $suplente = Suplencia::factory()->vigente()->create()->user;
    Evento::factory()->inscripcionesAbiertas()->create(['nombre' => 'Taller propio'])->staff()->attach($suplente);
    Evento::factory()->inscripcionesAbiertas()->create(['nombre' => 'Taller ajeno']);

    $this->actingAs($suplente)->get(route('staff.inicio'))
        ->assertSee('Taller propio')
        ->assertDontSee('Taller ajeno')
        ->assertSee('href="'.route('administracion.eventos').'"', false)
        ->assertSee('href="'.route('staff.inicio').'"', false);
});

it('niega la página a los padres y a la administradora', function (string $rol) {
    $this->actingAs(User::factory()->{$rol}()->create())->get(route('staff.inicio'))->assertForbidden();
})->with(['padre', 'administradora']);
