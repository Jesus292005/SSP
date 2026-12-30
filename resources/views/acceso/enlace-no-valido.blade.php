{{-- Enlace de recuperación vencido, usado o alterado (002, historia 3, escenario 4). --}}
<x-layouts.acceso titulo="El enlace venció o ya se usó">
    <span class="flex size-16 items-center justify-center rounded-full bg-advertencia-suave text-advertencia-oscuro">
        <x-icono nombre="alerta" class="size-7" />
    </span>

    <h1 class="mt-6 text-3xl font-bold">El enlace venció o ya se usó</h1>
    <p class="mt-2 text-texto-secundario">Por seguridad, cada enlace dura 60 minutos y sirve una sola vez. Pide uno nuevo para crear tu contraseña.</p>

    <div class="mt-8 flex flex-col gap-3">
        @auth
            {{-- Pedir otro enlace desde "Recupera tu contraseña" exige no tener sesión (004, FR-019a). --}}
            <x-boton :href="route(auth()->user()->rutaInicio())" ancho-completo>Ir a mi página inicial</x-boton>
        @else
            <x-boton :href="route('password.request')" ancho-completo>Pedir un enlace nuevo</x-boton>
            <x-boton :href="route('login')" variante="secundario" ancho-completo>Volver a iniciar sesión</x-boton>
        @endauth
    </div>
</x-layouts.acceso>
