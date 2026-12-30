{{-- "Asignar staff" (007, historia 3). Sin diseño propio: usa las casillas del formulario del evento. --}}
<x-layouts.app titulo="Asignar staff">
    @include('administracion.eventos.partes.ruta-de-regreso', ['actual' => 'Asignar staff'])

    <h1 class="text-2xl font-bold text-texto sm:text-3xl">Asignar staff</h1>
    <p class="mt-1 text-sm text-texto-secundario sm:text-base">
        {{ $evento->estado === App\Enums\EstadoEvento::Borrador
            ? 'El evento está en borrador: sabrán que las asignaste cuando abras las inscripciones.'
            : 'A quien agregues le avisaremos por correo. A quien quites, no.' }}
    </p>

    <form method="POST" action="{{ route('administracion.eventos.staff.guardar', $evento) }}" class="mt-6 max-w-3xl rounded-xl border border-borde bg-white">
        @csrf
        @method('PUT')
        <div class="p-5 sm:p-6">
            <x-casillas-de-staff :staff="$staff" :asignadas="$asignadas" />
        </div>
        <div class="flex flex-col gap-2 border-t border-borde p-5 sm:flex-row-reverse sm:px-6 sm:py-4">
            <x-boton>Guardar</x-boton>
            <x-boton :href="route('administracion.eventos.ver', $evento)" variante="secundario">Cancelar</x-boton>
        </div>
    </form>
</x-layouts.app>
