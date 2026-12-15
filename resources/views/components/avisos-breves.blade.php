{{--
    Contenedor de avisos breves (FR-025, FR-055). Arriba en el celular y arriba a la derecha
    en escritorio. aria-live="polite": los lectores de pantalla los anuncian sin mover el foco.
--}}
<div
    data-contenedor-avisos
    aria-live="polite"
    x-data="{ nuevos: [], siguiente: 0, estilos: @js($estilosPorTipo()) }"
    x-on:aviso.window="nuevos.push({ ...$event.detail, id: siguiente++ })"
    class="pointer-events-none fixed inset-x-4 top-4 z-[80] flex flex-col gap-3 sm:inset-x-auto sm:top-6 sm:right-6 sm:w-96"
>
    @foreach ($lista as $aviso)
        <div
            role="status"
            data-tipo="{{ $aviso['tipo']->value }}"
            data-duracion="{{ $duracion }}"
            x-data="{ visible: true }"
            x-init="setTimeout(() => visible = false, {{ $duracion }})"
            x-show="visible"
            x-transition.opacity.duration.300ms
            @class(['pointer-events-auto flex items-start gap-3 rounded-xl border bg-white p-4 shadow-md', $aviso['tipo']->borde()])
        >
            <span @class(['flex size-7 shrink-0 items-center justify-center rounded-full', $aviso['tipo']->clases()])>
                <x-icono :nombre="$aviso['tipo']->icono()" class="size-4" />
            </span>
            <div class="min-w-0">
                <p class="text-sm font-semibold text-texto">{{ $aviso['titulo'] }}</p>
                @if ($aviso['texto'] !== '')
                    <p class="mt-0.5 text-sm text-texto-secundario">{{ $aviso['texto'] }}</p>
                @endif
            </div>
        </div>
    @endforeach

    {{-- Avisos lanzados desde el navegador: $dispatch('aviso', { tipo, titulo, texto }). --}}
    <template x-for="aviso in nuevos" :key="aviso.id">
        <div
            role="status"
            x-bind:data-tipo="aviso.tipo"
            data-duracion="{{ $duracion }}"
            x-data="{ visible: true }"
            x-init="setTimeout(() => visible = false, {{ $duracion }})"
            x-show="visible"
            x-transition.opacity.duration.300ms
            class="pointer-events-auto flex items-start gap-3 rounded-xl border bg-white p-4 shadow-md"
            x-bind:class="estilos[aviso.tipo]?.borde"
        >
            <span class="flex size-7 shrink-0 items-center justify-center rounded-full" x-bind:class="estilos[aviso.tipo]?.circulo">
                @foreach (\App\Enums\TipoAviso::cases() as $tipo)
                    <template x-if="aviso.tipo === '{{ $tipo->value }}'">
                        <x-icono :nombre="$tipo->icono()" class="size-4" />
                    </template>
                @endforeach
            </span>
            <div class="min-w-0">
                <p class="text-sm font-semibold text-texto" x-text="aviso.titulo"></p>
                <p class="mt-0.5 text-sm text-texto-secundario" x-show="aviso.texto" x-text="aviso.texto"></p>
            </div>
        </div>
    </template>
</div>
