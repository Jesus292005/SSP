{{-- Filtros de la auditoría (016, FR-011 a FR-014). Con GET: "atrás", recargar y las páginas los conservan. --}}
<form method="GET" action="{{ route('administracion.auditoria') }}" class="mt-6 rounded-xl border border-borde bg-white p-4 xl:px-6">
    @isset ($filtros['elemento'], $filtros['elemento_id'])
        <input type="hidden" name="elemento" value="{{ $filtros['elemento'] }}">
        <input type="hidden" name="elemento_id" value="{{ $filtros['elemento_id'] }}">
    @endisset
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-seleccion nombre="persona" etiqueta="Persona" :opciones="$personas" :valor="$filtros['persona'] ?? null" vacia="Todas" />
        <x-seleccion nombre="accion" etiqueta="Acción" :opciones="$acciones" :valor="$filtros['accion'] ?? null" vacia="Todas" />
        <x-campo nombre="desde" etiqueta="Desde" tipo="date" :valor="$filtros['desde'] ?? null" />
        <x-campo nombre="hasta" etiqueta="Hasta" tipo="date" :valor="$filtros['hasta'] ?? null" />
    </div>
    <div class="mt-4 flex flex-col gap-2 sm:flex-row">
        <x-boton tipo="submit">Filtrar</x-boton>
        @if ($filtros !== [])
            <x-boton :href="route('administracion.auditoria')" variante="secundario">Quitar filtros</x-boton>
        @endif
    </div>
</form>
