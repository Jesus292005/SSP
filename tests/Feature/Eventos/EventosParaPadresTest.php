<?php

use App\Models\Evento;
use App\Models\User;
use Illuminate\Support\Carbon;
use Tests\Fixtures\InscripcionesSimuladas;

// Historia 2: "Eventos" de los padres (007, FR-027 y FR-028; diseños P07 y MP07).

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-10-30 20:00'));
    $this->padre = User::factory()->padre()->create();
});

it('muestra solo los eventos en curso y los abiertos que no han pasado', function () {
    Evento::factory()->create(['nombre' => 'Taller borrador']);
    Evento::factory()->finalizado()->create(['nombre' => 'Taller finalizado']);
    Evento::factory()->cancelado()->create(['nombre' => 'Taller cancelado']);
    Evento::factory()->inscripcionesAbiertas()->create(['nombre' => 'Taller olvidado', 'fecha' => '2026-10-29']);
    Evento::factory()->inscripcionesAbiertas()->create(['nombre' => 'Taller próximo', 'fecha' => '2026-11-27']);
    Evento::factory()->inscripcionesAbiertas()->create(['nombre' => 'Taller de hoy', 'fecha' => '2026-10-30']);
    Evento::factory()->enCurso()->create(['nombre' => 'Taller en curso', 'fecha' => '2026-10-29']);

    $this->actingAs($this->padre)->get(route('familias.eventos'))
        ->assertOk()
        ->assertSeeInOrder(['Hoy', 'Taller en curso', 'En curso', 'Taller de hoy', 'Próximos', 'Taller próximo', 'Inscripciones abiertas', '09:00 – 13:00 · E40 Sala A'])
        ->assertDontSee('Taller borrador')->assertDontSee('Taller finalizado')->assertDontSee('Taller cancelado')->assertDontSee('Taller olvidado');
});

it('dice cuántos lugares quedan, y "Lleno" cuando no hay', function (int $confirmados, string $lugares, bool $lleno) {
    Evento::factory()->inscripcionesAbiertas()->create(['cupo' => 25, 'fecha' => '2026-11-27']);
    InscripcionesSimuladas::conteo($confirmados);

    $respuesta = $this->actingAs($this->padre)->get(route('familias.eventos'))->assertSee($lugares);

    $lleno ? $respuesta->assertSee('Lleno · lista de espera') : $respuesta->assertDontSee('Lleno');
})->with([[12, '13 lugares disponibles', false], [24, '1 lugar disponible', false], [25, '0 lugares disponibles', true], [27, '0 lugares disponibles', true]]);

it('no muestra apartados vacíos y tiene un estado vacío', function () {
    $this->actingAs($this->padre)->get(route('familias.eventos'))
        ->assertSee('No hay eventos por ahora')
        ->assertDontSee('Próximos');
});

it('está en el menú de los padres', function () {
    $this->actingAs($this->padre)->get(route('familias.mi-cuenta'))->assertSee('href="'.route('familias.eventos').'"', false);
});

it('exige el correo verificado, una sesión y el rol de padre', function () {
    $this->get(route('familias.eventos'))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->padre()->unverified()->create())->get(route('familias.eventos'))->assertRedirect(route('verification.notice'));
    $this->actingAs(User::factory()->staff()->create())->get(route('familias.eventos'))->assertForbidden();
    $this->actingAs(User::factory()->administradora()->create())->get(route('familias.eventos'))->assertForbidden();
});
