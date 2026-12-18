{{--
    Sección "Staff" (003; diseños admin/11 y admin/M11). Arriba, el apartado de suplencias; abajo,
    la lista de cuentas. Cada historia agrega los botones de sus propias rutas, siempre con @can:
    la suplente ve la lista sin acciones (FR-013).
--}}
<x-layouts.app titulo="Staff">
    <div x-data="{ invitar: @js($abrirInvitar) }" data-abrir-invitar="{{ $abrirInvitar ? 'true' : 'false' }}">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-texto sm:text-3xl">Staff</h1>
                <p class="mt-1 text-sm text-texto-secundario sm:text-base">Personas que apoyan en los eventos. Solo ven datos de menores en los eventos asignados, mientras están en curso.</p>
            </div>
            @can('invitar', App\Models\User::class)
                <x-boton tipo="button" x-on:click="invitar = true" class="w-full shrink-0 sm:w-auto">
                    <x-icono nombre="correo" class="size-5" />
                    Invitar staff
                </x-boton>
            @endcan
        </div>

        @include('administracion.staff.partes.suplencias')

        @if ($cuentas->isEmpty())
            <x-estado-vacio
                icono="insignia"
                titulo="Todavía no hay staff"
                texto="Invita a las personas que apoyan en los eventos. Recibirán un correo para activar su cuenta."
                class="mt-6"
            >
                @can('invitar', App\Models\User::class)
                    <x-boton tipo="button" x-on:click="invitar = true">
                        <x-icono nombre="correo" class="size-5" />
                        Invitar staff
                    </x-boton>
                @endcan
            </x-estado-vacio>
        @else
            @include('administracion.staff.partes.lista')
        @endif

        @can('invitar', App\Models\User::class)
            @include('administracion.staff.partes.ventana-invitar')
        @endcan
    </div>
</x-layouts.app>
