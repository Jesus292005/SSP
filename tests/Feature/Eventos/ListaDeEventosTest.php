<?php

use App\Models\Evento;
use App\Models\Suplencia;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\Fixtures\InscripcionesSimuladas;

// Historia 1: lista, filtros, detalle y menú (007, FR-012 a FR-016; contracts/rutas.md).

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-10-30 08:00'));
    $this->administradora = User::factory()->administradora()->create();
});

/**
 * HTML de la fila de un evento.
 */
function filaDe(string $html, Evento $evento): string
{
    return Str::before(Str::after($html, 'data-evento="'.$evento->id.'"'), 'data-evento="');
}

it('muestra cada evento con sus datos', function () {
    $evento = Evento::factory()->inscripcionesAbiertas()->create(['fecha' => '2026-11-27', 'cupo' => 25]);
    $evento->staff()->attach(User::factory()->staff()->count(3)->create());
    $borrador = Evento::factory()->incompleto()->create(['fecha' => '2027-01-29', 'cupo' => 20]);
    $finalizado = Evento::factory()->finalizado()->create(['fecha' => '2026-09-25']);
    InscripcionesSimuladas::conteo(12, 4);

    $html = $this->actingAs($this->administradora)->get(route('administracion.eventos', ['filtro' => 'todos']))->assertOk()->getContent();

    expect(filaDe($html, $evento))->toContain('datetime="2026-11-27"')
        ->toContain('Evento del 27 de noviembre')
        ->toContain('E40 Sala A · 09:00 – 13:00')
        ->toContain('Inscripciones abiertas')
        ->toContain('12 / 25')
        ->toContain('<dd>4</dd>')
        ->toContain('3 personas')
        ->and(filaDe($html, $borrador))->toContain('Lugar por definir · Horario por definir')
        ->toContain('Borrador')
        ->toContain('Sin asignar')
        ->toContain('<dd>—</dd>')
        ->and(filaDe($html, $finalizado))->not->toContain('12 / 25');
});

it('marca "Lleno" cuando los confirmados llegan al cupo', function () {
    Evento::factory()->inscripcionesAbiertas()->create(['cupo' => 25]);
    InscripcionesSimuladas::conteo(25, 3);

    $this->actingAs($this->administradora)->get(route('administracion.eventos'))->assertSee('25 / 25 · Lleno');
    $this->get(route('administracion.eventos.ver', Evento::sole()))->assertSee('Lleno');
});

it('filtra los eventos y dice cuántos hay en cada filtro', function (?string $filtro, array $visibles) {
    foreach (['Borrador' => 'incompleto', 'Abierto' => 'inscripcionesAbiertas', 'Encurso' => 'enCurso', 'Terminado' => 'finalizado', 'Suspendido' => 'cancelado'] as $nombre => $estado) {
        Evento::factory()->{$estado}()->create(['nombre' => 'Taller '.$nombre]);
    }

    $respuesta = $this->actingAs($this->administradora)->get(route('administracion.eventos', array_filter(['filtro' => $filtro])))
        ->assertSee('Próximos y en curso (3)')->assertSee('Finalizados (1)')->assertSee('Todos (5)');

    foreach (['Borrador', 'Abierto', 'Encurso', 'Terminado', 'Suspendido'] as $nombre) {
        in_array($nombre, $visibles, true) ? $respuesta->assertSee('Taller '.$nombre) : $respuesta->assertDontSee('Taller '.$nombre);
    }
})->with([
    'inicial' => [null, ['Borrador', 'Abierto', 'Encurso']],
    'no válido' => ['otro', ['Borrador', 'Abierto', 'Encurso']],
    'finalizados' => ['finalizados', ['Terminado']],
    'todos' => ['todos', ['Borrador', 'Abierto', 'Encurso', 'Terminado', 'Suspendido']],
]);

it('acepta un filtro que no es texto sin fallar', function () {
    $this->actingAs($this->administradora)->get('/administracion/eventos?filtro[]=x')->assertOk();
});

it('ordena: en curso, próximos por fecha y al final los terminados del más reciente al más antiguo', function () {
    Evento::factory()->finalizado()->create(['nombre' => 'F agosto', 'fecha' => '2026-08-28']);
    Evento::factory()->cancelado()->create(['nombre' => 'E septiembre', 'fecha' => '2026-09-25']);
    Evento::factory()->create(['nombre' => 'C enero', 'fecha' => '2027-01-29']);
    Evento::factory()->inscripcionesAbiertas()->create(['nombre' => 'B noviembre', 'fecha' => '2026-11-27']);
    Evento::factory()->enCurso()->create(['nombre' => 'A octubre', 'fecha' => '2026-12-30']);

    $this->actingAs($this->administradora)->get(route('administracion.eventos', ['filtro' => 'todos']))
        ->assertSeeInOrder(['A octubre', 'B noviembre', 'C enero', 'E septiembre', 'F agosto']);
});

