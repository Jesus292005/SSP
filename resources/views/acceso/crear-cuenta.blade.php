{{--
    Crea tu cuenta (002, historia 2; diseños padres/P02 y padres/MP02). Solo para madres, padres
    y tutores; el staff entra por invitación (003). "Continuar con Google" va arriba del formulario (004, FR-032).
--}}
<x-layouts.acceso titulo="Crea tu cuenta">
    <a href="{{ route('login') }}" class="inline-flex min-h-11 items-center gap-2 font-semibold text-verde-fiad hover:text-verde-fiad-activo">
        <x-icono nombre="flecha-izquierda" />
        Volver a iniciar sesión
    </a>

    <h1 class="mt-4 text-3xl font-bold">Crea tu cuenta</h1>
    <p class="mt-2 text-texto-secundario">Para madres, padres y tutores. Con tu cuenta registras a tus hijos y confirmas su asistencia a los eventos.</p>

    <x-rechazo-google class="mt-6" />

    @if (\App\Google\Google::estaConfigurado())
        <x-boton-google :accion="route('google.continuar')" :origen="\App\Enums\OrigenConGoogle::Registro" class="mt-8" />
        <x-separador class="mt-6">o crea tu cuenta con una contraseña</x-separador>
    @endif

    <form method="POST" action="{{ route('registro.guardar') }}" class="mt-8 flex flex-col gap-5" novalidate>
        @csrf
        <x-campo nombre="nombre" etiqueta="Nombre(s)" autocompletar="given-name" requerido />
        <x-campo nombre="apellido_paterno" etiqueta="Apellido paterno" autocompletar="family-name" requerido />
        <x-campo nombre="apellido_materno" etiqueta="Apellido materno" ayuda="Opcional." />
        <x-campo nombre="email" etiqueta="Correo electrónico" tipo="email" autocompletar="email" requerido />
        <x-campo nombre="telefono" etiqueta="Teléfono" tipo="tel" autocompletar="tel" ayuda="10 dígitos." requerido />
        <x-campo nombre="password" etiqueta="Contraseña" tipo="password" autocompletar="new-password" ayuda="Mínimo 8 caracteres." requerido />
        <x-campo nombre="password_confirmation" etiqueta="Confirmar contraseña" tipo="password" autocompletar="new-password" requerido />
        <x-boton ancho-completo>Crear cuenta</x-boton>
    </form>
</x-layouts.acceso>
