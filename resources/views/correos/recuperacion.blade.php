{{-- Correo 2: recuperación de contraseña (docs/correos.md; contracts/correos-y-comando.md). --}}
@component('correos.layout', ['titulo' => 'Crea una nueva contraseña', 'message' => $message ?? null])
    <p style="margin:0 0 12px;">Recibimos una solicitud para crear una nueva contraseña para tu cuenta.</p>
    @include('correos.boton', ['url' => $enlace, 'texto' => 'Crear nueva contraseña'])
    <p style="margin:0 0 12px;">El enlace vence en 60 minutos y solo se puede usar una vez.</p>
    <p style="margin:0;">Si no lo pediste, ignora este correo: tu contraseña no cambiará.</p>
@endcomponent
