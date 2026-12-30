{{--
    Lista de eventos (diseño admin/04). Es una sola lista: en escritorio cada fila se acomoda en
    columnas bajo un encabezado, y en el celular es una tarjeta. Sin overflow-hidden, que recortaría el
    menú "···".
--}}
<div class="mt-6 rounded-xl border border-borde bg-white">
    <div class="hidden grid-cols-[3.5rem_minmax(0,1.7fr)_minmax(0,1.2fr)_minmax(0,1fr)_3.5rem_minmax(0,0.8fr)_8.5rem] gap-4 rounded-t-xl border-b border-borde bg-fondo px-6 py-3 text-xs font-semibold tracking-wide text-texto-secundario uppercase lg:grid" aria-hidden="true">
        <span>Fecha</span>
        <span>Evento</span>
        <span>Estado</span>
        <span>Cupo</span>
        <span>Espera</span>
        <span>Staff</span>
        <span class="text-right">Acciones</span>
    </div>

    <ul role="list" class="divide-y divide-borde">
        @foreach ($eventos as $evento)
            <li class="p-4 lg:px-6" data-evento="{{ $evento->id }}">
                <div class="grid grid-cols-[3.5rem_minmax(0,1fr)] gap-x-4 gap-y-3 lg:grid-cols-[3.5rem_minmax(0,1.7fr)_minmax(0,1.2fr)_minmax(0,1fr)_3.5rem_minmax(0,0.8fr)_8.5rem] lg:items-center">
                    <x-fecha-de-evento :fecha="$evento->fecha" :tono="$evento->estado->tono()" />
                    <div class="min-w-0">
                        <a href="{{ route('administracion.eventos.ver', $evento) }}" class="font-semibold wrap-anywhere text-texto hover:underline focus-visible:outline-2 focus-visible:outline-verde-fiad">{{ $evento->nombre }}</a>
                        <p class="text-sm wrap-anywhere text-texto-secundario">{{ $evento->lugarParaMostrar() }} · {{ $evento->horarioParaMostrar() }}</p>
                        <x-etiqueta-estado :color="$evento->estado->color()" class="mt-2 lg:hidden">{{ $evento->estado->etiqueta() }}</x-etiqueta-estado>
                    </div>
                    <div class="hidden lg:block">
                        <x-etiqueta-estado :color="$evento->estado->color()">{{ $evento->estado->etiqueta() }}</x-etiqueta-estado>
                    </div>
                    <dl class="col-span-2 grid grid-cols-3 gap-2 text-sm text-texto lg:contents">
                        <div>
                            <dt class="text-xs text-texto-secundario lg:sr-only">Cupo</dt>
                            <dd>
                                {{-- Los finalizados mostrarán cuántos asistieron cuando exista la 009. --}}
                                @if ($evento->estado === App\Enums\EstadoEvento::Finalizado)
                                    —
                                @else
                                    {{ $inscripciones[$evento->id]['confirmados'] }} / {{ $evento->cupo }}{{ $evento->estaLleno($inscripciones[$evento->id]['confirmados']) ? ' · Lleno' : '' }}
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs text-texto-secundario lg:sr-only">Espera</dt>
                            <dd>{{ in_array($evento->estado, [App\Enums\EstadoEvento::InscripcionesAbiertas, App\Enums\EstadoEvento::EnCurso], true) ? $inscripciones[$evento->id]['en_espera'] : '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-texto-secundario lg:sr-only">Staff</dt>
                            <dd>{{ $evento->staff_count ? trans_choice('{1} :count persona|[2,*] :count personas', $evento->staff_count) : 'Sin asignar' }}</dd>
                        </div>
                    </dl>
                    <div class="col-span-2 flex items-center gap-2 lg:col-span-1 lg:justify-end">
                        @if ($evento->estado === App\Enums\EstadoEvento::Borrador)
                            <x-boton :href="route('administracion.eventos.editar', $evento)" variante="secundario" class="flex-1 lg:flex-none">Editar</x-boton>
                        @else
                            <x-boton :href="route('administracion.eventos.ver', $evento)" variante="secundario" class="flex-1 lg:flex-none">{{ in_array($evento->estado, [App\Enums\EstadoEvento::InscripcionesAbiertas, App\Enums\EstadoEvento::EnCurso], true) ? 'Abrir' : 'Ver' }}</x-boton>
                        @endif
                        {{-- Finalizado y cancelado solo se ven: no llevan menú (FR-015). --}}
                        @can('asignarStaff', $evento)
                            <x-menu-de-acciones :id="'opciones-'.$evento->id" :etiqueta="'Más opciones de '.$evento->nombre">
                                @include('administracion.eventos.partes.opciones')
                            </x-menu-de-acciones>
                        @endcan
                    </div>
                </div>
                @include('administracion.eventos.partes.confirmaciones')
            </li>
        @endforeach
    </ul>
</div>
