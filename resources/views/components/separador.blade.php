{{-- Línea con un texto al centro, entre dos formas de hacer lo mismo ("o"). --}}
<div {{ $attributes->class('flex items-center gap-3 text-sm text-texto-secundario') }}>
    <span class="h-px flex-1 bg-borde" aria-hidden="true"></span>
    <span>{{ $slot }}</span>
    <span class="h-px flex-1 bg-borde" aria-hidden="true"></span>
</div>
