<?php

use App\Enums\TipoAviso;

it('tiene exactamente cuatro tipos de aviso con sus valores', function () {
    expect(TipoAviso::cases())->toHaveCount(4)
        ->and(array_map(fn (TipoAviso $tipo) => $tipo->value, TipoAviso::cases()))
        ->toBe(['exito', 'error', 'advertencia', 'informativo']);
});

it('da el ícono y las clases de color de cada tipo', function (TipoAviso $tipo, string $icono, string $color) {
    expect($tipo->icono())->toBe($icono)
        ->and($tipo->clases())->toContain("border-{$color}")
        ->toContain("bg-{$color}-suave")
        ->toContain("text-{$color}-oscuro");
})->with([
    'éxito' => [TipoAviso::Exito, 'palomita', 'exito'],
    'error' => [TipoAviso::Error, 'cerrar', 'error'],
    'advertencia' => [TipoAviso::Advertencia, 'alerta', 'advertencia'],
    'informativo' => [TipoAviso::Informativo, 'info', 'informativo'],
]);
