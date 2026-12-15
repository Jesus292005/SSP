@props(['nombre', 'etiqueta' => null])

{{-- Ícono de Lucide (resources/views/components/iconos/). Decorativo salvo que reciba "etiqueta". --}}
<svg
    xmlns="http://www.w3.org/2000/svg"
    viewBox="0 0 24 24"
    fill="none"
    stroke="currentColor"
    stroke-width="2"
    stroke-linecap="round"
    stroke-linejoin="round"
    @if ($etiqueta)
        role="img"
        aria-label="{{ $etiqueta }}"
    @else
        aria-hidden="true"
        focusable="false"
    @endif
    {{ $attributes->merge(['class' => 'size-5 shrink-0']) }}
>
    @include('components.iconos.'.$nombre)
</svg>
