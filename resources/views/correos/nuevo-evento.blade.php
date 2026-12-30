{{-- Correo 4: nuevo evento (docs/correos.md; 007, contracts/correos.md). --}}
@component('correos.layout', ['titulo' => 'Nuevo evento: '.$nombre, 'message' => $message ?? null])
    <p style="margin:0 0 12px;">Hola:</p>
    <p style="margin:0 0 12px;">Ya puedes confirmar la asistencia de tus hijos al siguiente evento.</p>
    @include('correos.datos-del-evento')
    @if ($tematica)
        <p style="margin:0 0 12px;"><strong>Temática y actividades:</strong><br>{!! nl2br(e($tematica)) !!}</p>
    @endif
    @if ($queLlevar)
        <p style="margin:0 0 12px;"><strong>Qué llevar:</strong><br>{!! nl2br(e($queLlevar)) !!}</p>
    @endif
    <p style="margin:0 0 12px;"><strong>Lugares disponibles:</strong> {{ $lugaresDisponibles }}</p>
    <p style="margin:0 0 12px;">Recuerda descargar el consentimiento, firmarlo y entregarlo el día del evento.</p>
    @include('correos.boton', ['url' => $enlace, 'texto' => 'Confirmar asistencia'])
    <p style="margin:0;font-size:13px;color:#545a56;"><a href="{{ $enlaceDeAvisos }}" style="color:#545a56;">Dejar de recibir avisos de nuevos eventos</a></p>
@endcomponent
