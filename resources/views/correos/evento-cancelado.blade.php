{{-- Correo 6: evento cancelado (docs/correos.md; 007, contracts/correos.md). --}}
@component('correos.layout', ['titulo' => 'Se canceló el '.$nombre, 'message' => $message ?? null])
    <p style="margin:0 0 12px;">Hola:</p>
    <p style="margin:0 0 12px;">Te avisamos que se canceló el {{ $nombre }}, programado para el {{ Str::lcfirst($fecha) }}.</p>
    @if ($mensaje)
        <p style="margin:0 0 4px;"><strong>Mensaje de la administradora:</strong></p>
        <p style="margin:0 0 12px;padding:12px 16px;background-color:#f3f4f6;border-radius:8px;">{!! nl2br(e($mensaje)) !!}</p>
    @endif
@endcomponent
