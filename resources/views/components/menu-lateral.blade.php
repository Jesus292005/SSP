{{-- Contenido del menú lateral (FR-016). Diseños: admin/M03b, padres/MP04b, staff/MS01b y staff/S10. --}}
<div class="flex h-full flex-col">
    <div class="px-6 pt-6">
        <x-logotipos />
        <p class="mt-4 text-sm leading-tight font-bold text-white">Explorando, creando e innovando</p>
        <p class="mt-0.5 text-xs text-menu-texto-tenue">{{ $usuario->rolEfectivo()->subtituloMenu() }}</p>
    </div>

    <nav aria-labelledby="titulo-menu" class="mt-8 flex-1 overflow-y-auto px-4">
        <h2 id="titulo-menu" class="px-3 text-xs font-medium tracking-wider text-menu-texto-tenue uppercase">Menú</h2>
        <ul class="mt-2 space-y-1">
            @foreach ($opciones as $opcion)
                <li>
                    <a
                        href="{{ $opcion['url'] }}"
                        data-opcion-menu
                        @if ($opcion['actual']) aria-current="page" @endif
                        @class([
                            'flex min-h-11 items-center gap-3 rounded-lg px-3 text-[15px] text-white transition-colors',
                            'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white',
                            'bg-verde-fiad-activo font-semibold' => $opcion['actual'],
                            'hover:bg-white/10' => ! $opcion['actual'],
                        ])
                    >
                        <x-icono :nombre="$opcion['icono']" />
                        <span class="flex-1">{{ $opcion['texto'] }}</span>
                        @if ($opcion['indicador'])
                            <span class="size-2 rounded-full bg-verde-fiad-suave" aria-hidden="true"></span>
                            <span class="sr-only">(tiene novedades)</span>
                        @endif
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>

    <div class="mx-4 mb-4 border-t border-white/15 pt-4">
        <div class="flex items-center gap-3 px-2">
            <x-avatar :usuario="$usuario" />
            <div class="min-w-0">
                <p class="truncate text-sm font-semibold text-white">{{ $usuario->nombreCompleto() }}</p>
                <p class="truncate text-xs text-menu-texto-tenue">{{ $usuario->rolEfectivo()->descripcion() }}</p>
            </div>
        </div>
        <form method="POST" action="{{ route('cerrar-sesion') }}" class="mt-3">
            @csrf
            <button
                type="submit"
                class="flex min-h-11 w-full items-center gap-3 rounded-lg px-3 text-[15px] text-white transition-colors hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white"
            >
                <x-icono nombre="salir" />
                Cerrar sesión
            </button>
        </form>
    </div>
</div>
