{{-- Correo 3: invitación de staff (docs/correos.md; contracts/correos.md). --}}
@component('correos.layout', ['titulo' => 'Te invitaron como staff del programa', 'message' => $message ?? null])
    <p style="margin:0 0 12px;">Hola, {{ $nombre }}:</p>
    <p style="margin:0 0 12px;">{{ $nombreDeQuienInvita }} te invitó a participar como staff del programa.</p>
    <p style="margin:0 0 12px;">Como staff, apoyarás en los eventos que te asignen y podrás ver los datos de los menores de esos eventos solo mientras estén en curso.</p>
    @if (\App\Google\Google::estaConfigurado())
        <p style="margin:0 0 12px;">Puedes activar tu cuenta con Google o creando una contraseña.</p>
    @endif
    @include('correos.boton', ['url' => $enlace, 'texto' => 'Activar mi cuenta'])
    <p style="margin:0;">Este enlace vence el {{ $expiraEn }} y solo sirve una vez.</p>
@endcomponent
