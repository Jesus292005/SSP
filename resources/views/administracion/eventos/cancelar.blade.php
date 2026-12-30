{{-- "Cancelar evento" (007, historia 5; FR-010). Página propia por el mensaje opcional (research §7). --}}
<x-layouts.app titulo="Cancelar evento">
    @include('administracion.eventos.partes.ruta-de-regreso', ['actual' => 'Cancelar evento'])

    <h1 class="text-2xl font-bold text-texto sm:text-3xl">¿Cancelar el evento?</h1>
    <p class="mt-1 text-sm wrap-anywhere text-texto-secundario sm:text-base">{{ $evento->nombre }} · {{ $evento->fechaParaMostrar() }}</p>

    <form method="POST" action="{{ route('administracion.eventos.cancelar.guardar', $evento) }}" class="mt-6 max-w-3xl rounded-xl border border-borde bg-white" novalidate>
        @csrf
        @method('PUT')
        <div class="grid gap-5 p-5 sm:p-6">
            <p class="flex gap-3 rounded-lg bg-advertencia-suave p-4 text-sm text-advertencia-oscuro">
                <x-icono nombre="triangulo-alerta" class="mt-0.5 size-5 shrink-0" />
                <span>No se puede deshacer. El evento dejará de verse en la lista de los padres, y avisaremos por correo a las familias inscritas y al staff asignado.</span>
            </p>
            <x-campo nombre="mensaje" etiqueta="Mensaje para las familias" tipo="textarea" ejemplo="Ej. El edificio estará cerrado ese día. Pronto avisaremos la nueva fecha." ayuda="Opcional. Se incluye en el correo." />
        </div>
        <div class="flex flex-col gap-2 border-t border-borde p-5 sm:flex-row-reverse sm:px-6 sm:py-4">
            <x-boton variante="destructivo">Cancelar evento</x-boton>
            <x-boton :href="route('administracion.eventos.ver', $evento)" variante="secundario">Volver</x-boton>
        </div>
    </form>
</x-layouts.app>
