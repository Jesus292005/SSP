@props(['icono' => 'calendario', 'titulo', 'texto' => null, 'accionTexto' => null, 'accionHref' => null])

{{--
    Estado vacío (FR-028): ícono en un círculo, título, texto y una acción opcional. La acción es
    un enlace (accion-texto y accion-href) o, desde la 003, lo que vaya en el slot (por ejemplo, un
    botón que abre una ventana).
--}}
<div data-componente="estado-vacio" {{ $attributes->class('flex flex-col items-center rounded-2xl border border-borde bg-white px-6 py-10 text-center') }}>
    <span class="flex size-14 items-center justify-center rounded-full bg-neutro-suave text-texto-secundario">
        <x-icono :nombre="$icono" class="size-6" />
    </span>
    <h2 class="mt-4 text-lg font-semibold text-texto">{{ $titulo }}</h2>
    @if ($texto)
        <p class="mt-2 max-w-md text-sm text-texto-secundario">{{ $texto }}</p>
    @endif
    @if ($accionTexto && $accionHref)
        <x-boton :href="$accionHref" class="mt-6">{{ $accionTexto }}</x-boton>
    @endif
    @if ($slot->isNotEmpty())
        <div class="mt-6">{{ $slot }}</div>
    @endif
</div>
