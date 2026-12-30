{{--
    Mi cuenta del padre (002, historia 4; diseños padres/P11 y padres/MP11). Tres formularios
    independientes: datos de contacto, avisos y contraseña. El cambio de contraseña usa la bolsa
    de errores "cambiarContrasena" porque también tiene un campo contrasena_actual. Una cuenta que solo usa
    Google ve "Crear contraseña" y no puede cambiar su correo (004, FR-020).
--}}
<x-layouts.app titulo="Mi cuenta">
    <h1 class="text-2xl font-bold text-texto sm:text-3xl">Mi cuenta</h1>
    <p class="mt-1 text-sm text-texto-secundario sm:text-base">Tus datos de contacto. Los usamos solo para avisarte sobre los eventos de tus hijos.</p>

    <div class="mt-6 grid max-w-3xl gap-6">
        <section class="rounded-xl border border-borde bg-white p-5 sm:p-6" aria-labelledby="titulo-datos">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 id="titulo-datos" class="text-lg font-semibold">Datos de contacto</h2>
                @if ($cuenta->hasVerifiedEmail())
                    <x-etiqueta-estado color="verde">Correo verificado</x-etiqueta-estado>
                @endif
            </div>

            @if ($cuenta->correo_pendiente !== null)
                <div class="mt-4 rounded-lg bg-advertencia-suave p-4 text-sm" role="status">
                    <p class="font-semibold">Falta verificar tu correo nuevo</p>
                    <p class="mt-1">Abre el enlace que enviamos a <strong class="wrap-anywhere">{{ $cuenta->correo_pendiente }}</strong>. Mientras tanto, sigues usando <strong class="wrap-anywhere">{{ $cuenta->email }}</strong> para entrar y recibir avisos.</p>
                    <div class="mt-3 flex flex-col gap-2 sm:flex-row">
                        <form method="POST" action="{{ route('familias.mi-cuenta.correo.reenviar') }}">
                            @csrf
                            <x-boton variante="secundario" ancho-completo>Reenviar correo</x-boton>
                        </form>
                        <form method="POST" action="{{ route('familias.mi-cuenta.correo.cancelar') }}">
                            @csrf
                            @method('DELETE')
                            <x-boton variante="secundario" ancho-completo>Cancelar cambio</x-boton>
                        </form>
                    </div>
                </div>
            @endif

            <form method="POST" action="{{ route('familias.mi-cuenta.datos') }}" class="mt-5 grid gap-5 sm:grid-cols-2" novalidate>
                @csrf
                @method('PUT')
                <x-campo nombre="nombre" etiqueta="Nombre(s)" :valor="$cuenta->nombre" autocompletar="given-name" requerido />
                <x-campo nombre="apellido_paterno" etiqueta="Apellido paterno" :valor="$cuenta->apellido_paterno" autocompletar="family-name" requerido />
                <x-campo nombre="apellido_materno" etiqueta="Apellido materno" :valor="$cuenta->apellido_materno" ayuda="Opcional." />
                <x-campo nombre="telefono" etiqueta="Teléfono" tipo="tel" :valor="$cuenta->telefono" autocompletar="tel" ayuda="10 dígitos." requerido />
                @if ($cuenta->tieneContrasena())
                    <x-campo nombre="email" etiqueta="Correo electrónico" tipo="email" :valor="$cuenta->email" autocompletar="email" requerido class="sm:col-span-2" />
                    <x-campo nombre="contrasena_actual" etiqueta="Contraseña actual" tipo="password" autocompletar="current-password" ayuda="Solo si cambias tu correo. Seguirás usando el actual hasta que verifiques el nuevo." class="sm:col-span-2" />
                @else
                    <div class="flex flex-col gap-1.5 sm:col-span-2">
                        <label for="correo-fijo" class="text-sm font-medium text-texto">Correo electrónico</label>
                        <input id="correo-fijo" type="email" name="email" value="{{ $cuenta->email }}" readonly aria-describedby="correo-fijo-ayuda" class="min-h-11 rounded-lg border border-borde bg-fondo px-3 text-base text-texto-secundario">
                        <p id="correo-fijo-ayuda" class="text-sm text-texto-secundario">Para cambiarlo, primero crea una contraseña.</p>
                        @error('email')
                            <p class="text-sm text-error-oscuro">{{ $message }}</p>
                        @enderror
                    </div>
                @endif
                <div class="sm:col-span-2">
                    <x-boton ancho-completo>Guardar cambios</x-boton>
                </div>
            </form>
        </section>

        <section class="rounded-xl border border-borde bg-white p-5 sm:p-6" aria-labelledby="titulo-avisos">
            <h2 id="titulo-avisos" class="text-lg font-semibold">Avisos de nuevos eventos</h2>

            <form method="POST" action="{{ route('familias.mi-cuenta.avisos') }}" class="mt-4 flex flex-col gap-4" novalidate>
                @csrf
                @method('PUT')
                <input type="hidden" name="recibe_avisos" value="0">
                <label class="flex min-h-11 items-start gap-3">
                    <input
                        type="checkbox"
                        name="recibe_avisos"
                        value="1"
                        @checked(old('recibe_avisos', $cuenta->recibe_avisos))
                        class="mt-0.5 size-5 shrink-0 rounded border-borde accent-verde-fiad"
                    >
                    <span>
                        <span class="font-medium">Avisarme por correo cuando se publique un evento</span>
                        <span class="mt-1 block text-sm text-texto-secundario">Puedes desactivarlos sin borrar tu cuenta.</span>
                    </span>
                </label>
                @error('recibe_avisos')
                    <p class="text-sm text-error-oscuro">{{ $message }}</p>
                @enderror
                <x-boton variante="secundario" ancho-completo>Guardar</x-boton>
            </form>
        </section>

        <section class="rounded-xl border border-borde bg-white p-5 sm:p-6" aria-labelledby="titulo-contrasena">
            @if ($cuenta->tieneContrasena())
                <h2 id="titulo-contrasena" class="text-lg font-semibold">Cambiar contraseña</h2>

                <form method="POST" action="{{ route('familias.mi-cuenta.contrasena') }}" class="mt-5 flex flex-col gap-5" novalidate>
                    @csrf
                    @method('PUT')
                    <x-campo nombre="contrasena_actual" bolsa="cambiarContrasena" etiqueta="Contraseña actual" tipo="password" autocompletar="current-password" requerido />
                    <x-campo nombre="password" bolsa="cambiarContrasena" etiqueta="Nueva contraseña" tipo="password" autocompletar="new-password" ayuda="Mínimo 8 caracteres." requerido />
                    <x-campo nombre="password_confirmation" bolsa="cambiarContrasena" etiqueta="Repetir nueva contraseña" tipo="password" autocompletar="new-password" requerido />
                    <x-boton variante="secundario" ancho-completo>Cambiar contraseña</x-boton>
                </form>
            @else
                <h2 id="titulo-contrasena" class="text-lg font-semibold">Crear contraseña</h2>
                <p class="mt-2 text-sm text-texto-secundario">Entras con "Continuar con Google". Si también quieres entrar con contraseña o cambiar tu correo, te enviamos un enlace para crear una.</p>

                <form method="POST" action="{{ route('familias.mi-cuenta.crear-contrasena') }}" class="mt-5">
                    @csrf
                    <x-boton variante="secundario" ancho-completo>Enviarme el enlace</x-boton>
                </form>
            @endif
        </section>

        <section class="rounded-xl border border-borde bg-white p-5 sm:p-6" aria-labelledby="titulo-privacidad">
            <h2 id="titulo-privacidad" class="text-lg font-semibold">Privacidad</h2>
            <p class="mt-3 text-sm text-texto-secundario">
                Los datos de tus hijos solo los ve la administradora y el staff asignado al evento, mientras está en curso.
                [Aviso de privacidad y tiempo de conservación de los datos: pendientes de confirmar con la encargada.]
            </p>
        </section>
    </div>
</x-layouts.app>
