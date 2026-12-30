<?php

use App\Acciones\EliminarEvento;
use App\Models\Evento;
use App\Models\RegistroAuditoria;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

// Historia 1: eliminar un borrador (007, FR-007).

beforeEach(fn () => $this->administradora = User::factory()->administradora()->create());

it('elimina un borrador con sus asignaciones y lo registra', function () {
    $evento = Evento::factory()->create(['nombre' => 'Feria', 'fecha' => '2030-05-10']);
    $evento->staff()->attach(User::factory()->staff()->create());

    $this->actingAs($this->administradora)->delete(route('administracion.eventos.eliminar', $evento))
        ->assertRedirect(route('administracion.eventos'))
        ->assertSessionHas('aviso.titulo', 'Evento eliminado');

    $registro = RegistroAuditoria::sole();
    expect(Evento::count())->toBe(0)
        ->and(DB::table('evento_staff')->count())->toBe(0)
        ->and($registro->accion)->toBe('evento.eliminado')
        ->and($registro->entidad_id)->toBe($evento->id)
        ->and($registro->campos)->toEqual(['nombre' => 'Feria', 'fecha' => '2030-05-10']);
});

it('no elimina un evento en otro estado', function (string $estado) {
    $evento = Evento::factory()->{$estado}()->create();

    $this->actingAs($this->administradora)->delete(route('administracion.eventos.eliminar', $evento))->assertForbidden();

    expect($evento->fresh())->not->toBeNull();
})->with(['inscripcionesAbiertas', 'enCurso', 'finalizado', 'cancelado']);

it('vuelve a revisar el estado: si otra persona ya abrió las inscripciones, no lo borra', function () {
    $evento = Evento::factory()->create();
    Evento::query()->update(['estado' => 'inscripciones_abiertas']);

    expect(fn () => app(EliminarEvento::class)->ejecutar($this->administradora, $evento))->toThrow(AuthorizationException::class)
        ->and(Evento::count())->toBe(1);
});

it('niega eliminar al staff y a los padres', function (string $rol) {
    $evento = Evento::factory()->create();

    $this->actingAs(User::factory()->{$rol}()->create())->delete(route('administracion.eventos.eliminar', $evento))->assertForbidden();

    expect(Evento::count())->toBe(1);
})->with(['staff', 'padre']);
