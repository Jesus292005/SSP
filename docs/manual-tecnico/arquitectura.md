# Arquitectura

Cómo está organizado el código después de la 001 (base del proyecto). Las siguientes funcionalidades construyen sobre estas piezas; la tabla "Piezas ya disponibles" de `CLAUDE.md` las lista con su ruta.

## Stack

Laravel 13 con PHP 8.5, MySQL 8.4, Blade + Tailwind CSS 4 + Alpine.js, y Laravel Sail en Docker para desarrollo. Pruebas con Pest 4, formato con Pint y análisis estático con Larastan (nivel 6). Detalles en [dependencias](dependencias.md).

## Organización

| Carpeta | Qué va ahí |
|---|---|
| `app/Acciones/` | Clases de acción con un único método público `ejecutar()`: la lógica de negocio. |
| `app/Http/Controllers/` | Controladores delgados: validan (Form Request), autorizan, llaman a una acción y responden. Sin `DB` (prueba de arquitectura). |
| `app/Http/Requests/` | Form Requests. |
| `app/Enums/` | Catálogos: roles, tipos de aviso y estados (`EstadoEvento`, `EstadoCuentaStaff`…). |
| `app/Models/` | `User`, `RegistroAuditoria`, `InvitacionStaff`, `Suplencia` y `Evento`. |
| `app/View/Components/` | Componentes Blade que necesitan calcular algo (`MenuLateral`, `Campo`, `AvisosBreves` y `PaginaError`). |
| `app/Jobs/` | `EnviarCorreoACuentas`: envía un correo a muchas cuentas en segundo plano (007). |
| `app/Demo/` | `ModoDemo` y el comando `demo:preparar`. |
| `app/Google/` | Lo que habla con Google y los datos temporales del proceso (004). |
| `app/Excepciones/` | Excepciones propias. |
| `resources/views/components/` | Layouts y componentes Blade. |
| `routes/web.php`, `routes/demo.php` y `routes/desarrollo.php` | Rutas comunes, del modo demo y de desarrollo. |

Reglas de la constitución que comprueban las pruebas de arquitectura (`tests/ArquitecturaTest.php`): sin `dd` ni `dump`, acciones con solo `ejecutar`, sin `Log` en `app/` y controladores sin `DB`.

## Roles y autorización

- **Enum `Rol`** (`app/Enums/Rol.php`): `administradora`, `staff` y `padre`. Es el único catálogo de roles. Da el subtítulo del menú, la descripción del rol y la ruta de su página inicial (`rutaInicio()`).
- **`User::rolEfectivo()`**: el rol con el que actúa la persona, como enum `RolEfectivo` (`administradora`, `suplente`, `staff` y `padre`). Desde la 003 vale `suplente` para una persona de staff activa con una suplencia vigente. Ver "Staff y suplencias (003)".
- **Gate `acceder-como-rol`** (`app/Providers/AppServiceProvider.php`): autoriza las páginas por rol con el rol efectivo. En una ruta:

  ```php
  Route::get('/administracion', …)
      ->defaults('rol', 'administradora')
      ->middleware('can:acceder-como-rol,rol');
  ```

  El middleware `can` interpreta sus argumentos como nombres de parámetros de la ruta; por eso el rol se fija con `defaults()`.
- Desde la 002, cada ruta con datos tiene su **Policy** y pruebas de acceso denegado. Ocultar una opción del menú nunca basta (FR-019).
- Sin sesión, `auth` manda a **iniciar sesión** (`/iniciar-sesion`, ruta `login`); con sesión, `guest` manda a la página inicial del rol (`bootstrap/app.php`).
- Las páginas de padres llevan además `verified`: un padre sin verificar va a "Revisa tu correo". La administradora y el staff no lo llevan.
- Las rutas de verificación y "Corregir mi correo" usan el Gate `verificar-correo-propio` (solo padres). `cerrar-sesion` usa solo `auth`: es la única acción que cualquier persona hace sobre su propia sesión.

## Layout y menú

- `<x-layouts.app>`: pantallas con sesión. Menú lateral fijo en escritorio y deslizable en el celular, encabezado móvil, aviso "Modo demo" y avisos breves.
- `<x-layouts.publico>`: sin sesión. Logotipos, nombre del programa y contenido centrado.
- El menú se arma con `config/menu.php` (texto, ícono, ruta, roles e indicador opcional) y lo filtra `MenuLateral` por el rol efectivo. Cada funcionalidad agrega ahí su opción.

