<?php

use App\Http\Controllers\Acceso\CompletarRegistroController;
use App\Http\Controllers\Acceso\ComprobarVerificacionController;
use App\Http\Controllers\Acceso\CorregirCorreoController;
use App\Http\Controllers\Acceso\GoogleController;
use App\Http\Controllers\Acceso\NuevaContrasenaController;
use App\Http\Controllers\Acceso\RegistroController;
use App\Http\Controllers\Acceso\VerificarCorreoController;
use App\Http\Controllers\Administracion\AuditoriaController;
use App\Http\Controllers\Administracion\CancelarEventoController;
use App\Http\Controllers\Administracion\EventoController;
use App\Http\Controllers\Administracion\StaffController;
use App\Http\Controllers\Administracion\StaffDelEventoController;
use App\Http\Controllers\Administracion\SuplenciaController;
use App\Http\Controllers\CerrarSesionController;
use App\Http\Controllers\Familias\EventosController;
use App\Http\Controllers\Familias\MiCuentaController;
use App\Http\Controllers\InicioController;
use App\Http\Controllers\Staff\ActivarCuentaController;
use App\Http\Controllers\Staff\CuentaActivadaController;
use App\Http\Controllers\Staff\MisEventosController;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;
use Laravel\Fortify\Http\Controllers\EmailVerificationNotificationController;
use Laravel\Fortify\Http\Controllers\EmailVerificationPromptController;
use Laravel\Fortify\Http\Controllers\PasswordResetLinkController;

// Rutas de la 001 y la 002 (specs/<funcionalidad>/contracts/rutas.md).
//
// Fortify no registra sus rutas (FortifyServiceProvider): sus controladores se usan aquí con
// direcciones en español y con los nombres que el framework espera (login, password.*,
// verification.*). Cada página con sesión se autoriza en el servidor
// con el Gate acceder-como-rol; ocultar la opción del menú no basta (FR-019).
//
// El middleware `can` interpreta sus argumentos como nombres de parámetros de la ruta, no
// como texto. Por eso cada ruta fija el parámetro `rol` con defaults() y el middleware
// recibe `can:acceder-como-rol,rol`.

Route::get('/', [InicioController::class, 'raiz'])->name('raiz');

