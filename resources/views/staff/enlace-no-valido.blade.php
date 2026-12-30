{{--
    Este enlace ya no es válido (003, historia 1; diseños staff/S09 y staff/MS09). Se muestra igual
    si el enlace venció, ya se usó, se reemplazó, se canceló o fue alterado: no dice cuál.
--}}
<x-layouts.acceso titulo="Este enlace ya no es válido">
    <span class="flex size-16 items-center justify-center rounded-full bg-advertencia-suave text-advertencia-oscuro">
        <x-icono nombre="triangulo-alerta" class="size-7" />
    </span>

    <h1 class="mt-6 text-3xl font-bold">Este enlace ya no es válido</h1>
    <p class="mt-2 text-texto-secundario">La invitación venció o ya se usó para activar la cuenta.</p>

    <div class="mt-8 flex flex-col gap-4">
        <section class="rounded-xl border border-borde bg-white p-4" aria-labelledby="titulo-ya-activaste">
            <h2 id="titulo-ya-activaste" class="font-semibold">¿Ya activaste tu cuenta?</h2>
            <p class="mt-2 text-sm text-texto-secundario">{{ \App\Google\Google::estaConfigurado() ? 'Entra con tu correo y contraseña, o con "Continuar con Google".' : 'Entra con tu correo y contraseña.' }} Si no recuerdas tu contraseña, usa "¿Olvidaste tu contraseña?".</p>
            <x-boton :href="route('login')" variante="secundario" ancho-completo class="mt-4">Ir a iniciar sesión</x-boton>
        </section>

        <section class="rounded-xl border border-borde bg-white p-4" aria-labelledby="titulo-aun-no">
            <h2 id="titulo-aun-no" class="font-semibold">¿Aún no la activas?</h2>
            <p class="mt-2 text-sm text-texto-secundario">Pide a la administradora del programa que te reenvíe la invitación desde la sección de Staff.</p>
        </section>
    </div>
</x-layouts.acceso>
