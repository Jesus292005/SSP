{{-- Contenido común de las páginas de error. Sin datos de la excepción ni de la petición (FR-052). --}}
@if ($usuario)
    <x-layouts.app :titulo="$titulo">
        <x-estado-vacio
            class="mt-2 lg:mt-10"
            :icono="$icono"
            :titulo="$titulo"
            :texto="$texto"
            :accion-texto="$enlaceTexto"
            :accion-href="$enlaceHref"
        />
    </x-layouts.app>
@else
    <x-layouts.publico :titulo="$titulo">
        <x-estado-vacio
            :icono="$icono"
            :titulo="$titulo"
            :texto="$texto"
            :accion-texto="$enlaceTexto"
            :accion-href="$enlaceHref"
        />
    </x-layouts.publico>
@endif
