{{--
    Dar permisos de administradora (003, historia 5). Sin diseño propio: sigue el formulario de
    "Mi cuenta". Las fechas se escriben en la hora de Tijuana (America/Tijuana).
--}}
<x-layouts.app titulo="Dar permisos de administradora">
    <a href="{{ route('administracion.staff') }}" class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-verde-fiad hover:underline">
        <x-icono nombre="flecha-izquierda" class="size-4" />
        Volver a Staff
    </a>

    <h1 class="mt-2 text-2xl font-bold text-texto sm:text-3xl">Dar permisos de administradora</h1>
    <p class="mt-1 text-sm text-texto-secundario sm:text-base">{{ $cuenta->nombreCompleto() }} tendrá permisos de administradora durante el periodo que elijas. Vencen solos al terminar.</p>

    <section class="mt-6 max-w-2xl rounded-xl border border-borde bg-white p-5 sm:p-6" aria-labelledby="titulo-periodo">
        <div class="flex items-center gap-3">
            <x-avatar :usuario="$cuenta" />
            <div class="min-w-0">
                <h2 id="titulo-periodo" class="font-semibold text-texto">{{ $cuenta->nombreCompleto() }}</h2>
                <p class="truncate text-sm text-texto-secundario">{{ $cuenta->email }}</p>
            </div>
        </div>

        <form method="POST" action="{{ route('administracion.staff.suplencias.guardar', $cuenta) }}" class="mt-5 grid gap-5 sm:grid-cols-2" novalidate>
            @csrf
            <x-campo nombre="inicio" etiqueta="Inicio" tipo="datetime-local" ayuda="Hora de Tijuana." requerido />
            <x-campo nombre="fin" etiqueta="Fin" tipo="datetime-local" ayuda="En ese momento pierde los permisos." requerido />

            <p class="flex gap-3 rounded-lg bg-informativo-suave p-4 text-sm text-informativo-oscuro sm:col-span-2">
                <x-icono nombre="info" class="mt-0.5 size-5 shrink-0" />
                <span>Podrá hacer todo lo de la administradora, salvo nombrar suplentes, gestionar cuentas de staff y consultar la auditoría. Le enviaremos un correo con el periodo.</span>
            </p>

            <div class="flex flex-col gap-2 sm:col-span-2 sm:flex-row-reverse sm:justify-start">
                <x-boton>Dar permisos</x-boton>
                <x-boton :href="route('administracion.staff')" variante="secundario">Cancelar</x-boton>
            </div>
        </form>
    </section>
</x-layouts.app>
