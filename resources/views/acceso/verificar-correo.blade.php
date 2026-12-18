{{--
    Revisa tu correo (002, historia 2; diseños padres/P03 y padres/MP03). Mientras el padre no
    verifique su correo, es lo único que ve (middleware verified).
--}}
<x-layouts.acceso titulo="Revisa tu correo">
    <span class="flex size-16 items-center justify-center rounded-full bg-verde-fiad-suave text-verde-fiad">
        <x-icono nombre="correo" class="size-7" />
    </span>

    <h1 class="mt-6 text-3xl font-bold">Revisa tu correo</h1>
    <p class="mt-2 text-texto-secundario">
        Enviamos un enlace de verificación a <strong class="font-semibold text-texto">{{ auth()->user()?->email }}</strong>. Ábrelo para activar tu cuenta.
    </p>

    <div class="mt-6 flex gap-3 rounded-lg bg-informativo-suave p-4 text-sm text-informativo-oscuro">
        <x-icono nombre="info" class="mt-0.5 size-5" />
        <p>Verificamos el correo para proteger los datos de los menores: solo así puedes ver y registrar a tus hijos.</p>
    </div>

    <div class="mt-6 flex flex-col gap-3">
        <x-boton :href="route('verification.comprobar')" ancho-completo>Ya verifiqué mi correo</x-boton>
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-boton variante="secundario" ancho-completo>Reenviar correo</x-boton>
        </form>
    </div>

    <p class="mt-6 text-sm text-texto-secundario">
        ¿No llega? Revisa tu carpeta de spam.
        <a href="{{ route('verification.corregir') }}" class="font-semibold text-verde-fiad underline underline-offset-2 hover:text-verde-fiad-activo">¿Escribiste mal tu correo? Corrígelo</a>
    </p>

    <form method="POST" action="{{ route('cerrar-sesion') }}" class="mt-8 border-t border-borde pt-6">
        @csrf
        <button type="submit" class="inline-flex min-h-11 items-center gap-2 font-semibold text-texto-secundario hover:text-texto">
            <x-icono nombre="salir" />
            Cerrar sesión
        </button>
    </form>
</x-layouts.acceso>
