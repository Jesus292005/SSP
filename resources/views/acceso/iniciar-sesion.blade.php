{{--
    Iniciar sesión (002, historia 1; diseños admin/01, admin/M01, padres/P01, padres/MP00 y
    staff/MS00). Sin "Continuar con Google" ni "Recordarme" (FR-036 y FR-005).
--}}
<x-layouts.acceso titulo="Iniciar sesión">
    <h1 class="text-3xl font-bold">Iniciar sesión</h1>
    <p class="mt-2 text-texto-secundario">Entra con el correo y la contraseña de tu cuenta.</p>

    <form method="POST" action="{{ route('login.store') }}" class="mt-8 flex flex-col gap-5" novalidate>
        @csrf
        <x-campo nombre="email" etiqueta="Correo electrónico" tipo="email" autocompletar="email" requerido />
        <x-campo nombre="password" etiqueta="Contraseña" tipo="password" autocompletar="current-password" requerido>
            <x-slot:junto_a_etiqueta>
                <a href="{{ route('password.request') }}" class="text-sm font-semibold text-verde-fiad underline underline-offset-2 hover:text-verde-fiad-activo">¿Olvidaste tu contraseña?</a>
            </x-slot:junto_a_etiqueta>
        </x-campo>
        <x-boton ancho-completo>Iniciar sesión</x-boton>
    </form>

    <div class="mt-8 border-t border-borde pt-6">
        <p>
            ¿Eres madre, padre o tutor?
            <a href="{{ route('registro') }}" class="font-semibold text-verde-fiad underline underline-offset-2 hover:text-verde-fiad-activo">Crea tu cuenta</a>
        </p>
        <p class="mt-3 text-sm text-texto-secundario">El personal de staff recibe su acceso por invitación de la administradora.</p>
    </div>
</x-layouts.acceso>
