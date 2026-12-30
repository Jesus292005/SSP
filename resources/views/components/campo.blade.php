<div {{ $attributes->class('flex flex-col gap-1.5') }}>
    <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
        <label for="{{ $id }}" class="text-sm font-medium text-texto">
            {{ $etiqueta }}
            @if ($requerido)
                <span class="text-error" aria-hidden="true">*</span>
            @endif
        </label>
        @isset($junto_a_etiqueta)
            {{ $junto_a_etiqueta }}
        @endisset
    </div>
    @if ($tipo === 'textarea')
        <textarea
            id="{{ $id }}"
            name="{{ $nombre }}"
            rows="3"
            @if ($ejemplo) placeholder="{{ $ejemplo }}" @endif
            @if ($autocompletar) autocomplete="{{ $autocompletar }}" @endif
            @if ($requerido) required @endif
            @if ($error) aria-invalid="true" @endif
            @if ($describidoPor()) aria-describedby="{{ $describidoPor() }}" @endif
            @class([
                'rounded-lg border bg-white px-3 py-2.5 text-base text-texto',
                'focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-verde-fiad',
                'border-borde' => ! $error,
                'border-error' => $error,
            ])
        >{{ $valorActual }}</textarea>
    @else
        <input
            id="{{ $id }}"
            name="{{ $nombre }}"
            type="{{ $tipo }}"
            @if ($valorActual !== null) value="{{ $valorActual }}" @endif
            @if ($ejemplo) placeholder="{{ $ejemplo }}" @endif
            @if ($autocompletar) autocomplete="{{ $autocompletar }}" @endif
            @if ($requerido) required @endif
            @if ($error) aria-invalid="true" @endif
            @if ($describidoPor()) aria-describedby="{{ $describidoPor() }}" @endif
            @class([
                'min-h-11 rounded-lg border bg-white px-3 text-base text-texto',
                'focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-verde-fiad',
                'border-borde' => ! $error,
                'border-error' => $error,
            ])
        >
    @endif
    @if ($ayuda)
        <p id="{{ $id }}-ayuda" class="text-sm text-texto-secundario">{{ $ayuda }}</p>
    @endif
    @if ($error)
        <p id="{{ $id }}-error" class="flex items-center gap-1.5 text-sm text-error-oscuro">
            <x-icono nombre="alerta" class="size-4" />
            {{ $error }}
        </p>
    @endif
</div>
