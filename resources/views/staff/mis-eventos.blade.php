{{--
    "Mis eventos" (007, historia 3; diseños staff/S01, MS01, S10 y MS10). "Entrar al evento" funciona
    desde la 009: aquí solo aparece deshabilitado en los que no comienzan (FR-037). Nunca muestra
    datos ni nombres de menores (FR-022).
--}}
<x-layouts.app titulo="Mis eventos">
    <h1 class="text-2xl font-bold text-texto sm:text-3xl">Mis eventos</h1>
    <p class="mt-1 text-sm text-texto-secundario sm:text-base">Solo ves los datos de los menores en los eventos que la administradora te asignó, y únicamente mientras están en curso.</p>

    @if ($eventos->isEmpty())
        <x-estado-vacio titulo="Aún no tienes eventos asignados" texto="Aquí aparecen los eventos a los que te asigne la administradora." class="mt-6" />
    @else
        <ul role="list" class="mt-6 grid gap-3">
            @foreach ($eventos as $evento)
                <li @class([
                    'flex flex-col gap-4 rounded-xl border bg-white p-4 sm:flex-row sm:items-center sm:p-5',
                    'border-exito' => $evento->estado === App\Enums\EstadoEvento::EnCurso,
                    'border-borde' => $evento->estado !== App\Enums\EstadoEvento::EnCurso,
                ]) data-evento="{{ $evento->id }}">
                    <div class="flex min-w-0 flex-1 gap-4">
                        <x-fecha-de-evento :fecha="$evento->fecha" :tono="$evento->estado === App\Enums\EstadoEvento::EnCurso ? 'fuerte' : 'gris'" />
                        <div class="min-w-0">
                            <div class="flex flex-col items-start gap-x-3 gap-y-1 sm:flex-row sm:flex-wrap sm:items-center">
                                <h2 class="font-semibold wrap-anywhere text-texto sm:text-lg">{{ $evento->nombre }}</h2>
                                @if ($evento->estado === App\Enums\EstadoEvento::InscripcionesAbiertas)
                                    <x-etiqueta-estado color="gris">Aún no comienza</x-etiqueta-estado>
                                @else
                                    <x-etiqueta-estado :color="$evento->estado->color()">{{ $evento->estado->etiqueta() }}</x-etiqueta-estado>
                                @endif
                            </div>
                            @if ($evento->estado !== App\Enums\EstadoEvento::Finalizado)
                                <p class="mt-1 text-sm wrap-anywhere text-texto-secundario">{{ $evento->horarioParaMostrar() }} · {{ $evento->lugarParaMostrar() }}</p>
                            @endif
                            @if ($evento->estado === App\Enums\EstadoEvento::InscripcionesAbiertas)
                                <p class="mt-1 flex gap-2 text-sm text-texto-secundario"><x-icono nombre="candado" class="mt-0.5 size-4" />Podrás ver la lista y los datos de los menores cuando la administradora comience el evento.</p>
                            @elseif ($evento->estado === App\Enums\EstadoEvento::Finalizado)
                                <p class="mt-1 flex gap-2 text-sm text-texto-secundario"><x-icono nombre="candado" class="mt-0.5 size-4" />Ya no tienes acceso a los datos de este evento.</p>
                            @endif
                        </div>
                    </div>
                    @if ($evento->estado === App\Enums\EstadoEvento::InscripcionesAbiertas)
                        <x-boton tipo="button" variante="secundario" deshabilitado class="w-full shrink-0 sm:w-auto">Entrar al evento</x-boton>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
</x-layouts.app>
