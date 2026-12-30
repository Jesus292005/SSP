{{--
    "Auditoría" (016): registros del más reciente al más antiguo, solo de lectura. Sin diseño: usa los
    componentes y el estilo de las listas de "Eventos" y "Staff" (FR-021).
--}}
<x-layouts.app titulo="Auditoría">
    <h1 class="text-2xl font-bold text-texto sm:text-3xl">Auditoría</h1>
    <p class="mt-1 text-sm text-texto-secundario sm:text-base">Quién hizo qué en el sistema y cuándo. Estos registros no se pueden cambiar ni borrar.</p>

    @include('administracion.auditoria.partes.filtros')

    @if ($elemento !== null)
        <h2 class="mt-6 text-lg font-semibold wrap-anywhere text-texto">Todo lo de: {{ $elemento }}</h2>
    @endif

    @if ($registros === [])
        @if ($filtros === [] && $pagina->total() === 0)
            <x-estado-vacio icono="documento" titulo="Todavía no hay registros" texto="Aquí aparecerá lo que hagan las personas en el sistema." class="mt-6" />
        @else
            <x-estado-vacio
                icono="documento"
                titulo="No hay registros con estos filtros"
                texto="Prueba con otras fechas, otra persona u otra acción."
                accion-texto="Quitar filtros"
                :accion-href="route('administracion.auditoria')"
                class="mt-6"
            />
        @endif
    @else
        <p class="mt-6 text-sm text-texto-secundario">{{ trans_choice('{1} 1 registro|[2,*] :total registros', $pagina->total(), ['total' => number_format($pagina->total())]) }}</p>
        @include('administracion.auditoria.partes.lista')
        @include('administracion.auditoria.partes.paginas')
    @endif
</x-layouts.app>