Detalles, paleta y componentes en [interfaz](interfaz.md).

## Auditoría

`RegistrarEnAuditoria` es la única forma de escribir en `registros_auditoria`, siempre dentro de la misma transacción que el cambio. Los registros son inmutables y los campos cifrados y los personales (`ConDatosPersonales`, 016) se guardan sin su valor. La administradora los consulta en "Auditoría" (`administracion.auditoria`). Ver [auditoría](auditoria.md).

## Modo demo

Solo existe con `APP_ENV=local` y `DEMO_ACTIVO=true` (`ModoDemo::estaActivo()`). `DemoServiceProvider` registra sus rutas y su comando únicamente en ese caso. Ver [modo demo](modo-demo.md).

## Páginas de error

`resources/views/errors/403`, `404`, `419` y `500`, con el componente `<x-pagina-error>`:

- La 403 y la 404 usan el layout con menú si hay sesión (con un enlace a la página inicial del rol) y el público si no (con un enlace a iniciar sesión).
- La 419 y la 500 usan siempre el público; la 500 no consulta la sesión ni la base de datos.
- Ninguna muestra el mensaje de la excepción. Fuera de local, `APP_DEBUG=false`.
- La ruta *fallback* de `routes/web.php` acepta cualquier método y pasa por el grupo `web`, para que la 404 pueda mostrar el menú. No lleva verificación CSRF porque solo responde 404 y no cambia datos.

## Acceso y cuentas (002)

La 002 reemplazó la entrada provisional (`/acceso`) y `CerrarSesionDemo` de la 001. `/` (ruta `raiz`) manda a la página inicial del rol o a iniciar sesión. Las páginas iniciales de los roles (`/administracion`, `/staff` y `/familias`) siguen siendo provisionales.

### Fortify, solo en parte

`laravel/fortify` atiende tres cosas: iniciar sesión, pedir el enlace de recuperación y la pantalla "Revisa tu correo" con su reenvío. `FortifyServiceProvider` llama a `Fortify::ignoreRoutes()`: las rutas se declaran en `routes/web.php` con direcciones en español y los nombres que espera el framework (`login`, `login.store`, `password.*`, `verification.*`). Crear cuenta, verificar el enlace, crear la nueva contraseña, cerrar sesión, "Corregir mi correo" y "Mi cuenta" son controladores y acciones propios.

| Pieza | Qué hace |
|---|---|
| `Fortify::authenticateUsing()` → `IniciarSesion` | Revisa la contraseña y registra `sesion.iniciada` o `sesion.fallida` **antes** de que Fortify inicie la sesión. Una cuenta sin contraseña nunca entra. Sin cuenta o sin contraseña compara contra un hash de relleno (en la caché), para que el tiempo de respuesta no delate qué correos existen. |
| `afterResolving(LoginRequest)` en `FortifyServiceProvider` | Fija `remember` en `false`: sin "Recordarme" aunque alguien envíe `remember=1` (FR-005). `CambiarContrasena` y `RestablecerContrasena` cambian el `remember_token`. |
| *Listener* `AuditarBloqueoDeInicioDeSesion` (evento `Lockout`) | Registra `sesion.bloqueada` una vez por bloqueo con la acción `RegistrarBloqueoDeInicioDeSesion`. |
| `RespuestaInicioDeSesion` (`LoginResponse`) | Regresa a la página intentada si su ruta no fija `rol` o si el Gate `acceder-como-rol` lo permite a la cuenta; si no, a `Rol::rutaInicio()`. |
| `RespuestaEnlaceDeRecuperacion` | Misma respuesta para el éxito y el fallo de "Recupera tu contraseña": no revela qué correos existen. Si falla el envío del correo, `bootstrap/app.php` responde lo mismo. |
| `RespuestaCorreoDeVerificacionReenviado` | Aviso de éxito al reenviar el correo 1. Si falla el envío, `bootstrap/app.php` regresa con un aviso de error. |
| `config/fortify.php` | `lowercase_usernames`, `limiters.login` en `null` (ver abajo) y `redirects.email-verification` a `/familias`. |

### Límites de intentos

