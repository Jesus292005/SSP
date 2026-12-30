<?php

use App\Acciones\RegistrarEnAuditoria;
use App\Enums\Rol;
use App\Excepciones\RegistroAuditoriaInmutable;
use App\Models\RegistroAuditoria;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Fixtures\ModeloConCifrado;

// Servicio de auditoría (FR-031 a FR-035). Ver contracts/auditoria.md.

function registrarEnAuditoria(): RegistrarEnAuditoria
{
    return app(RegistrarEnAuditoria::class);
}

it('guarda usuario, rol efectivo, acción, entidad, campos, IP y fecha', function () {
    $this->freezeSecond();
    $usuario = User::factory()->administradora()->create();
    $afectado = User::factory()->padre()->create();
    $this->app['request']->server->set('REMOTE_ADDR', '203.0.113.7');

    $registro = registrarEnAuditoria()->ejecutar('cuenta.editada', $afectado, ['recibe_avisos' => false], $usuario);

    $guardado = RegistroAuditoria::findOrFail($registro->id);
    expect($guardado->user_id)->toBe($usuario->id)
        ->and($guardado->rol_efectivo)->toBe(Rol::Administradora->value)
        ->and($guardado->accion)->toBe('cuenta.editada')
        ->and($guardado->entidad_tipo)->toBe('User')
        ->and($guardado->entidad_id)->toBe($afectado->id)
        ->and($guardado->campos)->toBe(['recibe_avisos' => false])
        ->and($guardado->ip)->toBe('203.0.113.7')
        ->and($guardado->created_at->equalTo(now()))->toBeTrue();
});

it('usa a la persona con sesión si no se indica el usuario', function () {
    $usuario = User::factory()->staff()->create();
    $this->actingAs($usuario);

    $registro = registrarEnAuditoria()->ejecutar('evento.consultado');

    expect($registro->user_id)->toBe($usuario->id)
        ->and($registro->rol_efectivo)->toBe(Rol::Staff->value);
});

it('sin usuario guarda el usuario y el rol efectivo nulos', function () {
    $registro = registrarEnAuditoria()->ejecutar('sistema.revisado');

    expect($registro->fresh()->user_id)->toBeNull()
        ->and($registro->fresh()->rol_efectivo)->toBeNull()
        ->and($registro->fresh()->campos)->toBeNull();
});

it('guarda solo el nombre de los campos cifrados, nunca su valor', function () {
    // Tabla temporal: en MySQL crearla no confirma la transacción de RefreshDatabase.
    Schema::create(ModeloConCifrado::TABLA, function (Blueprint $table) {
        $table->temporary();
        $table->id();
        $table->string('nombre');
        $table->text('padecimiento')->nullable();
    });
    $modelo = ModeloConCifrado::create(['nombre' => 'Registro', 'padecimiento' => 'Asma']);
    $modelo->update(['nombre' => 'Registro editado', 'padecimiento' => 'Asma leve']);

    $registro = registrarEnAuditoria()->ejecutar('modelo.editado', $modelo, $modelo->getChanges());

    $crudo = DB::table('registros_auditoria')->where('id', $registro->id)->value('campos');
    expect($registro->fresh()->campos)->toBe(['nombre' => 'Registro editado', 'padecimiento' => null])
        ->and($crudo)->not->toContain('Asma');
});

it('no permite modificar ni borrar un registro', function () {
    $registro = registrarEnAuditoria()->ejecutar('sistema.revisado');

    expect(fn () => $registro->update(['accion' => 'otra.accion']))->toThrow(RegistroAuditoriaInmutable::class)
        ->and(fn () => $registro->delete())->toThrow(RegistroAuditoriaInmutable::class)
        ->and($registro->fresh()->accion)->toBe('sistema.revisado');
});

it('rechaza una acción que no cumple el formato entidad.accion', function (string $accion) {
    expect(fn () => registrarEnAuditoria()->ejecutar($accion))->toThrow(InvalidArgumentException::class);
    expect(RegistroAuditoria::count())->toBe(0);
})->with(['sin punto' => 'sesioniniciada', 'mayúsculas' => 'Sesion.Iniciada', 'tres partes' => 'a.b.c', 'vacía' => '']);
