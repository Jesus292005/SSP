{{-- Ventanas de confirmación de un evento ($evento). Van fuera del menú "···" (ver menu-de-acciones). --}}
@can('abrirInscripciones', $evento)
    <x-confirmacion
        :id="'abrir-'.$evento->id"
        titulo="¿Abrir inscripciones?"
        :texto="'Los padres podrán ver el '.$evento->nombre.' y confirmar asistencia. Se les avisará por correo, igual que al staff asignado.'"
        :accion="route('administracion.eventos.abrir', $evento)"
        boton="Abrir inscripciones"
    />
@endcan
@can('eliminar', $evento)
    <x-confirmacion
        :id="'eliminar-'.$evento->id"
        titulo="¿Eliminar el evento?"
        :texto="'Se borrará el '.$evento->nombre.' con su staff asignado. No se puede deshacer.'"
        :accion="route('administracion.eventos.eliminar', $evento)"
        metodo="DELETE"
        boton="Eliminar"
        destructiva
    />
@endcan
