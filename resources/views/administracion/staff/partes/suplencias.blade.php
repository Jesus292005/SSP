{{--
    Apartado de suplencias (003, historia 5). No tiene diseño propio: usa las tarjetas y etiquetas
    de la lista. Muestra las programadas y las vigentes; las vencidas y revocadas quedan en la
    auditoría. "Quitar" solo con @can (la suplente ve el apartado sin botones).
--}}
<section class="mt-6 rounded-xl border border-borde bg-white p-4 sm:p-6" aria-labelledby="titulo-suplencias">
    <h2 id="titulo-suplencias" class="text-lg font-semibold text-texto">Suplencias</h2>
    <p class="mt-1 text-sm text-texto-secundario">Personas de staff con permisos de administradora por un periodo. Los permisos vencen solos.</p>

    @if ($suplencias->isEmpty())
        <p class="mt-4 text-sm text-texto-secundario">Nadie tiene permisos de administradora en este momento.</p>
    @else
        <ul role="list" class="mt-4 grid gap-3 md:grid-cols-2">
            @foreach ($suplencias as $suplencia)
                <li class="flex flex-col gap-3 rounded-lg border border-borde p-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex min-w-0 items-center gap-3">
                        <x-avatar :usuario="$suplencia->user" />
                        <div class="min-w-0">
                            <p class="font-semibold text-texto">{{ $suplencia->user->nombreCompleto() }}</p>
                            <p class="text-sm text-texto-secundario">{{ $suplencia->periodoParaMostrar() }}</p>
                            <x-etiqueta-estado :color="$suplencia->estado()->color()" class="mt-1">{{ $suplencia->estado()->etiqueta() }}</x-etiqueta-estado>
                        </div>
                    </div>
                    @can('quitar', $suplencia)
                        <x-boton
                            tipo="button"
                            variante="destructivo"
                            x-data
                            x-on:click="$dispatch('abrir-confirmacion', 'quitar-suplencia-{{ $suplencia->id }}')"
                            class="shrink-0"
                        >Quitar</x-boton>
                        <x-confirmacion
                            id="quitar-suplencia-{{ $suplencia->id }}"
                            titulo="¿Quitar los permisos de administradora?"
                            :texto="$suplencia->user->nombreCompleto().' los pierde desde ahora. No se le envía ningún correo.'"
                            :accion="route('administracion.suplencias.quitar', $suplencia)"
                            metodo="DELETE"
                            boton="Quitar permisos"
                            destructiva
                        />
                    @endcan
                </li>
            @endforeach
        </ul>
    @endif
</section>
