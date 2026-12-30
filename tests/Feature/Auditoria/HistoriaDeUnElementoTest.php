<?php

use App\Models\Evento;
use App\Models\RegistroAuditoria;
use App\Models\User;

// Historia 3: ver todos los registros de un mismo elemento (016, FR-016).

beforeEach(function () {
    $this->administradora = User::factory()->administradora()->create();
    $this->staff = User::factory()->staff()->create();
    $this->evento = Evento::factory()->create(['nombre' => 'Taller de robótica']);
    $this->creado = RegistroAuditoria::factory()->de($this->administradora)->accion('evento.creado', $this->evento)->create();
    $this->editado = RegistroAuditoria::factory()->de($this->staff)->accion('evento.editado', $this->evento)->create();
    // Mismo identificador con otro tipo, y otro evento: no deben aparecer.
    RegistroAuditoria::factory()->accion('cuenta.creada')->create(['entidad_tipo' => 'User', 'entidad_id' => $this->evento->id]);
    RegistroAuditoria::factory()->accion('evento.creado', Evento::factory()->create())->create();
    $this->parametros = ['elemento' => 'Evento', 'elemento_id' => $this->evento->id];
    $this->actingAs($this->administradora);
});

it('enlaza desde un registro a todo lo de su elemento', function () {
    $this->get(route('administracion.auditoria'))
        ->assertSee('Ver todo lo de este evento')->assertSee('Ver todo lo de esta cuenta')
        ->assertSee(route('administracion.auditoria', $this->parametros));
});

it('muestra solo los registros de ese elemento, con su nombre', function () {
    $this->get(route('administracion.auditoria', $this->parametros))
        ->assertSee('Todo lo de: Taller de robótica')->assertSee('2 registros')->assertSee('Quitar filtros')
        ->assertViewHas('registros', fn (array $registros): bool => array_column($registros, 'id') === [$this->editado->id, $this->creado->id]);
});

it('se combina con los demás filtros', function () {
    $this->get(route('administracion.auditoria', [...$this->parametros, 'persona' => $this->staff->id]))
        ->assertViewHas('registros', fn (array $registros): bool => array_column($registros, 'id') === [$this->editado->id])
        ->assertSee('<input type="hidden" name="elemento_id" value="'.$this->evento->id.'">', false);
});

it('conserva el elemento cuando otro filtro no es válido', function () {
    $this->get(route('administracion.auditoria', [...$this->parametros, 'hasta' => 'ayer']))
        ->assertRedirect(route('administracion.auditoria', $this->parametros));
});

it('sigue mostrando los registros de un elemento eliminado', function () {
    $this->evento->delete();

    $this->get(route('administracion.auditoria', $this->parametros))
        ->assertSee('Todo lo de: Evento eliminado')->assertSee('2 registros')->assertDontSee('Taller de robótica');
});
