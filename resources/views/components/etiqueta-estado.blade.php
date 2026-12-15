@props(['color' => 'gris'])

{{-- Píldora de estado (FR-024). Cada funcionalidad decide qué color usa para su estado. --}}
<span {{ $attributes->class([
    'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold whitespace-nowrap',
    'bg-exito-suave text-exito-oscuro' => $color === 'verde',
    'bg-advertencia-suave text-advertencia-oscuro' => $color === 'ambar',
    'bg-error-suave text-error-oscuro' => $color === 'rojo',
    'bg-informativo-suave text-informativo-oscuro' => $color === 'azul',
    'bg-neutro-suave text-neutro-oscuro' => $color === 'gris',
]) }}>{{ $slot }}</span>
