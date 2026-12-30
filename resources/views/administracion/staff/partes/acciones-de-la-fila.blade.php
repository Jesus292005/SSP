{{--
    Acciones de una fila de la lista de staff ($cuenta), en el orden de los diseños admin/11 y M11.
    Cada una con su @can, que también revisa el estado de la cuenta. tiene_suplencia llega cargado
    desde StaffController@index (withExists).
--}}
@can('editar', $cuenta)
    <x-boton :href="route('administracion.staff.editar', $cuenta)" variante="secundario">Editar</x-boton>
@endcan
@can('reenviarInvitacion', $cuenta)
    <form method="POST" action="{{ route('administracion.staff.reenviar-invitacion', $cuenta) }}" class="contents">
        @csrf
        <x-boton variante="secundario">Reenviar invitación</x-boton>
    </form>
@endcan
@can('desactivar', $cuenta)
    <x-boton tipo="button" variante="secundario" class="text-error-oscuro!" x-data x-on:click="$dispatch('abrir-confirmacion', 'desactivar-{{ $cuenta->id }}')">Desactivar</x-boton>
    <x-confirmacion
        id="desactivar-{{ $cuenta->id }}"
        titulo="¿Desactivar la cuenta?"
        :texto="$cuenta->nombreCompleto().' ya no podrá entrar y sus sesiones abiertas se cerrarán. Se quitará de los eventos que no han comenzado.'.($cuenta->tiene_suplencia ? ' '.$cuenta->nombreCompleto().' perderá también sus permisos de administradora.' : '').' Puedes reactivarla después, pero tendrás que asignarle eventos de nuevo.'"
        :accion="route('administracion.staff.desactivar', $cuenta)"
        metodo="PUT"
        boton="Desactivar"
        destructiva
    />
@endcan
@can('reactivar', $cuenta)
    <x-boton tipo="button" variante="secundario" x-data x-on:click="$dispatch('abrir-confirmacion', 'reactivar-{{ $cuenta->id }}')">Reactivar</x-boton>
    <x-confirmacion
        id="reactivar-{{ $cuenta->id }}"
        titulo="¿Reactivar la cuenta?"
        :texto="$cuenta->nombreCompleto().' podrá volver a entrar con su contraseña. Sus permisos de administradora anteriores no vuelven.'"
        :accion="route('administracion.staff.reactivar', $cuenta)"
        metodo="PUT"
        boton="Reactivar"
    />
@endcan
@can('cancelarInvitacion', $cuenta)
    <x-boton tipo="button" variante="secundario" class="text-error-oscuro!" x-data x-on:click="$dispatch('abrir-confirmacion', 'cancelar-invitacion-{{ $cuenta->id }}')">Cancelar invitación</x-boton>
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
@can('darPermisosDeAdministradora', $cuenta)
    <x-boton :href="route('administracion.staff.suplencias.crear', $cuenta)" variante="secundario" class="col-span-2">Dar permisos de administradora</x-boton>
@endcan
