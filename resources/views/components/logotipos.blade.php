@props(['tamano' => 'normal'])

{{-- Logotipos de la UABC y la FIAD sobre recuadros blancos, como en los diseños. --}}
<div data-componente="logotipos" {{ $attributes->class('flex items-center gap-2') }}>
    @foreach (['uabc' => 'UABC', 'fiad' => 'FIAD'] as $archivo => $nombre)
        <span @class([
            'flex items-center justify-center rounded-lg bg-white',
            'size-12 p-1.5' => $tamano === 'normal',
            'size-9 p-1' => $tamano === 'chico',
        ])>
            <img src="{{ asset('images/logos/'.$archivo.'.png') }}" alt="Logotipo de la {{ $nombre }}" class="h-full w-auto object-contain">
        </span>
    @endforeach
</div>
