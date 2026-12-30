{{-- Correo 9: asignación a un evento (docs/correos.md; 007, contracts/correos.md). --}}
@component('correos.layout', ['titulo' => 'Te asignaron al '.$nombre, 'message' => $message ?? null])
    <p style="margin:0 0 12px;">Hola:</p>
    <p style="margin:0 0 12px;">La administradora te asignó para apoyar en este evento.</p>
    @include('correos.datos-del-evento')
    <p style="margin:0 0 12px;">Podrás ver los datos de los menores solo cuando la administradora comience el evento.</p>
    @include('correos.boton', ['url' => $enlace, 'texto' => 'Ver mis eventos'])
@endcomponent
