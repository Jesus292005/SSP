@props([
    'id',
    'titulo',
    'texto',
    'accion',
    'metodo' => 'POST',
    'boton',
    'destructiva' => false,
])

{{--
    Ventana de confirmación (FR-026, FR-027, FR-055). Se abre desde cualquier botón con
    x-on:click="$dispatch('abrir-confirmacion', '{{ $id }}')". Escape, "Cancelar" o un clic
    fuera la cierran sin enviar, y el foco vuelve al botón que la abrió.
    Centrada en escritorio; en el celular sube desde abajo, con la acción arriba de "Cancelar".
--}}
<div
    x-data="{
        abierta: false,
        origen: null,
        abrir() {
            this.origen = document.activeElement;
            this.abierta = true;
            this.$nextTick(() => this.$refs.cancelar.focus());
        },
        cerrar() {
            if (! this.abierta) return;
            this.abierta = false;
            this.$nextTick(() => this.origen?.focus());
        },
    }"
    x-on:abrir-confirmacion.window="if ($event.detail === '{{ $id }}') abrir()"
    x-on:keydown.escape.window="cerrar()"
>
    <div
        x-show="abierta"
        x-cloak
        class="fixed inset-0 z-[70] flex items-end justify-center sm:items-center sm:p-6"
    >
        <div
            x-show="abierta"
            x-transition.opacity
            x-on:click="cerrar()"
            data-fondo-confirmacion
            class="absolute inset-0 bg-black/50"
            aria-hidden="true"
        ></div>

        <div
            x-show="abierta"
            x-transition:enter="transition duration-200 ease-out"
            x-transition:enter-start="translate-y-full sm:translate-y-0 sm:scale-95 sm:opacity-0"
            x-transition:enter-end="translate-y-0 sm:scale-100 sm:opacity-100"
            x-transition:leave="transition duration-150 ease-in"
            x-transition:leave-start="translate-y-0 sm:scale-100 sm:opacity-100"
            x-transition:leave-end="translate-y-full sm:translate-y-0 sm:scale-95 sm:opacity-0"
            role="dialog"
            aria-modal="true"
            aria-labelledby="{{ $id }}-titulo"
            aria-describedby="{{ $id }}-texto"
            class="relative w-full rounded-t-2xl bg-white px-4 pt-3 pb-6 shadow-xl sm:max-w-md sm:rounded-2xl sm:p-6"
        >
            <div class="mx-auto mb-4 h-1 w-10 rounded-full bg-borde sm:hidden" aria-hidden="true"></div>
            <h2 id="{{ $id }}-titulo" class="text-lg font-semibold text-texto">{{ $titulo }}</h2>
            <p id="{{ $id }}-texto" class="mt-2 text-sm text-texto-secundario">{{ $texto }}</p>

            <form method="POST" action="{{ $accion }}" class="mt-6 flex flex-col gap-2 sm:flex-row-reverse sm:justify-start">
                @csrf
                @if (strtoupper($metodo) !== 'POST')
                    @method(strtoupper($metodo))
                @endif
                <x-boton :variante="$destructiva ? 'destructivo' : 'principal'">{{ $boton }}</x-boton>
                <button type="button" x-ref="cancelar" x-on:click="cerrar()" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-borde bg-white px-4 text-sm font-semibold text-texto transition-colors hover:bg-fondo focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-verde-fiad">
                    Cancelar
                </button>
            </form>
        </div>
    </div>
</div>
