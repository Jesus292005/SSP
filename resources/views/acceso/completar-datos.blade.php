{{--
    Completa tus datos (004, historia 2). Sin diseño propio: se adapta de "Crea tu cuenta" (FR-032).
    El correo no se envía: la cuenta usa el que confirmó Google.
--}}
<x-layouts.acceso titulo="Completa tus datos">
    <a href="{{ route('registro') }}" class="inline-flex min-h-11 items-center gap-2 font-semibold text-verde-fiad hover:text-verde-fiad-activo">
        <x-icono nombre="flecha-izquierda" />
        Volver
    </a>

    <h1 class="mt-4 text-3xl font-bold">Completa tus datos</h1>
    <p class="mt-2 text-texto-secundario">Revisa tu nombre y escribe tu teléfono para crear tu cuenta de madre, padre o tutor.</p>

    <form method="POST" action="{{ route('registro.completar.guardar') }}" class="mt-8 flex flex-col gap-5" novalidate>
        @csrf
        <div class="flex flex-col gap-1.5">
            <label for="correo-google" class="text-sm font-medium text-texto">Correo electrónico</label>
            <input id="correo-google" type="email" value="{{ $google->correo }}" readonly aria-describedby="correo-google-ayuda" class="min-h-11 rounded-lg border border-borde bg-fondo px-3 text-base text-texto-secundario">
            <p id="correo-google-ayuda" class="text-sm text-texto-secundario">Es el de tu cuenta de Google.</p>
        </div>
        <x-campo nombre="nombre" etiqueta="Nombre(s)" :valor="$google->nombre" autocompletar="given-name" requerido />
        <x-campo nombre="apellido_paterno" etiqueta="Apellido paterno" :valor="$google->apellidos" autocompletar="family-name" ayuda="Si aparecen tus dos apellidos, deja aquí solo el paterno." requerido />
        <x-campo nombre="apellido_materno" etiqueta="Apellido materno" ayuda="Opcional." />
        <x-campo nombre="telefono" etiqueta="Teléfono" tipo="tel" autocompletar="tel" ayuda="10 dígitos." requerido />
        <x-boton ancho-completo>Crear cuenta</x-boton>
    </form>
</x-layouts.acceso>
