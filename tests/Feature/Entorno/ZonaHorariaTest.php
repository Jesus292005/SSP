<?php

use App\Acciones\RegistrarEnAuditoria;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

// FR-035a y research §8: la aplicación trabaja en America/Tijuana y guarda la hora local
// tal como la envía, sin convertir a UTC.

it('usa la zona horaria America/Tijuana', function () {
    expect(config('app.timezone'))->toBe('America/Tijuana')
        ->and(date_default_timezone_get())->toBe('America/Tijuana');
});

it('guarda en la base la misma hora local que envía la aplicación', function () {
    $this->travelTo(CarbonImmutable::parse('2026-07-15 18:40:05', 'America/Tijuana'));
    $usuario = User::factory()->administradora()->create();

    $registro = app(RegistrarEnAuditoria::class)->ejecutar('cuenta.editada', $usuario, [], $usuario);

    $fila = DB::selectOne('select created_at from registros_auditoria where id = ?', [$registro->id]);
    expect($fila->created_at)->toBe('2026-07-15 18:40:05');
});

it('no usa valores por defecto de la base para fechas en migraciones nuevas', function () {
    $conUseCurrent = collect(glob(database_path('migrations/*.php')))
        ->filter(fn (string $ruta): bool => str_contains((string) file_get_contents($ruta), 'useCurrent'))
        ->map(fn (string $ruta): string => basename($ruta))
        ->values()
        ->all();

    // Las dos que ya existían: Laravel y Eloquent siempre envían esas fechas (research §8).
    expect($conUseCurrent)->toBe([
        '0001_01_01_000002_create_jobs_table.php',
        '2026_12_15_000000_crear_registros_auditoria_table.php',
    ]);
});
