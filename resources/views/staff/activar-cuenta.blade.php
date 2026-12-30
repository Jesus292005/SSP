{{--
    Activa tu cuenta (003, historia 1; diseños staff/S07 y staff/MS07). "Continuar con
    Google" es de la 004. El correo se muestra fijo y no se envía: es el de la invitación. El
    formulario se envía a la misma dirección firmada.
--}}
<x-layouts.acceso titulo="Activa tu cuenta">
    <x-etiqueta-estado color="azul">Invitación de staff</x-etiqueta-estado>
    <h1 class="mt-3 text-3xl font-bold">Activa tu cuenta</h1>
    <p class="mt-2 text-texto-secundario">Hola, la administradora del programa te invitó a participar como staff. {{ \App\Google\Google::estaConfigurado() ? 'Activa tu cuenta con Google o creando una contraseña.' : 'Activa tu cuenta creando una contraseña.' }}</p>

    <x-rechazo-google class="mt-6" />

    @if (\App\Google\Google::estaConfigurado())
        <x-boton-google :accion="$accionGoogle" :ayuda="'Usa la cuenta de Google de '.$correo" class="mt-8" />
        <x-separador class="mt-6">o crea una contraseña</x-separador>
    @endif

    <form method="POST" action="{{ $accion }}" class="mt-8 flex flex-col gap-5" novalidate>
        @csrf
        <div class="flex flex-col gap-1.5">
            <label for="correo-invitacion" class="text-sm font-medium text-texto">Correo electrónico</label>
            <input id="correo-invitacion" type="email" value="{{ $correo }}" readonly aria-describedby="correo-invitacion-ayuda" class="min-h-11 rounded-lg border border-borde bg-fondo px-3 text-base text-texto-secundario">
            <p id="correo-invitacion-ayuda" class="text-sm text-texto-secundario">Es el correo con el que te invitaron; no se puede cambiar.</p>
        </div>
        <x-campo nombre="password" etiqueta="Nueva contraseña" tipo="password" autocompletar="new-password" ayuda="Mínimo 8 caracteres." requerido />
        <x-campo nombre="password_confirmation" etiqueta="Confirmar contraseña" tipo="password" autocompletar="new-password" requerido />
        <x-boton ancho-completo>Crear contraseña y entrar</x-boton>
    </form>

    <p class="mt-6 flex gap-3 rounded-lg bg-informativo-suave p-4 text-sm text-informativo-oscuro">
        <x-icono nombre="info" class="mt-0.5 size-5 shrink-0" />
        <span>Como staff, solo verás los datos de los menores en los eventos a los que te asignen, y únicamente mientras estén en curso.</span>
    </p>
</x-layouts.acceso>
