<?php

use App\Acciones\RegistrarEnAuditoria;
use App\Models\Evento;
use App\Models\User;
use Illuminate\Support\Facades\DB;

// La auditoría no guarda valores de datos personales (016, FR-019; research §5).

it('guarda solo el nombre de los campos personales de una cuenta aunque se le pasen sus valores', function () {
    $cuenta = User::factory()->padre()->create();

    $registro = app(RegistrarEnAuditoria::class)->ejecutar('cuenta.editada', $cuenta, [
        'nombre' => 'Laura',
        'apellido_paterno' => ['antes' => 'Vega', 'despues' => 'Luna'],
        'telefono' => '6461234567',
        'email' => 'laura@example.com',
        'recibe_avisos' => false,
    ]);

    $crudo = DB::table('registros_auditoria')->where('id', $registro->id)->value('campos');
    expect($registro->fresh()->campos)->toEqual([
        'nombre' => null, 'apellido_paterno' => null, 'telefono' => null, 'email' => null, 'recibe_avisos' => false,
    ])->and($crudo)->not->toContain('Laura')->not->toContain('Vega')->not->toContain('6461234567')->not->toContain('@');
});

it('declara como personales todas las columnas de la cuenta que identifican a la persona', function () {
    expect((new User)->camposPersonales())
        ->toContain('nombre', 'apellido_paterno', 'apellido_materno', 'telefono', 'email', 'correo_pendiente', 'google_id');
});

it('conserva los valores de los eventos, que no son personales', function () {
    $evento = Evento::factory()->create();

    $registro = app(RegistrarEnAuditoria::class)->ejecutar('evento.editado', $evento, [
        'nombre' => ['antes' => 'Taller', 'despues' => 'Taller de robótica'],
    ]);

    expect($registro->fresh()->campos)->toEqual(['nombre' => ['antes' => 'Taller', 'despues' => 'Taller de robótica']]);
});
