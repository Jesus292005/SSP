{{--
    Editar una cuenta de staff (003, historia 4). Sin diseño propio: sigue el formulario de
    "Mi cuenta". El correo solo se puede cambiar si la invitación no se ha aceptado (FR-014a); en
    otro caso se muestra fijo y no se envía.
--}}
<x-layouts.app titulo="Editar staff">
    <a href="{{ route('administracion.staff') }}" class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-verde-fiad hover:underline">
        <x-icono nombre="flecha-izquierda" class="size-4" />
        Volver a Staff
    </a>

    <div class="mt-2 flex flex-wrap items-center gap-3">
        <h1 class="text-2xl font-bold text-texto sm:text-3xl">Editar staff</h1>
        @if ($cuenta->estado_staff)
            <x-etiqueta-estado :color="$cuenta->estado_staff->color()">{{ $cuenta->estado_staff->etiqueta() }}</x-etiqueta-estado>
        @endif
    </div>
    <p class="mt-1 text-sm text-texto-secundario sm:text-base">{{ $cuenta->fechaDeEstadoParaMostrar() }}</p>

    <div class="mt-6 grid max-w-3xl gap-6">
        <section class="rounded-xl border border-borde bg-white p-5 sm:p-6" aria-labelledby="titulo-datos">
            <h2 id="titulo-datos" class="text-lg font-semibold">Datos de la cuenta</h2>

            <form method="POST" action="{{ route('administracion.staff.actualizar', $cuenta) }}" class="mt-5 grid gap-5 sm:grid-cols-2" novalidate>
                @csrf
                @method('PUT')
                <x-campo nombre="nombre" etiqueta="Nombre(s)" :valor="$cuenta->nombre" autocompletar="off" requerido class="sm:col-span-2" />
                <x-campo nombre="apellido_paterno" etiqueta="Apellido paterno" :valor="$cuenta->apellido_paterno" autocompletar="off" requerido />
                <x-campo nombre="apellido_materno" etiqueta="Apellido materno" :valor="$cuenta->apellido_materno" autocompletar="off" ayuda="Opcional." />

                @if ($correoEditable)
                    <x-campo nombre="email" etiqueta="Correo electrónico" tipo="email" :valor="$cuenta->email" autocompletar="off" ayuda="Si lo cambias, le enviaremos una invitación nueva a ese correo y el enlace anterior dejará de servir." requerido class="sm:col-span-2" />
                @else
                    <div class="flex flex-col gap-1.5 sm:col-span-2">
                        <label for="correo-fijo" class="text-sm font-medium text-texto">Correo electrónico</label>
                        <input id="correo-fijo" type="email" value="{{ $cuenta->email }}" readonly aria-describedby="correo-fijo-ayuda" class="min-h-11 rounded-lg border border-borde bg-fondo px-3 text-base text-texto-secundario">
                        <p id="correo-fijo-ayuda" class="text-sm text-texto-secundario">Ya activó su cuenta con este correo; no se puede cambiar.</p>
                    </div>
                @endif

                <div class="sm:col-span-2">
                    <x-boton ancho-completo>Guardar cambios</x-boton>
                </div>
            </form>
        </section>

        @can('enviarRestablecimiento', $cuenta)
            <section class="rounded-xl border border-borde bg-white p-5 sm:p-6" aria-labelledby="titulo-contrasena">
                <h2 id="titulo-contrasena" class="text-lg font-semibold">Contraseña</h2>
                <p class="mt-1 text-sm text-texto-secundario">Si olvidó su contraseña, envíale un enlace para crear una nueva. Vence en 60 minutos.</p>
                <form method="POST" action="{{ route('administracion.staff.restablecer-contrasena', $cuenta) }}" class="mt-4">
                    @csrf
                    <x-boton variante="secundario" ancho-completo>Enviar correo para restablecer la contraseña</x-boton>
                </form>
            </section>
        @endcan
    </div>
</x-layouts.app>