it('ofrece en la fila y en el detalle solo las acciones de su estado', function (string $estado, array $rutas, array $acciones) {
    $evento = Evento::factory()->{$estado}()->create();
    $todas = ['editar', 'staff', 'cancelar', 'abrir', 'eliminar'];

    $lista = filaDe($this->actingAs($this->administradora)->get(route('administracion.eventos', ['filtro' => 'todos']))->getContent(), $evento);
    $detalle = $this->get(route('administracion.eventos.ver', $evento))->getContent();

    foreach ([$lista, $detalle] as $html) {
        foreach ($todas as $accion) {
            $marca = in_array($accion, ['abrir', 'eliminar'], true)
                ? "'abrir-confirmacion', '{$accion}-{$evento->id}'"
                : 'href="'.route('administracion.eventos.'.$accion, $evento).'"';

            in_array($accion, [...$rutas, ...$acciones], true) ? expect($html)->toContain($marca) : expect($html)->not->toContain($marca);
        }
    }

    expect(str_contains($lista, 'Más opciones de'))->toBe($rutas !== []);
})->with([
    'borrador' => ['incompleto', ['editar', 'staff'], ['abrir', 'eliminar']],
    'inscripciones abiertas' => ['inscripcionesAbiertas', ['editar', 'staff', 'cancelar'], []],
    'en curso' => ['enCurso', ['staff'], []],
    'finalizado' => ['finalizado', [], []],
    'cancelado' => ['cancelado', [], []],
]);

it('muestra el estado vacío con "Crear evento", y otro si solo está vacío el filtro', function () {
    $this->actingAs($this->administradora)->get(route('administracion.eventos'))
        ->assertSee('Todavía no hay eventos')
        ->assertSee('data-componente="estado-vacio"', false);

    Evento::factory()->create();
    $this->get(route('administracion.eventos', ['filtro' => 'finalizados']))->assertSee('No hay eventos en este filtro');
});

it('muestra el detalle completo sin los códigos de entrada y salida', function () {
    $evento = Evento::factory()->inscripcionesAbiertas()->create(['fecha' => '2026-11-27', 'tematica' => 'Volcanes', 'que_llevar' => 'Una gorra']);
    $evento->staff()->attach(User::factory()->staff()->create(['nombre' => 'Ana', 'apellido_paterno' => 'Robles', 'apellido_materno' => null]));

    foreach ([route('administracion.eventos.ver', $evento), route('administracion.eventos.editar', $evento), route('administracion.eventos')] as $url) {
        $this->actingAs($this->administradora)->get($url)
            ->assertDontSee($evento->token_entrada)
            ->assertDontSee($evento->secreto_salida);
    }

    $this->get(route('administracion.eventos.ver', $evento))
        ->assertSeeInOrder(['Evento del 27 de noviembre', 'Inscripciones abiertas', 'Viernes 27 de noviembre de 2026', '09:00 – 13:00', 'E40 Sala A', 'Cupo: 25', 'Confirmados', 'Lista de espera', 'Ana Robles', 'Volcanes', 'Una gorra']);
});

it('tiene "Eventos" en el menú de la administradora y la suplente, y sigue marcada en el detalle', function () {
    $evento = Evento::factory()->create();
    $suplente = Suplencia::factory()->vigente()->create()->user;

    foreach ([$this->administradora, $suplente] as $persona) {
        $html = $this->actingAs($persona)->get(route('administracion.eventos.ver', $evento))->assertOk()->getContent();
        expect($html)->toMatch('#href="'.preg_quote(route('administracion.eventos'), '#').'"\s+data-opcion-menu\s+aria-current="page"#');
    }
});

it('niega la lista y el detalle al staff y a los padres', function (string $rol) {
    $evento = Evento::factory()->create();
    $this->actingAs(User::factory()->{$rol}()->create());

    $this->get(route('administracion.eventos'))->assertForbidden();
    $this->get(route('administracion.eventos.ver', $evento))->assertForbidden();
})->with(['staff', 'padre']);

it('niega la lista a quien tuvo una suplencia que ya venció', function () {
    $this->actingAs(Suplencia::factory()->vencida()->create()->user)->get(route('administracion.eventos'))->assertForbidden();
});

it('pide iniciar sesión y responde 404 si el evento no existe', function () {
    $this->get(route('administracion.eventos'))->assertRedirect(route('login'));
    $this->actingAs($this->administradora)->get('/administracion/eventos/999')->assertNotFound();
});
