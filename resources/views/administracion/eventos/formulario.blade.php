{{--
    "Crear evento" y "Editar evento" (007, historias 1, 2 y 4; diseños admin/05, 05b, M05 y M05b). Son
    páginas y no ventanas, y llevan además "Qué llevar" (FR-037). $evento es nulo al crear.
--}}
<x-layouts.app :titulo="$evento ? 'Editar evento' : 'Crear evento'">
    @include('administracion.eventos.partes.ruta-de-regreso', ['actual' => $evento ? 'Editar evento' : 'Crear evento'])

    <h1 class="text-2xl font-bold text-texto sm:text-3xl">{{ $evento ? 'Editar evento' : 'Crear evento' }}</h1>
    @if ($evento === null)
        <p class="mt-1 text-sm text-texto-secundario sm:text-base">Solo necesitas la fecha y el cupo. Lo demás puede esperar hasta abrir las inscripciones.</p>
    @elseif ($evento->estado === App\Enums\EstadoEvento::InscripcionesAbiertas)
        <p class="mt-1 text-sm text-texto-secundario sm:text-base">Si cambias la fecha, el horario o el lugar, avisaremos por correo a las familias inscritas y al staff asignado.</p>
    @endif

    <form method="POST" action="{{ $evento ? route('administracion.eventos.actualizar', $evento) : route('administracion.eventos.guardar') }}" class="mt-6 max-w-3xl rounded-xl border border-borde bg-white" novalidate>
        @csrf
        @if ($evento)
            @method('PUT')
        @endif

        <div class="grid gap-5 p-5 sm:grid-cols-6 sm:p-6">
            <x-campo nombre="nombre" etiqueta="Nombre del evento" :valor="$evento?->nombre" ejemplo="Ej. Evento del 27 de noviembre" ayuda="Si lo dejas vacío, usaremos la fecha." autocompletar="off" class="sm:col-span-6" />
            <x-campo nombre="tematica" etiqueta="Temática y actividades" tipo="textarea" :valor="$evento?->tematica" ejemplo="Describe la temática y las actividades que harán los niños." class="sm:col-span-6" />
            <x-campo nombre="que_llevar" etiqueta="Qué llevar" tipo="textarea" :valor="$evento?->que_llevar" ejemplo="Ej. Agua, gorra y ropa cómoda." class="sm:col-span-6" />
            <x-campo nombre="fecha" etiqueta="Fecha" tipo="date" :valor="$evento?->fecha->format('Y-m-d')" requerido class="sm:col-span-2" />
            <x-campo nombre="hora_inicio" etiqueta="Hora de inicio" tipo="time" :valor="$evento?->hora_inicio" class="sm:col-span-2" />
            <x-campo nombre="hora_fin" etiqueta="Hora de fin" tipo="time" :valor="$evento?->hora_fin" class="sm:col-span-2" />
            <x-campo nombre="lugar" etiqueta="Lugar" :valor="$evento?->lugar" ejemplo="Ej. E40 Sala A" autocompletar="off" class="sm:col-span-4" />
            <x-campo nombre="cupo" etiqueta="Cupo" tipo="number" :valor="$evento?->cupo" ejemplo="Ej. 25" requerido class="sm:col-span-2" />

            <x-casillas-de-staff :staff="$staff" :asignadas="$asignadas" class="sm:col-span-6" />

            @if ($evento?->estado !== App\Enums\EstadoEvento::InscripcionesAbiertas)
                <label class="flex items-start gap-3 rounded-lg bg-fondo p-4 has-focus-visible:outline-2 has-focus-visible:outline-verde-fiad sm:col-span-6">
                    <input type="checkbox" name="abrir" value="1" @checked(old('abrir')) class="mt-0.5 size-5 shrink-0 rounded border-borde accent-verde-fiad">
                    <span class="text-sm">
                        <span class="font-semibold text-texto">Abrir inscripciones al guardar</span>
                        <span class="block text-texto-secundario">Los padres podrán ver el evento y confirmar asistencia. Se les avisará por correo.</span>
                    </span>
                </label>
            @endif
        </div>

        <div class="flex flex-col gap-2 border-t border-borde p-5 sm:flex-row-reverse sm:px-6 sm:py-4">
            <x-boton>{{ $evento ? 'Guardar cambios' : 'Guardar evento' }}</x-boton>
            <x-boton :href="$evento ? route('administracion.eventos.ver', $evento) : route('administracion.eventos')" variante="secundario">Cancelar</x-boton>
        </div>
    </form>
</x-layouts.app>
