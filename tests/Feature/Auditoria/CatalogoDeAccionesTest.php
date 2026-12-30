<?php

use App\Enums\AccionAuditada;
use App\Enums\ElementoAuditado;
use App\Enums\MotivoDeRechazoConGoogle;
use App\Models\Evento;
use Illuminate\Support\Facades\File;

// Ninguna acción se queda sin nombre en español (016, SC-004; research §1). Si esta prueba falla, agrega
// la acción a App\Enums\AccionAuditada.

/**
 * Textos con forma de acción que no lo son, en archivos que registran en la auditoría.
 */
const TEXTOS_QUE_NO_SON_ACCIONES = ['eventos.id', 'users.id', 'staff.activar'];

it('conoce todas las acciones que registra el código', function () {
    $encontradas = collect(File::allFiles(app_path()))
        ->map(fn (SplFileInfo $archivo): string => File::get($archivo->getPathname()))
        ->filter(fn (string $codigo): bool => str_contains($codigo, 'RegistrarEnAuditoria') && ! str_contains($codigo, 'class RegistrarEnAuditoria'))
        ->flatMap(function (string $codigo): array {
            preg_match_all("/'([a-z_]+\.[a-z_]+)'/", $codigo, $coincidencias);

            return $coincidencias[1];
        })
        ->unique()
        ->diff(TEXTOS_QUE_NO_SON_ACCIONES);

    expect($encontradas->count())->toBeGreaterThan(25)
        ->and($encontradas->reject(fn (string $accion): bool => AccionAuditada::tryFrom($accion) !== null)->values()->all())->toBe([]);
});

it('coincide con el catálogo del manual técnico', function () {
    preg_match_all('/^\| `([a-z_]+\.[a-z_]+)`/m', File::get(base_path('docs/manual-tecnico/auditoria.md')), $documentadas);

    expect(array_values(array_unique($documentadas[1])))
        ->toEqualCanonicalizing(array_column(AccionAuditada::cases(), 'value'));
});

it('tiene el nombre de los campos de los eventos y de los motivos de rechazo de Google que se registran', function () {
    $campos = array_keys((new Evento(['nombre' => 'x', 'fecha' => '2026-11-27', 'cupo' => 1]))->datosParaAuditar());

    expect(array_diff($campos, array_keys(trans('auditoria.campos'))))->toBe([])
        ->and(trans('auditoria.valores.motivo'))->toHaveKeys([
            MotivoDeRechazoConGoogle::CuentaDesactivada->value,
            MotivoDeRechazoConGoogle::InvitacionSinAceptar->value,
            MotivoDeRechazoConGoogle::SinCuenta->value,
            MotivoDeRechazoConGoogle::OtraCuentaDeGoogle->value,
        ])
        ->and(array_column(ElementoAuditado::cases(), 'value'))->toContain('User', 'Evento', 'Suplencia');
});
