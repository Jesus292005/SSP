<?php

use App\Models\Evento;
use App\Models\RegistroAuditoria;
use App\Models\User;
use Illuminate\Support\Carbon;

// Historia 2: filtros por persona, acción y fecha (016, FR-011 a FR-015; research §6).

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-10-30 12:00:00'));
    $this->administradora = User::factory()->administradora()->create();
    $this->actingAs($this->administradora);
});

/**
 * Identificadores de los registros que muestra la pantalla con esos filtros.
 *
 * @param  array<string, mixed>  $filtros
 * @return list<int>
 */
function registrosFiltrados(array $filtros): array
{
    return array_column(test()->get(route('administracion.auditoria', $filtros))->assertOk()->viewData('registros'), 'id');
}

it('filtra por persona, incluidos sus intentos fallidos', function () {
    $staff = User::factory()->staff()->create();
    $entro = RegistroAuditoria::factory()->de($staff)->accion('sesion.iniciada')->create();
    $fallo = RegistroAuditoria::factory()->de($staff)->accion('sesion.fallida')->create();
    RegistroAuditoria::factory()->de($this->administradora)->create();

    expect(registrosFiltrados(['persona' => $staff->id]))->toBe([$fallo->id, $entro->id]);
});

it('filtra por cuentas eliminadas y por registros sin cuenta', function () {
    $eliminada = RegistroAuditoria::factory()->create(['rol_efectivo' => 'padre']);
    $sinCuenta = RegistroAuditoria::factory()->create();
    RegistroAuditoria::factory()->de($this->administradora)->create();

    expect(registrosFiltrados(['persona' => 'eliminada']))->toBe([$eliminada->id])
        ->and(registrosFiltrados(['persona' => 'sin_cuenta']))->toBe([$sinCuenta->id]);
});

it('ofrece las cuentas agrupadas por rol', function () {
    $staff = User::factory()->staff()->create();
    $padre = User::factory()->padre()->create();

    $this->get(route('administracion.auditoria'))->assertViewHas('personas', fn (array $personas): bool => $personas['Administradora'] === [$this->administradora->id => $this->administradora->nombreCompleto()]
        && $personas['Staff'] === [$staff->id => $staff->nombreCompleto()]
        && $personas['Padres'] === [$padre->id => $padre->nombreCompleto()]
        && array_keys($personas['Sin una cuenta actual']) === ['eliminada', 'sin_cuenta']);
});

it('filtra por una acción o por un grupo completo', function () {
    $evento = Evento::factory()->create();
    $creado = RegistroAuditoria::factory()->accion('evento.creado', $evento)->create();
    $cancelado = RegistroAuditoria::factory()->accion('evento.cancelado', $evento)->create();
    RegistroAuditoria::factory()->accion('sesion.iniciada')->create();

    expect(registrosFiltrados(['accion' => 'evento.cancelado']))->toBe([$cancelado->id])
        ->and(registrosFiltrados(['accion' => 'grupo:eventos']))->toBe([$cancelado->id, $creado->id]);
});

it('filtra por fechas con los dos días completos', function () {
    $crear = fn (string $fecha): int => RegistroAuditoria::factory()->create(['created_at' => $fecha])->id;
    $antes = $crear('2026-10-09 23:59:59');
    $inicio = $crear('2026-10-10 00:00:00');
    $fin = $crear('2026-10-12 23:59:59');
    $despues = $crear('2026-10-13 00:00:00');

    expect(registrosFiltrados(['desde' => '2026-10-10', 'hasta' => '2026-10-12']))->toBe([$fin, $inicio])
        ->and(registrosFiltrados(['desde' => '2026-10-12']))->toBe([$despues, $fin])
        ->and(registrosFiltrados(['hasta' => '2026-10-10']))->toBe([$inicio, $antes])
        ->and(registrosFiltrados(['desde' => '2026-10-12', 'hasta' => '2026-10-12']))->toBe([$fin]);
});

