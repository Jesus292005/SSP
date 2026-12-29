{{--
    Tu cuenta está lista (003, historia 1; diseños staff/S08 y staff/MS08). Sin "Te asignaron a"
    hasta la 007 ni la mención de Google hasta la 004 (FR-037).
--}}
<x-layouts.acceso titulo="Tu cuenta está lista">
    <span class="flex size-16 items-center justify-center rounded-full bg-exito-suave text-exito-oscuro">
        <x-icono nombre="palomita" class="size-7" />
    </span>

    <h1 class="mt-6 text-3xl font-bold">Tu cuenta está lista</h1>
    <p class="mt-2 text-texto-secundario">A partir de ahora entras con <strong class="font-semibold wrap-anywhere text-texto">{{ $cuenta->email }}</strong> y tu contraseña.</p>

    <div class="mt-8">
        <x-boton :href="route($cuenta->rutaInicio())" ancho-completo>Ir a mis eventos</x-boton>
    </div>
</x-layouts.acceso>
