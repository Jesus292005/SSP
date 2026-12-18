{{--
    Crea una nueva contraseña (002, historia 3). Sin diseño propio: se adapta de admin/02.
    El correo viaja en un campo oculto del formulario, nunca en la dirección (research §4).
--}}
<x-layouts.acceso titulo="Crea una nueva contraseña">
    <h1 class="text-3xl font-bold">Crea una nueva contraseña</h1>
    <p class="mt-2 text-texto-secundario">Escribe tu nueva contraseña dos veces. Al guardarla se cerrarán las sesiones abiertas en otros dispositivos.</p>

    <form method="POST" action="{{ route('password.update') }}" class="mt-8 flex flex-col gap-5" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <input type="hidden" name="email" value="{{ $correo }}">
        <x-campo nombre="password" etiqueta="Nueva contraseña" tipo="password" autocompletar="new-password" ayuda="Mínimo 8 caracteres." requerido />
        <x-campo nombre="password_confirmation" etiqueta="Confirmar contraseña" tipo="password" autocompletar="new-password" requerido />
        <x-boton ancho-completo>Guardar contraseña</x-boton>
    </form>
</x-layouts.acceso>