it('combina los filtros y dice cuántos registros hay', function () {
    $staff = User::factory()->staff()->create();
    $buscado = RegistroAuditoria::factory()->de($staff)->accion('evento.cancelado')->create(['created_at' => '2026-10-10 10:00:00']);
    RegistroAuditoria::factory()->de($staff)->accion('evento.cancelado')->create(['created_at' => '2026-10-11 10:00:00']);
    RegistroAuditoria::factory()->de($staff)->accion('evento.creado')->create(['created_at' => '2026-10-10 10:00:00']);
    RegistroAuditoria::factory()->de($this->administradora)->accion('evento.cancelado')->create(['created_at' => '2026-10-10 10:00:00']);
    $filtros = ['persona' => $staff->id, 'accion' => 'evento.cancelado', 'desde' => '2026-10-10', 'hasta' => '2026-10-10'];

    expect(registrosFiltrados($filtros))->toBe([$buscado->id]);
    $this->get(route('administracion.auditoria', $filtros))->assertSee('1 registro')->assertDontSee('1 registros')
        ->assertSee('value="2026-10-10"', false)->assertSee('Quitar filtros');
});

it('explica cuando no hay resultados y permite quitar los filtros', function () {
    RegistroAuditoria::factory()->create();

    $this->get(route('administracion.auditoria', ['accion' => 'evento.creado']))
        ->assertSee('No hay registros con estos filtros')
        ->assertSee('href="'.route('administracion.auditoria').'"', false);
    $this->get(route('administracion.auditoria'))->assertDontSee('Quitar filtros');
});

it('conserva los filtros al cambiar de página, sin datos personales en la dirección', function () {
    $padre = User::factory()->padre()->create(['nombre' => 'Berenice', 'email' => 'berenice@example.com']);
    RegistroAuditoria::factory()->count(30)->de($padre)->accion('sesion.iniciada')->create();

    $siguiente = $this->get(route('administracion.auditoria', ['persona' => $padre->id, 'accion' => 'grupo:sesiones', 'desde' => '2026-10-30']))
        ->viewData('pagina')->nextPageUrl();

    parse_str((string) parse_url($siguiente, PHP_URL_QUERY), $parametros);
    expect($parametros)->toEqual(['persona' => (string) $padre->id, 'accion' => 'grupo:sesiones', 'desde' => '2026-10-30', 'page' => '2'])
        ->and($siguiente)->not->toContain('Berenice')->not->toContain('example.com');
    $this->get($siguiente)->assertSee('Página 2 de 2')->assertSee('30 registros');
});

it('muestra el error junto al campo y conserva lo elegido', function (array $filtros, string $campo, string $mensaje) {
    $this->followingRedirects()->get(route('administracion.auditoria', [...$filtros, 'accion' => $filtros['accion'] ?? 'evento.creado']))
        ->assertOk()
        ->assertSee('id="campo-'.$campo.'-error"', false)
        ->assertSee($mensaje)
        ->assertSee($filtros[$campo] === 'x' ? 'campo-'.$campo : 'value="'.$filtros[$campo].'"', false);
})->with([
    'hasta anterior a desde' => [['desde' => '2026-10-12', 'hasta' => '2026-10-10'], 'hasta', 'La fecha "Hasta" no puede ser anterior a "Desde".'],
    'fecha que no existe' => [['desde' => '2026-02-30'], 'desde', 'Escribe una fecha válida.'],
    'persona que no existe' => [['persona' => 'x'], 'persona', 'La opción elegida en persona ya no está disponible.'],
    'acción que no existe' => [['accion' => 'x'], 'accion', 'La opción elegida en acción ya no está disponible.'],
    'grupo que no existe' => [['accion' => 'grupo:x', 'persona' => 'x'], 'persona', 'La opción elegida en acción ya no está disponible.'],
]);

it('regresa a la lista sin los filtros cuando uno no es válido', function () {
    $this->get(route('administracion.auditoria', ['hasta' => 'ayer']))
        ->assertRedirect(route('administracion.auditoria'))
        ->assertSessionHasErrors('hasta')
        ->assertSessionHasInput('hasta', 'ayer');
});

it('no falla con filtros alterados', function (string $consulta) {
    RegistroAuditoria::factory()->create();

    $this->followingRedirects()->get('/administracion/auditoria?'.$consulta)->assertOk();
})->with([
    'arreglos' => 'persona[]=1&accion[]=x&desde[]=x&hasta[a]=b&page[]=2',
    'arreglo y error' => 'desde[]=x&hasta=ayer',
    'página que no es número' => 'page=x',
    'página enorme' => 'page=99999999999999999999',
    'página que no existe' => 'page=50',
    'vacíos' => 'persona=&accion=&desde=&hasta=',
    'persona enorme' => 'persona=99999999999999999999999',
    'elemento sin identificador' => 'elemento=Evento',
    'elemento desconocido' => 'elemento=Taller&elemento_id=1',
    'identificador no válido' => 'elemento=Evento&elemento_id=-1',
]);
