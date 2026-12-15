<x-layouts.app titulo="Inicio">
    <h1 class="text-2xl font-bold text-texto sm:text-3xl">Inicio</h1>
    <p class="mt-1 text-sm text-texto-secundario sm:text-base">Hola, {{ auth()->user()->nombre }}.</p>

    <x-estado-vacio
        class="mt-6"
        icono="inicio"
        titulo="Tu página está en preparación"
        texto="Aquí aparecerán las secciones de tu cuenta conforme estén disponibles."
    />
</x-layouts.app>
