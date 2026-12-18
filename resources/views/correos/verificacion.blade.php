{{-- Correo 1: verificación de correo (docs/correos.md; contracts/correos-y-comando.md). --}}
@component('correos.layout', ['titulo' => 'Confirma tu correo', 'message' => $message ?? null])
    <p style="margin:0 0 12px;">Hola, {{ $cuenta->nombre }}:</p>
    <p style="margin:0 0 12px;">Gracias por crear tu cuenta. Confirma que este correo es tuyo para entrar al sistema. Así protegemos los datos de las niñas y los niños inscritos.</p>
    @include('correos.boton', ['url' => $enlace, 'texto' => 'Verificar mi correo'])
    <p style="margin:0;">El enlace vence en 24 horas. Si no creaste una cuenta, ignora este correo.</p>
@endcomponent
