@props([
    'variante' => 'principal',
    'tipo' => 'submit',
    'href' => null,
    'deshabilitado' => false,
    'anchoCompleto' => false,
])

@php
    // Solo presentación: clases según la variante del diseño (admin/14_Avisos-y-confirmaciones.png).
    $clases = [
        'inline-flex min-h-11 items-center justify-center gap-2 rounded-lg px-4 text-sm font-semibold transition-colors',
        'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-verde-fiad',
        'w-full' => $anchoCompleto,
        'bg-verde-fiad text-white hover:bg-verde-fiad-activo' => $variante === 'principal',
        'border border-borde bg-white text-texto hover:bg-fondo' => $variante === 'secundario',
        'bg-error text-white hover:bg-error-oscuro focus-visible:outline-error' => $variante === 'destructivo',
        'cursor-not-allowed opacity-50' => $deshabilitado,
    ];
@endphp

@if ($href !== null)
    <a
        @if ($deshabilitado)
            aria-disabled="true"
            tabindex="-1"
        @else
            href="{{ $href }}"
        @endif
        {{ $attributes->class($clases) }}
    >{{ $slot }}</a>
@else
    <button type="{{ $tipo }}" @disabled($deshabilitado) {{ $attributes->class($clases) }}>{{ $slot }}</button>
@endif
