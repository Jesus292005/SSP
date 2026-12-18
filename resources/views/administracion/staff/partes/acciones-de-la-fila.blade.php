{{--
    Acciones de una fila de la lista de staff ($cuenta). Cada historia agrega las suyas, cada una
    con su @can, que también revisa el estado de la cuenta.
--}}
@can('darPermisosDeAdministradora', $cuenta)
    <x-boton :href="route('administracion.staff.suplencias.crear', $cuenta)" variante="secundario" class="col-span-2">Dar permisos de administradora</x-boton>
@endcan
@can('reenviarInvitacion', $cuenta)
    <form method="POST" action="{{ route('administracion.staff.reenviar-invitacion', $cuenta) }}" class="contents">
        @csrf
        <x-boton variante="secundario">Reenviar invitación</x-boton>
    </form>
@endcan
@can('cancelarInvitacion', $cuenta)
    <x-boton tipo="button" variante="destructivo" x-data x-on:click="$dispatch('abrir-confirmacion', 'cancelar-invitacion-{{ $cuenta->id }}')">Cancelar invitación</x-boton>
    <x-confirmacion
        id="cancelar-invitacion-{{ $cuenta->id }}"
        titulo="¿Cancelar la invitación?"
        :texto="'Se borrará la cuenta de '.$cuenta->nombreCompleto().' y su enlace dejará de servir. Podrás volver a invitar ese correo.'"
        :accion="route('administracion.staff.cancelar-invitacion', $cuenta)"
        metodo="DELETE"
        boton="Cancelar invitación"
        destructiva
    />
@endcan
