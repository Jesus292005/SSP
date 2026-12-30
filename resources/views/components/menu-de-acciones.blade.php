@props(['id', 'etiqueta'])

{{--
    Botón "···" que muestra una lista de acciones (007, diseño admin/04). En el slot van enlaces y
    botones, sin clases. Escape, un clic fuera o elegir una acción la cierran, y el foco vuelve al
    botón. Una acción que abre una confirmación usa
    x-on:click="cerrar(); $dispatch('abrir-confirmacion', '…')", y la <x-confirmacion> va fuera de este
    componente, porque aquí quedaría oculta al cerrar la lista.
    El contenedor de la página no debe llevar overflow-hidden: recortaría la lista.
--}}
<div
    x-data="{
        abierto: false,
        cerrar() {
            if (! this.abierto) return;
            this.abierto = false;
            this.$refs.boton.focus();
        },
    }"
    x-on:keydown.escape="cerrar()"
    x-on:click.outside="abierto = false"
    {{ $attributes->class('relative') }}
>
    <button
        type="button"
        x-ref="boton"
        x-on:click="abierto = ! abierto"
        aria-expanded="false"
        x-bind:aria-expanded="abierto.toString()"
        aria-controls="{{ $id }}"
        class="inline-flex size-11 items-center justify-center rounded-lg text-texto hover:bg-fondo focus-visible:outline-2 focus-visible:outline-verde-fiad"
    >
        <x-icono nombre="puntos" :etiqueta="$etiqueta" />
    </button>
    <div
        id="{{ $id }}"
        x-show="abierto"
        x-cloak
        x-transition.opacity.duration.100ms
        @class([
            'absolute top-full right-0 z-20 mt-1 flex w-56 flex-col rounded-lg border border-borde bg-white py-1 shadow-lg',
            '*:flex *:min-h-11 *:w-full *:items-center *:px-4 *:text-left *:text-sm *:font-medium *:text-texto',
            '*:hover:bg-fondo *:focus-visible:outline-2 *:focus-visible:-outline-offset-2 *:focus-visible:outline-verde-fiad',
        ])
    >
        {{ $slot }}
    </div>
</div>
