<fieldset {{ $attributes }} @if ($error) aria-describedby="staff-error" @endif>
    <legend class="text-sm font-medium text-texto">Staff asignado</legend>
    @if ($opciones === [])
        <p class="mt-1.5 text-sm text-texto-secundario">Todavía no hay personas de staff que asignar. Puedes guardar el evento sin staff.</p>
    @else
        <div class="mt-1.5 grid gap-2 sm:grid-cols-2">
            @foreach ($opciones as $opcion)
                <label class="flex min-h-11 items-center gap-3 rounded-lg border border-borde bg-white px-3 py-2 text-sm has-focus-visible:outline-2 has-focus-visible:outline-verde-fiad">
                    <input type="checkbox" name="staff[]" value="{{ $opcion['id'] }}" @checked($opcion['marcada']) class="size-5 shrink-0 rounded border-borde accent-verde-fiad">
                    <span class="min-w-0 wrap-anywhere">
                        {{ $opcion['nombre'] }}
                        @if ($opcion['invitada'])
                            <span class="block text-xs text-texto-secundario">Invitación enviada</span>
                        @endif
                    </span>
                </label>
            @endforeach
        </div>
    @endif
    @if ($error)
        <p id="staff-error" class="mt-1.5 flex items-center gap-1.5 text-sm text-error-oscuro">
            <x-icono nombre="alerta" class="size-4" />
            {{ $error }}
        </p>
    @endif
</fieldset>
