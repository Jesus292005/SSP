{{--
    Acciones de una fila de la lista de staff ($cuenta). Cada historia agrega las suyas, cada una
    con su @can, que también revisa el estado de la cuenta.
--}}
@can('darPermisosDeAdministradora', $cuenta)
    <x-boton :href="route('administracion.staff.suplencias.crear', $cuenta)" variante="secundario" class="col-span-2">Dar permisos de administradora</x-boton>
@endcan
