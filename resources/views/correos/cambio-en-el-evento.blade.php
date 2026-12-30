{{-- Correo 8: cambio en el evento (docs/correos.md; 007, contracts/correos.md). --}}
@component('correos.layout', ['titulo' => 'Cambio en el '.$nombre, 'message' => $message ?? null])
    <p style="margin:0 0 12px;">Hola:</p>
    <p style="margin:0 0 12px;">{{ $paraStaff ? 'Cambiaron estos datos de un evento en el que apoyas.' : 'Cambiaron estos datos de un evento en el que tienes hijos inscritos.' }}</p>
    @foreach ($cambios as $cambio)
        <p style="margin:0 0 12px;">
            <strong>{{ $cambio['dato'] }}</strong><br>
            Antes: {{ $cambio['antes'] }}<br>
            Ahora: <strong>{{ $cambio['despues'] }}</strong>
        </p>
    @endforeach
    @unless ($paraStaff)
        <p style="margin:0 0 12px;">Si ya no pueden asistir, entra a “Eventos” y desconfirma la asistencia para liberar el lugar.</p>
    @endunless
    @include('correos.boton', ['url' => $enlace, 'texto' => $paraStaff ? 'Ver mis eventos' : 'Ver evento'])
@endcomponent
