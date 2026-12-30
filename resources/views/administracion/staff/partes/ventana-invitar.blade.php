{{--
    Ventana "Invitar staff" (diseños admin/12 y admin/M12). Centrada en escritorio y como hoja
    inferior en el celular. Se cierra con "Cancelar", la ×, Escape o un clic fuera. El nombre va en
    tres campos (003, FR-037). "Asignar a eventos" es de la 007 (FR-024). Los errores usan la bolsa
    "invitar"; con errores, el foco va al primer campo con error.
--}}
<div
    x-show="invitar"
    x-cloak
    x-on:keydown.escape.window="invitar = false"
    x-init="
        const enfocar = () => $nextTick(() => ($el.querySelector('[aria-invalid=true]') ?? $el.querySelector('form input:not([type=hidden])'))?.focus());
        $watch('invitar', (abierta) => abierta && enfocar());
        if (invitar) enfocar();
    "
    class="fixed inset-0 z-[70] flex items-end justify-center sm:items-center sm:p-6"
>
    <div x-show="invitar" x-transition.opacity x-on:click="invitar = false" class="absolute inset-0 bg-black/50" aria-hidden="true"></div>

    <div
        x-show="invitar"
        x-transition:enter="transition duration-200 ease-out"
        x-transition:enter-start="translate-y-full sm:translate-y-0 sm:scale-95 sm:opacity-0"
        x-transition:enter-end="translate-y-0 sm:scale-100 sm:opacity-100"
        role="dialog"
        aria-modal="true"
        aria-labelledby="titulo-invitar"
        class="relative max-h-[90vh] w-full overflow-y-auto rounded-t-2xl bg-white shadow-xl sm:max-w-xl sm:rounded-2xl"
    >
        <div class="mx-auto mt-3 h-1 w-10 rounded-full bg-borde sm:hidden" aria-hidden="true"></div>
        <div class="flex items-center justify-between border-b border-borde px-4 py-4 sm:px-6">
            <h2 id="titulo-invitar" class="text-lg font-semibold text-texto">Invitar staff</h2>
            <button type="button" x-on:click="invitar = false" class="inline-flex size-11 items-center justify-center rounded-lg text-texto-secundario hover:bg-fondo focus-visible:outline-2 focus-visible:outline-verde-fiad">
                <x-icono nombre="cerrar" class="size-5" etiqueta="Cerrar" />
            </button>
        </div>

        <form method="POST" action="{{ route('administracion.staff.invitar') }}" novalidate>
            @csrf
            <div class="grid gap-5 px-4 py-5 sm:grid-cols-2 sm:px-6">
                <x-campo nombre="nombre" etiqueta="Nombre(s)" bolsa="invitar" autocompletar="off" requerido class="sm:col-span-2" />
                <x-campo nombre="apellido_paterno" etiqueta="Apellido paterno" bolsa="invitar" autocompletar="off" requerido />
                <x-campo nombre="apellido_materno" etiqueta="Apellido materno" bolsa="invitar" autocompletar="off" ayuda="Opcional." />
                <x-campo nombre="email" etiqueta="Correo electrónico" tipo="email" bolsa="invitar" autocompletar="off" requerido class="sm:col-span-2" />

                @if ($eventosPorComenzar->isNotEmpty())
                    <fieldset class="sm:col-span-2">
                        <legend class="text-sm font-medium text-texto">Asignar a eventos (opcional)</legend>
                        <div class="mt-1.5 grid gap-2">
                            @foreach ($eventosPorComenzar as $evento)
                                <label class="flex min-h-11 items-center gap-3 rounded-lg border border-borde px-3 py-2 text-sm has-focus-visible:outline-2 has-focus-visible:outline-verde-fiad">
                                    <input type="checkbox" name="eventos[]" value="{{ $evento->id }}" @checked(in_array($evento->id, (array) old('eventos', []))) class="size-5 shrink-0 rounded border-borde accent-verde-fiad">
                                    <span class="min-w-0 wrap-anywhere">
                                        {{ $evento->nombre }}
                                        <span class="block text-xs text-texto-secundario">{{ $evento->fechaParaMostrar() }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        @if ($errors->invitar->hasAny(['eventos', 'eventos.*']))
                            <p class="mt-1.5 flex items-center gap-1.5 text-sm text-error-oscuro">
                                <x-icono nombre="alerta" class="size-4" />
                                {{ $errors->invitar->first('eventos') ?: $errors->invitar->first('eventos.*') }}
                            </p>
                        @endif
                    </fieldset>
                @endif

                <p class="flex gap-3 rounded-lg bg-informativo-suave p-4 text-sm text-informativo-oscuro sm:col-span-2">
                    <x-icono nombre="info" class="mt-0.5 size-5 shrink-0" />
                    <span>{{ \App\Google\Google::estaConfigurado() ? 'Recibirá un correo para activar su cuenta con Google o con una contraseña.' : 'Recibirá un correo para crear su contraseña.' }} Solo verá datos de menores en los eventos asignados y mientras estén en curso.</span>
                </p>
            </div>

            <div class="flex flex-col gap-2 border-t border-borde px-4 py-4 sm:flex-row-reverse sm:px-6">
                <x-boton>Enviar invitación</x-boton>
                <x-boton tipo="button" variante="secundario" x-on:click="invitar = false">Cancelar</x-boton>
            </div>
        </form>
    </div>
</div>
