@props(['titulo'])

{{--
    Layout de las pantallas con sesión (FR-013 a FR-015, FR-055).
    Escritorio: menú fijo a la izquierda. Celular: encabezado de admin/M00 y menú que se
    desliza desde la izquierda sobre el contenido oscurecido. Es un solo <aside>: en
    escritorio queda visible y en el celular se mueve fuera de la pantalla.
--}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $titulo }} · Explorando, creando e innovando</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-fondo font-sans text-texto antialiased">
    <x-avisos-breves />
    <div
        x-data="{
            abierto: false,
            abrir() {
                this.abierto = true;
                this.$nextTick(() => this.$refs.panelMenu.querySelector('a, button')?.focus());
            },
            cerrar() {
                if (! this.abierto) return;
                this.abierto = false;
                this.$nextTick(() => this.$refs.botonMenu.focus());
            },
        }"
        x-on:keydown.escape.window="cerrar()"
    >
        {{-- En escritorio la franja queda a la derecha del menú fijo. --}}
        <div class="lg:pl-62">
            <x-aviso-modo-demo />
        </div>

        {{-- Encabezado del celular (admin/M00_Encabezado-movil.png). --}}
        <header class="sticky top-0 z-30 flex h-16 items-center gap-3 bg-verde-fiad px-3 lg:hidden">
            <button
                type="button"
                x-ref="botonMenu"
                x-on:click="abrir()"
                aria-controls="menu-lateral"
                aria-expanded="false"
                x-bind:aria-expanded="abierto.toString()"
                aria-label="Abrir menú"
                class="flex min-h-11 min-w-11 items-center justify-center rounded-lg text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white"
            >
                <x-icono nombre="menu" class="size-6" />
            </button>
            <x-logotipos tamano="chico" />
            <p class="min-w-0 flex-1 text-sm leading-tight font-semibold text-white">Explorando, creando e innovando</p>
            <x-avatar :usuario="auth()->user()" />
        </header>

        {{-- Fondo oscurecido del menú en el celular. --}}
        <div
            x-show="abierto"
            x-cloak
            x-transition.opacity
            x-on:click="cerrar()"
            data-fondo-menu
            class="fixed inset-0 z-40 bg-black/50 lg:hidden"
            aria-hidden="true"
        ></div>

        <aside
            id="menu-lateral"
            x-ref="panelMenu"
            aria-label="Menú lateral"
            class="fixed inset-y-0 left-0 z-50 w-62 -translate-x-full invisible bg-verde-fiad shadow-xl transition-[translate,visibility] duration-200 ease-out lg:visible lg:translate-x-0 lg:shadow-none"
            x-bind:class="{ 'translate-x-0! visible!': abierto }"
        >
            <button
                type="button"
                x-on:click="cerrar()"
                aria-label="Cerrar menú"
                class="absolute top-4 right-3 flex min-h-11 min-w-11 items-center justify-center rounded-lg text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white lg:hidden"
            >
                <x-icono nombre="cerrar" class="size-6" />
            </button>
            <x-menu-lateral :usuario="auth()->user()" />
        </aside>

        <main class="px-4 py-6 sm:px-8 sm:py-10 lg:pr-10 lg:pl-72">
            <div class="mx-auto max-w-6xl">
                {{ $slot }}
            </div>
        </main>
    </div>
</body>
</html>
