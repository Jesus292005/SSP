<div {{ $attributes->class('flex min-w-0 flex-col gap-1.5') }}>
    <label for="{{ $id }}" class="text-sm font-medium text-texto">{{ $etiqueta }}</label>
    <select
        id="{{ $id }}"
        name="{{ $nombre }}"
        @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
        @class([
            'min-h-11 w-full rounded-lg border bg-white px-3 text-base text-texto',
            'focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-verde-fiad',
            'border-borde' => ! $error,
            'border-error' => $error,
        ])
    >
        @if ($vacia !== null)
            <option value="">{{ $vacia }}</option>
        @endif
        @foreach ($opciones as $valor => $opcion)
            @if (is_array($opcion))
                <optgroup label="{{ $valor }}">
                    @foreach ($opcion as $valorDelGrupo => $texto)
                        <option value="{{ $valorDelGrupo }}" @selected($esLaElegida($valorDelGrupo))>{{ $texto }}</option>
                    @endforeach
                </optgroup>
            @else
                <option value="{{ $valor }}" @selected($esLaElegida($valor))>{{ $opcion }}</option>
            @endif
        @endforeach
    </select>
    @if ($error)
        <p id="{{ $id }}-error" class="flex items-center gap-1.5 text-sm text-error-oscuro">
            <x-icono nombre="alerta" class="size-4" />
            {{ $error }}
        </p>
    @endif
</div>