| Límite | Valor |
|---|---|
| Iniciar sesión | `LoginRateLimiter` de Fortify: 5 intentos fallidos por minuto por correo e IP. Con `limiters.login` en `null`, Fortify mantiene `EnsureLoginIsNotThrottled` en su *pipeline* (con un limitador con nombre esperaría el middleware `throttle:login` en la ruta). |
| `recuperar-contrasena` | 6 por hora por IP, más 1 por minuto por correo del broker (`config/auth.php`). |
| `reenviar-verificacion` | 1 por minuto y 6 por hora por cuenta. |
| `crear-cuenta` | `registro.guardar` y `registro.completar.guardar`, contados juntos: 10 por hora por IP. |
| `google` | `google.continuar` y `staff.activar.google`: 30 por minuto por IP (004). |
| `corregir-correo` | `verification.corregir.guardar`: 6 por hora por cuenta. |
| `verification.verify` | `throttle:6,1`. |

Los limitadores propios están en `AppServiceProvider` y responden con un aviso de advertencia.

### Sesión

- 60 minutos de inactividad, fijos en `config/session.php` (no se leen de `SESSION_LIFETIME`); `SESSION_SECURE_COOKIE=true`, `http_only` y `same_site=lax`; *driver* `database`.
- La cookie `sesion_previa` (valor `1`, sin datos personales) la pone y la quita el *listener* `MarcarSesionPrevia` en `Login` y `Logout`. Si quien llega sin sesión la trae, `redirectGuestsTo` agrega el aviso "Tu sesión venció por inactividad" y la borra.
- El grupo con sesión lleva `cache.headers:private;no_store`: "atrás" después de cerrar sesión no muestra páginas con datos.
- `CerrarOtrasSesiones` borra filas de `sessions`: todas al restablecer la contraseña y todas menos la actual al cambiarla en "Mi cuenta".

### Enlaces sin datos personales

- Correo 1: ruta firmada de 24 horas (`auth.verification.expire = 1440`) con el `id` y el `sha1` del correo. `VerificarCorreoController` revisa la firma, el `id` y el `hash` contra la cuenta con sesión y responde con un aviso en lugar de la 403.
- Cambio de correo en "Mi cuenta": el nuevo se guarda en `users.correo_pendiente` y `email` no cambia hasta que se abre, con la sesión de la cuenta, el enlace enviado a esa dirección (`ConfirmarCorreoPendiente`). Todo lo demás lee `email`, así que un correo mal escrito no da acceso a la cuenta.
- Correo 2: `/restablecer-contrasena/{token}?cuenta={correo cifrado con Crypt}` (`ResetPassword::createUrlUsing`). El correo viaja después en un campo oculto del formulario.

### Correos que no se pudieron enviar

En la 002 se envían de forma síncrona y **después** de la transacción (la 003 los envía dentro; ver abajo). Si falla el envío, la cuenta o el cambio se conservan y la persona ve un aviso para reenviar. `bootstrap/app.php` registra la falla con un texto fijo y el tipo de la excepción, nunca su mensaje (puede traer la dirección).

### Cuenta de la administradora

