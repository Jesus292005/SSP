{{-- Correo 10: nombramiento como suplente (docs/correos.md; contracts/correos.md). --}}
@component('correos.layout', ['titulo' => 'Tienes permisos de administradora', 'message' => $message ?? null])
    <p style="margin:0 0 12px;">Hola, {{ $nombre }}:</p>
    <p style="margin:0 0 12px;">{{ $nombreDeQuienNombra }} te dio permisos de administradora del {{ $inicio }} al {{ $fin }}.</p>
    <p style="margin:0 0 8px;">Durante ese periodo podrás gestionar los eventos, el directorio de menores, la lista de espera, los vínculos, la asignación de staff, las listas de asistencia y los reportes.</p>
    <p style="margin:0 0 12px;">No podrás nombrar suplentes, gestionar cuentas de staff ni consultar la auditoría.</p>
    <p style="margin:0 0 12px;">Los permisos vencen solos al terminar el periodo.</p>
    @include('correos.boton', ['url' => $enlace, 'texto' => 'Iniciar sesión'])
@endcomponent
