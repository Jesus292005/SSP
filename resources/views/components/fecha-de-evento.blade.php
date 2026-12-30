@props(['fecha', 'tono' => 'gris'])

{{--
    Cuadro con el mes y el día de un evento ("OCT 30"; 007, diseños admin/04, staff/S01 y padres/P07).
    tono: "fuerte" (en curso), "suave" (inscripciones abiertas) o "gris". La fecha completa va para
    los lectores de pantalla.
--}}
<time datetime="{{ $fecha->format('Y-m-d') }}" {{ $attributes->class([
    'flex size-14 shrink-0 flex-col items-center justify-center rounded-lg',
    'bg-verde-fiad text-white' => $tono === 'fuerte',
    'bg-exito-suave text-exito-oscuro' => $tono === 'suave',
    'bg-neutro-suave text-neutro-oscuro' => $tono === 'gris',
]) }}>
    <span class="text-[11px] font-semibold uppercase" aria-hidden="true">{{ rtrim($fecha->translatedFormat('M'), '.') }}</span>
    <span class="text-xl leading-tight font-bold" aria-hidden="true">{{ $fecha->format('j') }}</span>
    <span class="sr-only">{{ $fecha->translatedFormat('l j \d\e F \d\e Y') }}</span>
</time>
