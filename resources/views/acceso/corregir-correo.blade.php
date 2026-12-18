{{--
    Corregir mi correo (002, FR-026a). No tiene diseño propio: se adapta de padres/P03.
    Pide la contraseña actual para que nadie con la sesión abierta cambie el correo de otra persona.
--}}
<x-layouts.acceso titulo="Corregir mi correo">
    <a href="{{ route('verification.notice') }}" class="inline-flex min-h-11 items-center gap-2 font-semibold text-verde-fiad hover:text-verde-fiad-activo">
        <x-icono nombre="flecha-izquierda" />
        Volver
    </a>

    <h1 class="mt-4 text-3xl font-bold">Corregir mi correo</h1>
    <p class="mt-2 text-texto-secundario">Escribe el correo correcto y tu contraseña. Te enviaremos un enlace nuevo para verificarlo.</p>

    <form method="POST" action="{{ route('verification.corregir.guardar') }}" class="mt-8 flex flex-col gap-5" novalidate>
        @csrf
        @method('PUT')
        <x-campo nombre="email" etiqueta="Correo electrónico correcto" tipo="email" autocompletar="email" requerido />
        <x-campo nombre="contrasena_actual" etiqueta="Contraseña" tipo="password" autocompletar="current-password" requerido />
        <x-boton ancho-completo>Guardar y reenviar</x-boton>
    </form>
</x-layouts.acceso>
