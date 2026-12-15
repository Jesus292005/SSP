<?php

use App\Acciones\RegistrarEnAuditoria;
use App\Excepciones\AuditoriaNoRegistrada;
use App\Models\RegistroAuditoria;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;

// Si la auditoría falla, no queda ningún cambio sin registro (FR-032, FR-033, FR-048).

const MENSAJE_SECRETO = 'detalle-interno-que-no-debe-verse';

beforeEach(function () {
    // Falla forzada al guardar el registro, con un mensaje que nunca debe llegar a la persona.
    RegistroAuditoria::creating(function (): never {
        throw new RuntimeException(MENSAJE_SECRETO);
    });

    // Operación de prueba: cambia un usuario y audita, en la misma transacción.
    Route::middleware('web')->post('/prueba/operacion-auditada/{user}', function (User $user, RegistrarEnAuditoria $registrar) {
        DB::transaction(function () use ($user, $registrar) {
            $user->update(['nombre' => 'Cambiado']);
            $registrar->ejecutar('cuenta.editada', $user, $user->getChanges());
        });

        return 'listo';
    });
});

it('revierte el cambio y lanza AuditoriaNoRegistrada', function () {
    $usuario = User::factory()->create(['nombre' => 'Original']);

    expect(fn () => DB::transaction(function () use ($usuario) {
        $usuario->update(['nombre' => 'Cambiado']);
        app(RegistrarEnAuditoria::class)->ejecutar('cuenta.editada', $usuario, $usuario->getChanges());
    }))->toThrow(AuditoriaNoRegistrada::class);

    expect($usuario->fresh()->nombre)->toBe('Original')
        ->and(RegistroAuditoria::count())->toBe(0);
});

it('vuelve a la página anterior con el aviso genérico, sin detalles', function () {
    $usuario = User::factory()->create(['nombre' => 'Original']);

    $respuesta = $this->from('/staff')->post("/prueba/operacion-auditada/{$usuario->id}");

    $respuesta->assertRedirect('/staff')
        ->assertSessionHas('aviso', [
            'tipo' => 'error',
            'titulo' => 'No se pudo guardar',
            'texto' => 'Ocurrió un error y no se guardó ningún cambio. Inténtalo de nuevo.',
        ]);
    expect($respuesta->getContent())->not->toContain(MENSAJE_SECRETO)
        ->and($usuario->fresh()->nombre)->toBe('Original');
});

it('responde 500 con el texto genérico si la petición espera JSON', function () {
    $usuario = User::factory()->create();

    $this->postJson("/prueba/operacion-auditada/{$usuario->id}")
        ->assertStatus(500)
        ->assertExactJson(['message' => 'Ocurrió un error y no se guardó ningún cambio. Inténtalo de nuevo.']);
});

it('deja en el registro técnico solo un texto fijo y la clase de la causa', function () {
    Log::spy();
    $usuario = User::factory()->create();

    $this->post("/prueba/operacion-auditada/{$usuario->id}");

    Log::shouldHaveReceived('error')->once()->withArgs(function (string $mensaje, array $contexto) {
        return $mensaje === 'No se pudo registrar una acción en la auditoría.'
            && $contexto === ['causa' => RuntimeException::class]
            && ! str_contains($mensaje.json_encode($contexto), MENSAJE_SECRETO);
    });
});
