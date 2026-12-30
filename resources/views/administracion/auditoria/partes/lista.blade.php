{{--
    Lista de registros (016). Cada uno es un <details>: la fila resume y, al abrirla, muestra el detalle.
    En escritorio la fila se acomoda en columnas bajo un encabezado; en el celular es una tarjeta.
--}}
<div class="mt-3 rounded-xl border border-borde bg-white">
    <div class="hidden grid-cols-[9.5rem_minmax(0,1.1fr)_minmax(0,1.2fr)_minmax(0,1.2fr)_1.25rem] gap-4 rounded-t-xl border-b border-borde bg-fondo px-6 py-3 text-xs font-semibold tracking-wide text-texto-secundario uppercase xl:grid" aria-hidden="true">
        <span>Fecha y hora</span>
        <span>Persona</span>
        <span>Acción</span>
        <span>Sobre</span>
        <span></span>
    </div>

    <ul role="list" class="divide-y divide-borde">
        @foreach ($registros as $registro)
            <li data-registro="{{ $registro['id'] }}">
                <details class="group">
                    <summary class="grid cursor-pointer list-none grid-cols-[minmax(0,1fr)_1.25rem] items-center gap-x-4 gap-y-1 p-4 text-sm text-texto hover:bg-fondo focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-verde-fiad xl:grid-cols-[9.5rem_minmax(0,1.1fr)_minmax(0,1.2fr)_minmax(0,1.2fr)_1.25rem] xl:px-6 [&::-webkit-details-marker]:hidden">
                        <span class="text-texto-secundario max-xl:order-1">{{ $registro['fecha'] }}</span>
                        <span class="wrap-anywhere max-xl:order-4 max-xl:col-span-2">
                            {{ $registro['persona'] }}
                            @if ($registro['rol'] !== null)
                                <span class="text-texto-secundario xl:block">{{ $registro['rol'] }}</span>
                            @endif
                        </span>
                        <span class="font-semibold wrap-anywhere max-xl:order-3 max-xl:col-span-2 max-xl:text-base">{{ $registro['accion'] }}</span>
                        <span class="wrap-anywhere max-xl:order-5 max-xl:col-span-2">
                            @if ($registro['elemento'] !== null)
                                <span class="text-texto-secundario xl:sr-only">Sobre: </span>{{ $registro['elemento'] }}
                            @else
                                <span class="max-xl:hidden">—</span>
                            @endif
                        </span>
                        <x-icono nombre="desplegar" class="size-5 text-texto-secundario group-open:rotate-180 max-xl:order-2" />
                    </summary>

                    <div class="border-t border-borde bg-fondo p-4 text-sm xl:px-6">
                        <dl class="grid gap-3">
                            @foreach ($registro['campos'] as $campo)
                                <div class="grid gap-x-4 sm:grid-cols-[14rem_minmax(0,1fr)]">
                                    <dt class="font-medium text-texto-secundario">{{ $campo['etiqueta'] }}</dt>
                                    @isset ($campo['valor'])
                                        <dd class="wrap-anywhere whitespace-pre-line text-texto">{{ $campo['valor'] }}</dd>
                                    @else
                                        <dd class="text-texto">
                                            <p class="wrap-anywhere whitespace-pre-line"><span class="text-texto-secundario">Antes: </span>{{ $campo['antes'] }}</p>
                                            <p class="wrap-anywhere whitespace-pre-line"><span class="text-texto-secundario">Después: </span>{{ $campo['despues'] }}</p>
                                        </dd>
                                    @endisset
                                </div>
                            @endforeach
                            <div class="grid gap-x-4 sm:grid-cols-[14rem_minmax(0,1fr)]">
                                <dt class="font-medium text-texto-secundario">Dirección IP</dt>
                                <dd class="wrap-anywhere text-texto">{{ $registro['ip'] ?? 'Sin dirección' }}</dd>
                            </div>
                        </dl>
                        @if ($registro['enlaceDelElemento'] !== null)
                            <x-boton :href="route('administracion.auditoria', $registro['enlaceDelElemento']['parametros'])" variante="secundario" class="mt-4">{{ $registro['enlaceDelElemento']['texto'] }}</x-boton>
                        @endif
                    </div>
                </details>
            </li>
        @endforeach
    </ul>
</div>
