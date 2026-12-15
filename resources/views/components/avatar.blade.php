@props(['usuario', 'tamano' => 'normal'])

{{-- Círculo con las iniciales. aria-hidden: el nombre completo ya aparece al lado. --}}
<span
    aria-hidden="true"
    {{ $attributes->class([
        'inline-flex shrink-0 items-center justify-center rounded-full bg-verde-fiad-suave font-semibold text-verde-fiad',
        'size-9 text-sm' => $tamano === 'normal',
        'size-8 text-xs' => $tamano === 'chico',
    ]) }}
>{{ $usuario->iniciales() }}</span>
