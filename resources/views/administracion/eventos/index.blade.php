{{--
    "Eventos" de la administradora y la suplente (007, historia 1; diseños admin/04, 04b y 04c). El
    diseño no tiene versión móvil: cada fila se vuelve una tarjeta, como en "Staff" (FR-037).
--}}
<x-layouts.app titulo="Eventos">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-texto sm:text-3xl">Eventos</h1>
            <p class="mt-1 text-sm text-texto-secundario sm:text-base">Un evento por mes, en día de consejo técnico.</p>
        </div>
        <x-boton :href="route('administracion.eventos.crear')" class="w-full shrink-0 sm:w-auto">
            <x-icono nombre="mas" class="size-5" />
            Crear evento
        </x-boton>
    </div>

    <nav aria-label="Filtros de eventos" class="mt-6 flex flex-wrap gap-2">
        @foreach ($filtros as $clave => $filtro)
            <a
                href="{{ route('administracion.eventos', ['filtro' => $clave]) }}"
                @if ($clave === $filtroActual) aria-current="true" @endif
                @class([
                    'inline-flex min-h-11 items-center rounded-full border px-4 text-sm font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-verde-fiad',
                    'border-verde-fiad bg-verde-fiad text-white' => $clave === $filtroActual,
                    'border-borde bg-white text-texto hover:bg-fondo' => $clave !== $filtroActual,
                ])
            >{{ $filtro['texto'] }} ({{ $filtro['total'] }})</a>
        @endforeach
    </nav>

    @if ($filtros['todos']['total'] === 0)
        <x-estado-vacio
            titulo="Todavía no hay eventos"
            texto="Crea el primero con lo que ya sepas. Queda en borrador y los padres no lo ven hasta que abras las inscripciones."
            accion-texto="Crear evento"
            :accion-href="route('administracion.eventos.crear')"
            class="mt-6"
        />
    @elseif ($eventos->isEmpty())
        <x-estado-vacio titulo="No hay eventos en este filtro" texto="Elige otro filtro para ver los demás." class="mt-6" />
    @else
        @include('administracion.eventos.partes.lista')

        <p class="mt-4 flex gap-3 rounded-lg bg-informativo-suave p-4 text-sm text-informativo-oscuro">
            <x-icono nombre="info" class="mt-0.5 size-5 shrink-0" />
            <span>Un evento en borrador no es visible para los padres ni para el staff hasta que abras las inscripciones.</span>
        </p>
    @endif
</x-layouts.app>
