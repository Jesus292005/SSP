<?php

use App\Enums\TipoAviso;

it('tiene exactamente cuatro tipos de aviso con sus valores', function () {
    expect(TipoAviso::cases())->toHaveCount(4)
        ->and(array_map(fn (TipoAviso $tipo) => $tipo->value, TipoAviso::cases()))
        ->toBe(['exito', 'error', 'advertencia', 'informativo']);
});

it('da el ícono, las clases del círculo y el borde de cada tipo', function (TipoAviso $tipo, string $icono, string $color, string $borde) {
    expect($tipo->icono())->toBe($icono)
        ->and($tipo->clases())->toBe("bg-{$color}-suave text-{$color}-oscuro")
        ->and($tipo->borde())->toBe($borde);
})->with([
    'éxito' => [TipoAviso::Exito, 'palomita', 'exito', 'border-borde'],
    'error' => [TipoAviso::Error, 'cerrar', 'error', 'border-error-suave'],
    'advertencia' => [TipoAviso::Advertencia, 'alerta', 'advertencia', 'border-advertencia'],
    'informativo' => [TipoAviso::Informativo, 'info', 'informativo', 'border-borde'],
]);
