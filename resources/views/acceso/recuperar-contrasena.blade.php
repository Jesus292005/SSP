{{--
    Recupera tu contraseña (002, historia 3; diseños admin/02, padres/MP02 y staff/MS02; con el
    enlace enviado: admin/02b, padres/MP02b y staff/MS02b). La caja "Revisa tu correo" sale igual
    exista o no el correo (FR-021).
--}}
<x-layouts.acceso titulo="Recupera tu contraseña">
    <a href="{{ route('login') }}" class="inline-flex min-h-11 items-center gap-2 font-semibold text-verde-fiad hover:text-verde-fiad-activo">
        <x-icono nombre="flecha-izquierda" />
        Volver a iniciar sesión
    </a>

    <h1 class="mt-4 text-3xl font-bold">Recupera tu contraseña</h1>
    <p class="mt-2 text-texto-secundario">Escribe el correo de tu cuenta y te enviaremos un enlace para crear una nueva contraseña.</p>

    @if (session('enlace_enviado'))
        <div class="mt-6 flex gap-3 rounded-lg bg-exito-suave p-4 text-exito-oscuro" role="status">
            <x-icono nombre="correo" class="mt-0.5" />
            <div>
                <p class="font-semibold">Revisa tu correo</p>
                <p class="mt-1 text-sm">Si el correo está registrado, recibirás un enlace para crear una nueva contraseña. Revisa también tu carpeta de spam.</p>
            </div>
        </div>

        <form method="POST" action="{{ route('password.email') }}" class="mt-6">
            @csrf
            <input type="hidden" name="email" value="{{ old('email') }}">
            <x-boton variante="secundario" ancho-completo>Enviar de nuevo</x-boton>
        </form>
    @else
        <form method="POST" action="{{ route('password.email') }}" class="mt-8 flex flex-col gap-5" novalidate>
            @csrf
            <x-campo nombre="email" etiqueta="Correo electrónico" tipo="email" autocompletar="email" requerido />
            <x-boton ancho-completo>Enviar enlace</x-boton>
        </form>
    @endif
</x-layouts.acceso>
