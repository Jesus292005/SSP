{{-- "Eventos › Evento del 30 de octubre" (diseño admin/06). $actual es la página en la que se está. --}}
<nav aria-label="Ruta de navegación" class="text-sm">
    <ol class="flex flex-wrap items-center gap-x-2">
        <li><a href="{{ route('administracion.eventos') }}" class="inline-flex min-h-11 items-center text-texto-secundario underline hover:text-texto">Eventos</a></li>
        @isset($evento)
            @if ($actual !== $evento->nombre)
                <li aria-hidden="true">›</li>
                <li class="min-w-0"><a href="{{ route('administracion.eventos.ver', $evento) }}" class="inline-flex min-h-11 items-center wrap-anywhere text-texto-secundario underline hover:text-texto">{{ $evento->nombre }}</a></li>
            @endif
        @endisset
        <li aria-hidden="true">›</li>
        <li aria-current="page" class="min-w-0 font-semibold wrap-anywhere text-texto">{{ $actual }}</li>
    </ol>
</nav>