// Sin sesión. Con sesión, `guest` manda a la página inicial del rol (FR-009).
Route::middleware('guest')->group(function () {
    Route::get('/iniciar-sesion', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/iniciar-sesion', [AuthenticatedSessionController::class, 'store'])->name('login.store');

    Route::get('/crear-cuenta', [RegistroController::class, 'mostrar'])->name('registro');
    Route::post('/crear-cuenta', [RegistroController::class, 'guardar'])
        ->middleware('throttle:crear-cuenta')
        ->name('registro.guardar');

    // Recuperación de contraseña (research §4 y §5).
    Route::get('/recuperar-contrasena', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/recuperar-contrasena', [PasswordResetLinkController::class, 'store'])
        ->middleware('throttle:recuperar-contrasena')
        ->name('password.email');

    // "Continuar con Google" y "Completa tus datos" (004; contracts/rutas.md).
    Route::post('/continuar-con-google', [GoogleController::class, 'continuar'])
        ->middleware('throttle:google')
        ->name('google.continuar');
    Route::get('/google/regreso', [GoogleController::class, 'regresar'])->name('google.regreso');
    Route::get('/crear-cuenta/completar-datos', [CompletarRegistroController::class, 'mostrar'])
        ->middleware('cache.headers:private;no_store')
        ->name('registro.completar');
    Route::post('/crear-cuenta/completar-datos', [CompletarRegistroController::class, 'guardar'])
        ->middleware('throttle:crear-cuenta')
        ->name('registro.completar.guardar');
});

// Enlace del correo 2. Sin `guest`: también se abre con la sesión de la misma cuenta, para crear la
// primera contraseña desde "Mi cuenta"; con la de otra, el controlador pide cerrarla (004, FR-019a).
Route::middleware('cache.headers:private;no_store')->controller(NuevaContrasenaController::class)->group(function () {
    Route::get('/restablecer-contrasena/{token}', 'mostrar')->name('password.reset');
    Route::post('/restablecer-contrasena', 'guardar')->name('password.update');
});

// Activar la cuenta de staff desde el correo 3 (003; research §5). Sin `guest`: con una sesión
// iniciada el controlador avisa "Cierra sesión para activar otra cuenta". La firma la revisa el
// controlador para mostrar "Este enlace ya no es válido" en lugar de un 403.
Route::middleware(['throttle:activar-cuenta', 'cache.headers:private;no_store'])->controller(ActivarCuentaController::class)->group(function () {
    Route::get('/activar-cuenta/{token}', 'mostrar')->name('staff.activar');
    Route::post('/activar-cuenta/{token}', 'guardar')->name('staff.activar.guardar');
    Route::post('/activar-cuenta/{token}/google', 'continuarConGoogle')
        ->middleware('throttle:google')
        ->name('staff.activar.google');
});

// Con sesión. El navegador no guarda estas páginas: "atrás" después de cerrar sesión no
// muestra datos (FR-006; research §8).
Route::middleware(['auth', 'cache.headers:private;no_store'])->group(function () {
    Route::get('/administracion', [InicioController::class, 'provisional'])
        ->defaults('rol', 'administradora')
        ->middleware('can:acceder-como-rol,rol')
        ->name('administracion.inicio');

    // "Mis eventos" es la página inicial del staff (007, FR-022).
    Route::get('/staff', MisEventosController::class)
        ->defaults('rol', 'staff')
        ->middleware('can:acceder-como-rol,rol')
        ->name('staff.inicio');

    Route::get('/staff/cuenta-activada', CuentaActivadaController::class)
        ->defaults('rol', 'staff')
        ->middleware('can:acceder-como-rol,rol')
        ->name('staff.cuenta-activada');

    Route::get('/familias', [InicioController::class, 'provisional'])
        ->defaults('rol', 'padre')
        ->middleware(['can:acceder-como-rol,rol', 'verified'])
        ->name('familias.inicio');

    // Eventos con inscripciones abiertas y en curso (007, historia 2).
    Route::get('/familias/eventos', EventosController::class)
        ->defaults('rol', 'padre')
        ->middleware(['can:acceder-como-rol,rol', 'verified'])
        ->name('familias.eventos');

    // "Mi cuenta" del padre (002, historia 4).
    Route::middleware(['can:acceder-como-rol,rol', 'verified'])
        ->prefix('/familias/mi-cuenta')
        ->controller(MiCuentaController::class)
        ->group(function () {
            Route::get('/', 'mostrar')->defaults('rol', 'padre')->name('familias.mi-cuenta');
            Route::put('/datos', 'actualizarDatos')->defaults('rol', 'padre')->middleware('throttle:cambiar-correo')->name('familias.mi-cuenta.datos');
            Route::post('/correo/reenviar', 'reenviarCorreoPendiente')->defaults('rol', 'padre')->middleware('throttle:reenviar-verificacion')->name('familias.mi-cuenta.correo.reenviar');
            Route::delete('/correo', 'cancelarCambioDeCorreo')->defaults('rol', 'padre')->name('familias.mi-cuenta.correo.cancelar');
            Route::put('/contrasena', 'cambiarContrasena')->defaults('rol', 'padre')->name('familias.mi-cuenta.contrasena');
            Route::post('/crear-contrasena', 'enviarEnlaceParaCrearContrasena')
                ->defaults('rol', 'padre')
                ->middleware(['can:crear-contrasena-propia', 'throttle:recuperar-contrasena'])
                ->name('familias.mi-cuenta.crear-contrasena');
            Route::put('/avisos', 'cambiarAvisos')->defaults('rol', 'padre')->name('familias.mi-cuenta.avisos');
        });

    // Verificación del correo: solo padres (Gate verificar-correo-propio; research §6).
    Route::middleware('can:verificar-correo-propio')->group(function () {
        Route::get('/verificar-correo', EmailVerificationPromptController::class)->name('verification.notice');
        Route::get('/verificar-correo/comprobar', ComprobarVerificacionController::class)->name('verification.comprobar');
        Route::post('/verificar-correo/reenviar', [EmailVerificationNotificationController::class, 'store'])
            ->middleware('throttle:reenviar-verificacion')
            ->name('verification.send');
        Route::get('/verificar-correo/corregir', [CorregirCorreoController::class, 'mostrar'])->name('verification.corregir');
        Route::put('/verificar-correo/corregir', [CorregirCorreoController::class, 'guardar'])
            ->middleware('throttle:corregir-correo')
            ->name('verification.corregir.guardar');
        Route::get('/verificar-correo/{id}/{hash}', VerificarCorreoController::class)
            ->middleware('throttle:6,1')
            ->name('verification.verify');
    });

    // Sección "Staff" (003; contracts/rutas.md). El Gate deja pasar a la suplente; cada acción
    // exclusiva de la administradora lleva además su método de StaffPolicy o SuplenciaPolicy.
    Route::middleware('can:acceder-como-rol,rol')
        ->prefix('/administracion/staff')
        ->controller(StaffController::class)
        ->group(function () {
            Route::get('/', 'index')
                ->defaults('rol', 'administradora')
                ->middleware('can:verLista,App\Models\User')
                ->name('administracion.staff');

            Route::post('/', 'invitar')
                ->defaults('rol', 'administradora')
                ->middleware('can:invitar,App\Models\User')
                ->name('administracion.staff.invitar');

            Route::get('/{cuenta}/editar', 'editar')
                ->defaults('rol', 'administradora')
                ->middleware('can:editar,cuenta')
                ->name('administracion.staff.editar');

            Route::put('/{cuenta}', 'actualizar')
                ->defaults('rol', 'administradora')
                ->middleware('can:editar,cuenta')
                ->name('administracion.staff.actualizar');

            Route::put('/{cuenta}/desactivar', 'desactivar')
                ->defaults('rol', 'administradora')
                ->middleware('can:desactivar,cuenta')
                ->name('administracion.staff.desactivar');

            Route::put('/{cuenta}/reactivar', 'reactivar')
                ->defaults('rol', 'administradora')
                ->middleware('can:reactivar,cuenta')
                ->name('administracion.staff.reactivar');

            Route::post('/{cuenta}/restablecer-contrasena', 'enviarRestablecimiento')
                ->defaults('rol', 'administradora')
                ->middleware('can:enviarRestablecimiento,cuenta')
                ->name('administracion.staff.restablecer-contrasena');

            Route::post('/{cuenta}/reenviar-invitacion', 'reenviarInvitacion')
                ->defaults('rol', 'administradora')
                ->middleware('can:reenviarInvitacion,cuenta')
                ->name('administracion.staff.reenviar-invitacion');

            Route::delete('/{cuenta}/invitacion', 'cancelarInvitacion')
                ->defaults('rol', 'administradora')
                ->middleware('can:cancelarInvitacion,cuenta')
                ->name('administracion.staff.cancelar-invitacion');

            Route::controller(SuplenciaController::class)->group(function () {
                Route::get('/{cuenta}/permisos-de-administradora', 'crear')
                    ->defaults('rol', 'administradora')
                    ->middleware('can:darPermisosDeAdministradora,cuenta')
                    ->name('administracion.staff.suplencias.crear');

                Route::post('/{cuenta}/permisos-de-administradora', 'guardar')
                    ->defaults('rol', 'administradora')
                    ->middleware('can:darPermisosDeAdministradora,cuenta')
                    ->name('administracion.staff.suplencias.guardar');
            });
        });

    Route::delete('/administracion/suplencias/{suplencia}', [SuplenciaController::class, 'quitar'])
        ->defaults('rol', 'administradora')
        ->middleware(['can:acceder-como-rol,rol', 'can:quitar,suplencia'])
        ->name('administracion.suplencias.quitar');

    // "Auditoría" (016; contracts/rutas.md). El Gate deja pasar a la suplente; la Policy, no.
    Route::get('/administracion/auditoria', AuditoriaController::class)
        ->defaults('rol', 'administradora')
        ->middleware(['can:acceder-como-rol,rol', 'can:verLista,App\Models\RegistroAuditoria'])
        ->name('administracion.auditoria');

    // Sección "Eventos" (007; contracts/rutas.md). La suplente puede lo mismo que la administradora; el
    // estado del evento decide qué permite EventoPolicy.
    Route::middleware('can:acceder-como-rol,rol')
        ->prefix('/administracion/eventos')
        ->controller(EventoController::class)
        ->group(function () {
            Route::get('/', 'index')
                ->defaults('rol', 'administradora')
                ->middleware('can:verLista,App\Models\Evento')
                ->name('administracion.eventos');

            Route::post('/', 'guardar')
                ->defaults('rol', 'administradora')
                ->middleware('can:crear,App\Models\Evento')
                ->name('administracion.eventos.guardar');

            Route::get('/crear', 'crear')
                ->defaults('rol', 'administradora')
                ->middleware('can:crear,App\Models\Evento')
                ->name('administracion.eventos.crear');

            Route::get('/{evento}', 'ver')
                ->defaults('rol', 'administradora')
                ->middleware('can:ver,evento')
                ->name('administracion.eventos.ver');

            Route::get('/{evento}/editar', 'editar')
                ->defaults('rol', 'administradora')
                ->middleware('can:editar,evento')
                ->name('administracion.eventos.editar');

            Route::put('/{evento}', 'actualizar')
                ->defaults('rol', 'administradora')
                ->middleware('can:editar,evento')
                ->name('administracion.eventos.actualizar');

            Route::delete('/{evento}', 'eliminar')
                ->defaults('rol', 'administradora')
                ->middleware('can:eliminar,evento')
                ->name('administracion.eventos.eliminar');

            Route::post('/{evento}/abrir-inscripciones', 'abrirInscripciones')
                ->defaults('rol', 'administradora')
                ->middleware('can:abrirInscripciones,evento')
                ->name('administracion.eventos.abrir');

            Route::get('/{evento}/cancelar', [CancelarEventoController::class, 'mostrar'])
                ->defaults('rol', 'administradora')
                ->middleware('can:cancelar,evento')
                ->name('administracion.eventos.cancelar');

            Route::put('/{evento}/cancelar', [CancelarEventoController::class, 'guardar'])
                ->defaults('rol', 'administradora')
                ->middleware('can:cancelar,evento')
                ->name('administracion.eventos.cancelar.guardar');

            Route::get('/{evento}/staff', [StaffDelEventoController::class, 'mostrar'])
                ->defaults('rol', 'administradora')
                ->middleware('can:asignarStaff,evento')
                ->name('administracion.eventos.staff');

            Route::put('/{evento}/staff', [StaffDelEventoController::class, 'guardar'])
                ->defaults('rol', 'administradora')
                ->middleware('can:asignarStaff,evento')
                ->name('administracion.eventos.staff.guardar');
        });

    Route::post('/cerrar-sesion', CerrarSesionController::class)->name('cerrar-sesion');
});

// Cualquier otra dirección: 404 dentro del grupo web, para que la página de error pueda
// mostrar el menú a quien tiene sesión (research §11). Route::fallback() solo registra GET,
// y entonces un POST a una dirección inexistente daría 405; por eso se acepta cualquier método.
Route::any('{fallbackPlaceholder}', fn () => abort(404))
    ->where('fallbackPlaceholder', '.*')
    // Sin verificación CSRF a propósito: esta ruta solo responde 404 y no cambia ningún dato,
    // así que no hay nada que proteger. Con la verificación, un POST sin token a una dirección
    // inexistente (o a una del modo demo apagado) daría 419 en lugar de 404. Las demás rutas
    // conservan la protección completa.
    ->withoutMiddleware(PreventRequestForgery::class)
    ->fallback();
