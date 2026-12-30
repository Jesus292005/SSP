{{-- Opciones del menú "···" de un evento ($evento), cada una con su @can (FR-015). --}}
@can('editar', $evento)
    <a href="{{ route('administracion.eventos.editar', $evento) }}">Editar</a>
@endcan
@can('abrirInscripciones', $evento)
    <button type="button" x-on:click="cerrar(); $dispatch('abrir-confirmacion', 'abrir-{{ $evento->id }}')">Abrir inscripciones</button>
@endcan
@can('asignarStaff', $evento)
    <a href="{{ route('administracion.eventos.staff', $evento) }}">Asignar staff</a>
@endcan
@can('cancelar', $evento)
    <a href="{{ route('administracion.eventos.cancelar', $evento) }}" class="text-error-oscuro!">Cancelar evento</a>
@endcan
@can('eliminar', $evento)
    <button type="button" class="text-error-oscuro!" x-on:click="cerrar(); $dispatch('abrir-confirmacion', 'eliminar-{{ $evento->id }}')">Eliminar</button>
@endcan
