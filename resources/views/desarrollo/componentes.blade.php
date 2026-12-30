{{-- Catálogo de componentes (FR-030). Diseños: admin/14_Avisos-y-confirmaciones.png y admin/M14. --}}
<x-layouts.publico titulo="Componentes" ancho="amplio">
    <div class="text-left">
        <h1 class="text-2xl font-bold text-texto">Componentes</h1>
        <p class="mt-1 text-sm text-texto-secundario">Todas las variantes de los componentes comunes. Solo existe en el entorno local.</p>

        <div class="mt-8 grid gap-8 lg:grid-cols-2">
            <section aria-labelledby="sec-avisos" class="rounded-2xl border border-borde bg-white p-6">
                <h2 id="sec-avisos" class="text-lg font-semibold">Avisos breves</h2>
                <p class="mt-1 text-sm text-texto-secundario">Se quitan solos a los 5 segundos y no mueven el foco.</p>
                <div class="mt-4 flex flex-wrap gap-2">
                    <x-boton tipo="button" variante="secundario" x-data x-on:click="$dispatch('aviso', { tipo: 'exito', titulo: 'Llegada registrada', texto: 'Sofía Ramírez Castro · 09:04' })">Éxito</x-boton>
                    <x-boton tipo="button" variante="secundario" x-data x-on:click="$dispatch('aviso', { tipo: 'error', titulo: 'No se puede marcar la llegada', texto: 'Primero valida el consentimiento.' })">Error</x-boton>
                    <x-boton tipo="button" variante="secundario" x-data x-on:click="$dispatch('aviso', { tipo: 'advertencia', titulo: 'Evento lleno', texto: 'Las nuevas confirmaciones entran a la lista de espera.' })">Advertencia</x-boton>
                    <x-boton tipo="button" variante="secundario" x-data x-on:click="$dispatch('aviso', { tipo: 'informativo', titulo: 'Invitación enviada', texto: 'Le llegará un correo para activar su cuenta.' })">Informativo</x-boton>
                    <x-boton tipo="button" variante="secundario" x-data x-on:click="['exito', 'advertencia', 'informativo'].forEach((tipo, i) => $dispatch('aviso', { tipo, titulo: 'Aviso ' + (i + 1), texto: 'Tres seguidos' }))">Tres seguidos</x-boton>
                </div>
            </section>

            <section aria-labelledby="sec-confirmaciones" class="rounded-2xl border border-borde bg-white p-6">
                <h2 id="sec-confirmaciones" class="text-lg font-semibold">Confirmaciones</h2>
                <p class="mt-1 text-sm text-texto-secundario">Escape, "Cancelar" o un clic fuera las cierran sin enviar.</p>
                <div class="mt-4 flex flex-wrap gap-2">
                    <x-boton tipo="button" x-data x-on:click="$dispatch('abrir-confirmacion', 'ejemplo-normal')">Abrir confirmación</x-boton>
                    <x-boton tipo="button" variante="destructivo" x-data x-on:click="$dispatch('abrir-confirmacion', 'ejemplo-destructiva')">Abrir confirmación destructiva</x-boton>
                </div>
                <x-confirmacion
                    id="ejemplo-normal"
                    titulo="¿Comenzar el evento?"
                    texto="Las personas de staff asignadas podrán ver los datos de los menores hasta que finalice el evento."
                    :accion="route('desarrollo.componentes.confirmar')"
                    boton="Comenzar evento"
                />
                <x-confirmacion
                    id="ejemplo-destructiva"
                    titulo="¿Desactivar la cuenta?"
                    texto="No podrá iniciar sesión ni ver eventos. Puedes reactivarla después."
                    :accion="route('desarrollo.componentes.confirmar')"
                    metodo="DELETE"
                    boton="Desactivar"
                    destructiva
                />
            </section>

            <section aria-labelledby="sec-botones" class="rounded-2xl border border-borde bg-white p-6">
                <h2 id="sec-botones" class="text-lg font-semibold">Botones</h2>
                <div class="mt-4 flex flex-wrap gap-2">
                    <x-boton tipo="button">Principal</x-boton>
                    <x-boton tipo="button" variante="secundario">Secundario</x-boton>
                    <x-boton tipo="button" variante="destructivo">Destructivo</x-boton>
                    <x-boton tipo="button" deshabilitado>Deshabilitado</x-boton>
                    <x-boton :href="route('desarrollo.componentes')" variante="secundario">Enlace</x-boton>
                </div>
                <x-boton tipo="button" ancho-completo class="mt-3">Ancho completo</x-boton>
                <x-separador class="my-4">o</x-separador>
                <x-boton-google :accion="route('google.continuar')" :origen="\App\Enums\OrigenConGoogle::IniciarSesion" ayuda="Necesita las credenciales de Google" />
            </section>

            <section aria-labelledby="sec-campos" class="rounded-2xl border border-borde bg-white p-6">
                <h2 id="sec-campos" class="text-lg font-semibold">Campos</h2>
                <div class="mt-4 space-y-4">
                    <x-campo nombre="ejemplo_nombre" etiqueta="Nombre" ayuda="Como aparece en la identificación." requerido />
                    <x-campo nombre="ejemplo_correo" etiqueta="Correo" tipo="email" valor="persona@example.com" />
                    <x-campo nombre="ejemplo_texto" etiqueta="Texto largo" tipo="textarea" ejemplo="Describe la temática y las actividades." />
                    <x-seleccion nombre="ejemplo_seleccion" etiqueta="Lista desplegable" :opciones="['Staff' => ['1' => 'Ana Robles'], 'Padres' => ['2' => 'Luis Vega']]" vacia="Todas" />
                </div>
            </section>

            <section aria-labelledby="sec-estados" class="rounded-2xl border border-borde bg-white p-6">
                <h2 id="sec-estados" class="text-lg font-semibold">Colores de estado</h2>
                <div class="mt-4 flex flex-wrap gap-2">
                    <x-etiqueta-estado color="verde">En curso / Entregado</x-etiqueta-estado>
                    <x-etiqueta-estado color="ambar">Pendiente / Atención</x-etiqueta-estado>
                    <x-etiqueta-estado color="rojo">Alergia / Error</x-etiqueta-estado>
                    <x-etiqueta-estado color="azul">Informativo</x-etiqueta-estado>
                    <x-etiqueta-estado color="gris">Neutro / Borrador</x-etiqueta-estado>
                </div>
            </section>

            <section aria-labelledby="sec-eventos" class="rounded-2xl border border-borde bg-white p-6">
                <h2 id="sec-eventos" class="text-lg font-semibold">Fecha de evento y menú de acciones</h2>
                <div class="mt-4 flex flex-wrap items-center gap-3">
                    <x-fecha-de-evento :fecha="today()" tono="fuerte" />
                    <x-fecha-de-evento :fecha="today()" tono="suave" />
                    <x-fecha-de-evento :fecha="today()" />
                    <x-menu-de-acciones id="menu-ejemplo" etiqueta="Más opciones del ejemplo">
                        <a href="{{ route('desarrollo.componentes') }}">Un enlace</a>
                        <button type="button" x-on:click="cerrar(); $dispatch('abrir-confirmacion', 'ejemplo-normal')">Abrir una confirmación</button>
                    </x-menu-de-acciones>
                </div>
            </section>

            <section aria-labelledby="sec-vacio">
                <h2 id="sec-vacio" class="sr-only">Estado vacío</h2>
                <x-estado-vacio
                    icono="calendario"
                    titulo="No hay evento en curso"
                    texto="El próximo evento es el viernes 27 de noviembre de 2026."
                    accion-texto="Ver eventos"
                    :accion-href="route('desarrollo.componentes')"
                />
            </section>

            <section aria-labelledby="sec-iconos" class="rounded-2xl border border-borde bg-white p-6 lg:col-span-2">
                <h2 id="sec-iconos" class="text-lg font-semibold">Íconos</h2>
                <ul class="mt-4 grid grid-cols-3 gap-4 sm:grid-cols-7">
                    @foreach (['inicio', 'calendario', 'personas', 'insignia', 'grafica', 'documento', 'usuario', 'salir', 'menu', 'cerrar', 'palomita', 'alerta', 'triangulo-alerta', 'info', 'correo', 'mas', 'puntos', 'candado', 'desplegar'] as $icono)
                        <li class="flex flex-col items-center gap-1 text-xs text-texto-secundario">
                            <x-icono :nombre="$icono" class="size-6 text-texto" />
                            {{ $icono }}
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>
    </div>
</x-layouts.publico>