`./vendor/bin/sail artisan administradora:crear` (ver [instalación](instalacion.md#8-cuenta-de-la-administradora)). Crea la única administradora, verificada y sin contraseña (`users.password` admite nulos), y le envía el correo 2.

## Staff y suplencias (003)

### Rol efectivo

- `User::rolEfectivo()` se calcula en **cada llamada**, sin memorizar: devuelve `RolEfectivo::Suplente` si la cuenta es staff activa y tiene una suplencia vigente (`Suplencia::vigentes()`), y si no, el rol de la cuenta (`RolEfectivo::desde($rol)`). Así los permisos empiezan, vencen o se quitan solos en la siguiente petición, sin tareas programadas.
- `User::rutaInicio()` da el nombre de la ruta inicial según el rol efectivo (la suplente llega a `administracion.inicio`). Todo lo que antes usaba `$usuario->rol->rutaInicio()` usa ahora este método.
- El menú (`config/menu.php`) filtra por `rolEfectivo()->value`, y el pie del menú muestra "Suplente".
- La suplencia tiene estado calculado (`Suplencia::estado()`: programada, vigente, vencida o revocada). El fin es exclusivo.

### Gate y Policies

- El Gate `acceder-como-rol` deja pasar a la suplente a las páginas de `administradora`. Las páginas de `staff` siguen comparando el rol de la cuenta, así que la suplente conserva las suyas.
- Las acciones exclusivas de la administradora no bastan con el Gate: llevan su método de **`StaffPolicy`** (registrada con `Gate::policy(User::class, StaffPolicy::class)`) o de **`SuplenciaPolicy`**. "Solo la administradora" significa `rolEfectivo() === RolEfectivo::Administradora`.
- Si `{cuenta}` no es staff, la Policy responde 404 (`denyAsNotFound`). Si el estado de la cuenta no permite la acción (por ejemplo, desactivar una desactivada), 403.
- Las acciones vuelven a revisar el estado con la fila bloqueada. El orden de bloqueo es siempre **primero la cuenta y después sus invitaciones**, para que MySQL no detecte un bloqueo mutuo (error 1213).

### Enlace de invitación

- `URL::temporarySignedRoute('staff.activar', expira_en, ['token' => …])`: firmado, vence en 7 días y solo lleva un token aleatorio de 64 caracteres. En `invitaciones_staff.token_hash` se guarda solo `hash('sha256', $token)` (`InvitacionStaff::huella()`).
- `ActivarCuentaController` revisa la firma con `hasValidSignature()` (sin el middleware `signed`), la invitación por su huella, si ya se usó, si venció y el estado de la cuenta. Cualquier falla muestra "Este enlace ya no es válido" con código 200, sin decir cuál fue.
- Las rutas de activación no usan `guest`: con una sesión iniciada se avisa "Cierra sesión para activar otra cuenta". Llevan el limitador `activar-cuenta` (10 por minuto por IP).
- Una invitación sin aceptar no tiene contraseña: no puede iniciar sesión ni recibe el correo 2 (`User::sendPasswordResetNotification()` no envía nada a staff que no está activa). Una cuenta desactivada con la contraseña correcta recibe el mensaje `auth.desactivada` (excepción `CuentaDesactivada`, que convierte el *closure* de `Fortify::authenticateUsing`).

### Correos dentro de la transacción

A diferencia de la 002, los correos 3 (invitación) y 10 (nombramiento) y el correo 2 que envía la administradora se envían **dentro** de la transacción, al final de la acción. Si el servidor de correo falla, se revierte todo (cuenta, invitación, suplencia, token y auditoría) y el `render` de `TransportExceptionInterface` en `bootstrap/app.php` regresa con lo escrito y el aviso "No pudimos enviar el correo. No se guardó ningún cambio; inténtalo de nuevo." En `administracion.staff.invitar` agrega el valor *flash* `abrir_invitar`, para volver a abrir la ventana.

### Límite de envíos de la administradora

`LimitarEnviosDeLaAdministradora` (`RateLimiter::attempt`, clave `envios-de-la-administradora|<id>`, 30 por hora) envuelve "Reenviar invitación", "Enviar correo para restablecer la contraseña" y el cambio de correo de una invitación en "Editar" (que reenvía la invitación). Un envío que falla no cuenta. Al superarlo se lanza `LimiteDeEnviosAlcanzado`, cuyo `render()` regresa con el aviso "Espera unos minutos" de la 002.

### Hora ambigua

Todas las fechas se guardan y se muestran en `America/Tijuana`, sin convertir a UTC (ver [instalación](instalacion.md)). Al atrasar el reloj (primer domingo de noviembre, de 1:00 a 1:59) esa hora local se repite y no se puede distinguir. Es una limitación conocida: es improbable un evento o el fin de una suplencia a esa hora.

## Inicio con Google (004)

`laravel/socialite` con el proveedor de Google, PKCE y el selector de cuentas siempre visible. Los pasos para las credenciales están en [instalación](instalacion.md#continuar-con-google-opcional).

| Pieza | Qué hace |
|---|---|
| `Google` | Única clase que usa Socialite. `estaConfigurado()` decide si existen el botón y las rutas. `redirigir()` manda a Google sin `Referer`; `leerCuenta()` devuelve una `CuentaDeGoogle` y convierte cualquier falla en `GoogleNoDisponible`. |
| `ProcesoConGoogle` | Guarda en la sesión la pantalla de origen (`OrigenConGoogle`) y, si falta crear la cuenta, los datos de Google. Cada regreso se atiende una sola vez. |
| `GoogleController` | Empieza el proceso y decide a dónde va cada regreso. |
| `EntrarConGoogle` | Busca la cuenta por `google_id` y después por correo, la vincula la primera vez y registra el resultado. Un rechazo se registra y se lanza **después** de guardar la transacción. |
| `CrearCuentaDePadreConGoogle` | Crea la cuenta desde "Completa tus datos", verificada y sin contraseña. El correo y el identificador salen de la sesión, nunca del formulario. |
| `ActivarCuentaDeStaff` | Recibe una contraseña o una cuenta de Google. Con Google exige el correo de la invitación. |

- **Quién puede entrar**: `User::puedeEntrar()` es la única regla. La usan la contraseña, Google, el enlace del correo 2 y el Gate `acceder-como-rol`.
- **Cuenta sin verificar**: si alguien entra con Google a una cuenta cuyo correo nunca se verificó, se anulan su contraseña, sus sesiones y sus enlaces de recuperación. Pudo crearla otra persona con un correo ajeno.
- **Enlace del correo 2 con sesión**: se abre también con la sesión de la misma cuenta, para crear la primera contraseña desde "Mi cuenta". Al guardar, esa sesión se cierra. Con la sesión de otra cuenta, pide cerrarla.
- **Qué se guarda de Google**: solo el identificador (`users.google_id`, oculto). No se guardan tokens ni la foto.
- **Pruebas**: `tests/Fixtures/GoogleSimulado.php` sustituye a Google; ninguna prueba sale a la red.

## Eventos (007)

### Estados

`EstadoEvento` (`borrador`, `inscripciones_abiertas`, `en_curso`, `finalizado` y `cancelado`) y las transiciones de `docs/estados-del-evento.md`. La 007 implementa crear, abrir, cancelar y eliminar; comenzar y finalizar son de la 009. `EventoPolicy` decide según el rol efectivo (administradora o suplente) **y el estado**: es la única fuente de qué se puede hacer, y las vistas la consultan con `@can`.

### Acciones y concurrencia

Cada acción abre una transacción, **bloquea la fila del evento** (`lockForUpdate`), vuelve a revisar el estado y lanza `AuthorizationException` si ya no se permite. Así, dos peticiones a la vez no abren dos veces las inscripciones ni envían correos repetidos. `SincronizarStaffDelEvento` es la única que cambia `evento_staff`, salvo `DesactivarCuentaDeStaff`, y audita cada alta y baja.

### Lo que la 008 completa

`ContarInscripciones` (confirmados y lista de espera por evento) y `ObtenerPadresInscritos` (destinatarios de los correos 6 y 8) ya se usan en todas las pantallas y acciones, pero devuelven ceros y una lista vacía porque la tabla de inscripciones no existe. La 008 cambia solo su cuerpo. Las pruebas de la 007 los sustituyen con `tests/Fixtures/InscripcionesSimuladas.php`.

### Códigos del evento

`token_entrada` y `secreto_salida` se generan al crear el evento con valores aleatorios de 64 caracteres. Están en `$hidden` y no aparecen en pantallas, correos ni auditoría. Los usará la 012.

### Correos

Los correos 4, 6, 8 y 9 salen después de guardar y en segundo plano: ver [correos en segundo plano](correos-en-segundo-plano.md). Editar y asignar staff cuentan en el límite de envíos de la 003, una vez por operación.

## Qué reemplazan las siguientes funcionalidades

| Funcionalidad | Reemplaza o extiende |
|---|---|
| 002 Acceso y cuentas | **Hecho.** Ver "Acceso y cuentas (002)" arriba. El selector "Entrar como…" sigue existiendo solo en el modo demo. |
| 003 Staff y suplencias | **Hecho.** Ver "Staff y suplencias (003)" arriba. |
| 004 Inicio con Google | **Hecho.** Ver "Inicio con Google (004)" arriba. |
| 005 Perfiles de menores | Agrega su seeder al final de `config/demo.php` y su opción en `config/menu.php`. Usa campos cifrados con la auditoría e implementa `ConDatosPersonales` en sus modelos (016). |
| 007 Eventos | **Hecho.** Ver "Eventos (007)" arriba. |
| 008 Inscripciones | Completa `ContarInscripciones` y `ObtenerPadresInscritos`, y agrega la confirmación a "Eventos" de los padres. |
| 015 Panel de inicio | Reemplaza la página inicial provisional de la administradora (`/administracion`) con el panel de inicio. |

El alcance exacto de cada una está en `docs/funcionalidades.md`.
