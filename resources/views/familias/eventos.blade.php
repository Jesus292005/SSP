{{--
    "Eventos" de los padres (007, historia 2; diseños padres/P07 y MP07). "Ver y confirmar" y "Ver y
    apuntarme" llegan con la 008, e "Ir al día del evento", con la 009 (FR-037).
--}}
<x-layouts.app titulo="Eventos">
    <h1 class="text-2xl font-bold text-texto sm:text-3xl">Eventos</h1>
    <p class="mt-1 text-sm text-texto-secundario sm:text-base">Un evento al mes. Confirma la asistencia de tus hijos; si ya no hay lugar, quedan en lista de espera.</p>

    @forelse ($grupos as $titulo => $eventos)
        <section class="mt-6">
            <h2 class="text-sm font-semibold tracking-wide text-texto-secundario uppercase">{{ $titulo }}</h2>
            <ul role="list" class="mt-3 grid gap-3">
                @foreach ($eventos as $evento)
                    @php($confirmados = $inscripciones[$evento->id]['confirmados'])
                    @php($enCurso = $evento->estado === App\Enums\EstadoEvento::EnCurso)
                    @php($lleno = ! $enCurso && $evento->estaLleno($confirmados))
                    <li @class(['flex gap-4 rounded-xl border bg-white p-4 sm:p-5', 'border-exito' => $enCurso, 'border-borde' => ! $enCurso]) data-evento="{{ $evento->id }}">
                        <x-fecha-de-evento :fecha="$evento->fecha" :tono="$lleno ? 'gris' : $evento->estado->tono()" />
                        <div class="min-w-0">
                            <div class="flex flex-col items-start gap-x-3 gap-y-1 sm:flex-row sm:flex-wrap sm:items-center">
                                <h3 class="font-semibold wrap-anywhere text-texto sm:text-lg">{{ $evento->nombre }}</h3>
                                @if ($lleno)
                                    <x-etiqueta-estado color="ambar">Lleno · lista de espera</x-etiqueta-estado>
                                @else
                                    <x-etiqueta-estado :color="$evento->estado->color()">{{ $evento->estado->etiqueta() }}</x-etiqueta-estado>
                                @endif
                            </div>
                            <p class="mt-1 text-sm wrap-anywhere text-texto-secundario">{{ $evento->horarioParaMostrar() }} · {{ $evento->lugarParaMostrar() }}@unless ($enCurso) · {{ trans_choice('{1} :count lugar disponible|[0,*] :count lugares disponibles', $evento->lugaresDisponibles($confirmados)) }}@endunless</p>
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    @empty
        <x-estado-vacio titulo="No hay eventos por ahora" texto="Cuando se publique el próximo, aparecerá aquí y te avisaremos por correo si tienes los avisos activados." class="mt-6" />
    @endforelse
</x-layouts.app>
