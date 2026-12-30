{{--
    Tu cuenta está lista (003, historia 1; diseños staff/S08 y staff/MS08). "Te asignaron a"
    es de la 007 (FR-025). Sin la mención de Google hasta la 004 (FR-037).
--}}
<x-layouts.acceso titulo="Tu cuenta está lista">
    <span class="flex size-16 items-center justify-center rounded-full bg-exito-suave text-exito-oscuro">
        <x-icono nombre="palomita" class="size-7" />
    </span>

    <h1 class="mt-6 text-3xl font-bold">Tu cuenta está lista</h1>
    <p class="mt-2 text-texto-secundario">A partir de ahora entras con <strong class="font-semibold wrap-anywhere text-texto">{{ $cuenta->email }}</strong> y tu contraseña.</p>

    @if ($eventos->isNotEmpty())
        <section aria-labelledby="titulo-asignaciones" class="mt-8">
            <h2 id="titulo-asignaciones" class="text-xs font-semibold tracking-wide text-texto-secundario uppercase">Te asignaron a</h2>
            <ul role="list" class="mt-3 grid gap-3">
                @foreach ($eventos as $evento)
                    <li class="flex gap-3 rounded-xl border border-borde bg-white p-4">
                        <x-icono nombre="calendario" class="mt-0.5 size-5 text-verde-fiad" />
                        <div class="min-w-0">
                            <p class="font-semibold wrap-anywhere">{{ $evento->nombre }}</p>
                            <p class="text-sm text-texto-secundario">{{ $evento->fechaParaMostrar() }} · {{ $evento->horarioParaMostrar() }}</p>
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <div class="mt-8">
        <x-boton :href="route($cuenta->rutaInicio())" ancho-completo>Ir a mis eventos</x-boton>
    </div>
</x-layouts.acceso>
