{{--
    Detalle del evento (007, FR-016; diseño admin/06). La 008 agrega aquí la lista de espera, la 009
    las llegadas, la 011 los avisos a las familias y la 012 los códigos QR.
--}}
<x-layouts.app :titulo="$evento->nombre">
    @include('administracion.eventos.partes.ruta-de-regreso', ['actual' => $evento->nombre])

    <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="text-2xl font-bold wrap-anywhere text-texto sm:text-3xl">{{ $evento->nombre }}</h1>
                <x-etiqueta-estado :color="$evento->estado->color()">{{ $evento->estado->etiqueta() }}</x-etiqueta-estado>
            </div>
            <ul role="list" class="mt-2 flex flex-wrap gap-x-6 gap-y-1 text-sm text-texto-secundario sm:text-base">
                <li>{{ $evento->fechaParaMostrar() }}</li>
                <li>{{ $evento->horarioParaMostrar() }}</li>
                <li class="wrap-anywhere">{{ $evento->lugarParaMostrar() }}</li>
                <li>Cupo: {{ $evento->cupo }}</li>
            </ul>
        </div>
        <div class="flex shrink-0 flex-col gap-2 sm:flex-row sm:flex-wrap lg:justify-end">
            @can('abrirInscripciones', $evento)
                <x-boton tipo="button" x-data x-on:click="$dispatch('abrir-confirmacion', 'abrir-{{ $evento->id }}')">Abrir inscripciones</x-boton>
            @endcan
            @can('editar', $evento)
                <x-boton :href="route('administracion.eventos.editar', $evento)" variante="secundario">Editar</x-boton>
            @endcan
            @can('cancelar', $evento)
                <x-boton :href="route('administracion.eventos.cancelar', $evento)" variante="secundario" class="text-error-oscuro!">Cancelar evento</x-boton>
            @endcan
            @can('eliminar', $evento)
                <x-boton tipo="button" variante="secundario" class="text-error-oscuro!" x-data x-on:click="$dispatch('abrir-confirmacion', 'eliminar-{{ $evento->id }}')">Eliminar</x-boton>
            @endcan
        </div>
    </div>
    @include('administracion.eventos.partes.confirmaciones')

    @if ($evento->estado === App\Enums\EstadoEvento::Cancelado)
        <section aria-labelledby="titulo-cancelacion" class="mt-6 rounded-xl bg-error-suave p-5 text-sm text-error-oscuro">
            <h2 id="titulo-cancelacion" class="font-semibold">Este evento se canceló</h2>
            <p class="mt-1 wrap-anywhere whitespace-pre-line">{{ $evento->mensaje_cancelacion ?? 'No se escribió un mensaje para las familias.' }}</p>
        </section>
    @endif

    <dl class="mt-6 grid max-w-md grid-cols-2 gap-3">
        <div class="rounded-xl border border-borde bg-white p-4">
            <dt class="text-sm text-texto-secundario">Confirmados</dt>
            <dd class="mt-1 text-2xl font-bold text-texto">{{ $confirmados }}<span class="text-base font-normal text-texto-secundario">/{{ $evento->cupo }}</span>
                @if ($evento->estaLleno($confirmados))
                    <span class="text-sm font-semibold text-advertencia-oscuro">Lleno</span>
                @endif
            </dd>
        </div>
        <div class="rounded-xl border border-borde bg-white p-4">
            <dt class="text-sm text-texto-secundario">Lista de espera</dt>
            <dd class="mt-1 text-2xl font-bold text-texto">{{ $en_espera }}</dd>
        </div>
    </dl>

    <div class="mt-4 grid items-start gap-4 lg:grid-cols-2">
        <section aria-labelledby="titulo-staff" class="rounded-xl border border-borde bg-white p-5">
            <div class="flex items-center justify-between gap-3">
                <h2 id="titulo-staff" class="font-semibold text-texto">Staff asignado</h2>
                @can('asignarStaff', $evento)
                    <a href="{{ route('administracion.eventos.staff', $evento) }}" class="inline-flex min-h-11 items-center text-sm font-semibold text-verde-fiad underline">Asignar staff</a>
                @endcan
            </div>
            @if ($evento->staff->isEmpty())
                <p class="mt-2 text-sm text-texto-secundario">Sin asignar.</p>
            @else
                <ul role="list" class="mt-3 flex flex-wrap gap-2">
                    @foreach ($evento->staff as $cuenta)
                        <li class="flex max-w-full items-center gap-2 rounded-full bg-neutro-suave py-1 pr-3 pl-1 text-sm">
                            <x-avatar :usuario="$cuenta" tamano="chico" />
                            <span class="min-w-0 truncate">{{ $cuenta->nombreCompleto() }}</span>
                        </li>
                    @endforeach
                </ul>
                {{-- En un evento terminado o cancelado ya no pueden verlos. --}}
                @can('asignarStaff', $evento)
                    <p class="mt-3 text-sm text-texto-secundario">Pueden ver los datos de los menores mientras el evento esté en curso.</p>
                @endcan
            @endif
        </section>

        <section aria-labelledby="titulo-actividades" class="rounded-xl border border-borde bg-white p-5">
            <h2 id="titulo-actividades" class="font-semibold text-texto">Temática y actividades</h2>
            <p class="mt-2 text-sm wrap-anywhere whitespace-pre-line text-texto-secundario">{{ $evento->tematica ?? 'Por definir.' }}</p>
            <h2 class="mt-5 font-semibold text-texto">Qué llevar</h2>
            <p class="mt-2 text-sm wrap-anywhere whitespace-pre-line text-texto-secundario">{{ $evento->que_llevar ?? 'Por definir.' }}</p>
        </section>
    </div>
</x-layouts.app>
