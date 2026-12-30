{{--
    Lista de cuentas de staff (003, historia 2; diseños admin/11 y admin/M11). Es una sola lista:
    en escritorio cada fila se acomoda en columnas bajo un encabezado, y en el celular es una
    tarjeta. Así los formularios de cada fila no se repiten. "Eventos asignados" son los que no han terminado
    ni se cancelaron (007, FR-023).
--}}
<div class="mt-6 overflow-hidden rounded-xl border border-borde bg-white">
    <div class="hidden grid-cols-[minmax(0,1.3fr)_minmax(0,1.3fr)_minmax(0,1.4fr)_minmax(0,0.8fr)_minmax(0,1.5fr)] gap-4 border-b border-borde bg-fondo px-6 py-3 text-xs font-semibold tracking-wide text-texto-secundario uppercase xl:grid" aria-hidden="true">
        <span>Nombre</span>
        <span>Correo</span>
        <span>Cuenta</span>
        <span>Eventos asignados</span>
        <span class="text-right">Acciones</span>
    </div>

    <ul role="list" class="divide-y divide-borde">
        @foreach ($cuentas as $cuenta)
            <li class="grid gap-3 p-4 xl:grid-cols-[minmax(0,1.3fr)_minmax(0,1.3fr)_minmax(0,1.4fr)_minmax(0,0.8fr)_minmax(0,1.5fr)] xl:items-center xl:gap-4 xl:px-6" data-cuenta="{{ $cuenta->id }}">
                <div class="flex min-w-0 items-center gap-3">
                    <x-avatar :usuario="$cuenta" />
                    <div class="min-w-0">
                        <p class="font-semibold text-texto">{{ $cuenta->nombreCompleto() }}</p>
                        <p class="truncate text-sm text-texto-secundario xl:hidden">{{ $cuenta->email }}</p>
                    </div>
                </div>
                <p class="hidden truncate text-sm text-texto xl:block">{{ $cuenta->email }}</p>
                <div class="flex flex-col items-start gap-1">
                    @if ($cuenta->estado_staff)
                        <x-etiqueta-estado :color="$cuenta->estado_staff->color()">{{ $cuenta->estado_staff->etiqueta() }}</x-etiqueta-estado>
                    @endif
                    <p class="text-sm text-texto-secundario">{{ $cuenta->fechaDeEstadoParaMostrar() }}</p>
                </div>
                <p class="text-sm text-texto">
                    <span class="text-texto-secundario xl:sr-only">Eventos asignados:</span>
                    {{ $cuenta->eventosAsignados->map->fechaCorta()->implode(' · ') ?: '—' }}
                </p>
                {{-- Todas las acciones son de la administradora: la suplente ve la fila sin botones (FR-013). --}}
                @can('invitar', App\Models\User::class)
                    <div class="grid grid-cols-2 gap-2 xl:flex xl:flex-wrap xl:justify-end">
                        @include('administracion.staff.partes.acciones-de-la-fila')
                    </div>
                @endcan
            </li>
        @endforeach
    </ul>
</div>

@can('invitar', App\Models\User::class)
    <p class="mt-4 text-sm text-texto-secundario">En “Editar” también puedes enviar un correo para restablecer la contraseña.</p>
@endcan

