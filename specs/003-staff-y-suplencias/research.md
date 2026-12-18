# Investigación (fase 0): Staff y suplencias

**Fecha**: 2026-12-17 · **Especificación**: [spec.md](spec.md) · **Plan**: [plan.md](plan.md)

Cada sección registra una decisión, por qué se tomó y qué alternativas se descartaron. No quedan puntos "NEEDS CLARIFICATION".

> **Nota**: las firmas del framework se confirmaron con `search-docs` de Boost el 2026-12-18 (T002): `URL::temporarySignedRoute()`, `Request::hasValidSignature()`, `Password::sendResetLink()`, la clave `throttle` de `auth.passwords`, `sendPasswordResetNotification()`, `RateLimiter::attempt()` (con el *decay* como cuarto argumento), `Gate::policy()`, `Response::denyAsNotFound()`, `latestOfMany()`, `lockForUpdate()`, `$exceptions->render()`, `envelope()` y `content()` de un *Mailable*, `Mail::fake()` y `travelTo()`. La documentación no cubre cuatro detalles internos, que se volvieron a revisar en `vendor/` y coinciden: `PasswordBroker::createToken()`, la opción `timezone` de `MySqlConnector`, `failed_at` en `DatabaseUuidFailedJobProvider` y `translatedFormat()` de Carbon.

## §1. Rol efectivo

**Decisión**: un enum nuevo, `App\Enums\RolEfectivo` (`administradora`, `suplente`, `staff`, `padre`), y `User::rolEfectivo()` pasa a devolverlo en lugar de un texto:

- Devuelve `Suplente` si la cuenta es staff activa y tiene una suplencia vigente (`inicio <= ahora < fin` y sin `revocada_en`). En cualquier otro caso, el valor equivalente a su `rol`.
- Se calcula en cada llamada con una consulta indexada a `suplencias`, **sin memorizar** en la instancia. En las pruebas, `actingAs()` reutiliza la misma instancia de `User` entre peticiones, así que una memoria en la instancia escondería el inicio o el fin de una suplencia después de `travel()`. Son pocas consultas por petición (Gate, menú y auditoría).
- `RolEfectivo` concentra lo que antes salía de `Rol`: `subtituloMenu()`, `descripcion()` ("Suplente") y `rutaInicio()` (la suplente va a `administracion.inicio`). `User::rutaInicio()` es un atajo de `rolEfectivo()->rutaInicio()`.
- `RegistrarEnAuditoria` guarda `rolEfectivo()->value`, así que no cambia nada más en la auditoría.

**Por qué**: la constitución pide catálogos como enum, no textos sueltos. "Suplente" no es un rol de cuenta (`Rol` no cambia, como dice el glosario), pero sí un modo de actuar con su propio menú, su página inicial y su texto en el pie del menú. Un enum aparte evita que el texto `'suplente'` aparezca repetido.

**Alternativas descartadas**:
- Seguir con un texto (`'suplente'`): repite un literal en el Gate, el menú y la auditoría.
- Agregar `Suplente` a `Rol`: contradice el glosario y `docs/modelo-de-datos.md`, porque la suplencia no se guarda en `users.rol`.
- Memorizar el resultado por instancia o por petición: rompe las pruebas con `travel()` y no ahorra nada que se note.

## §2. Gate `acceder-como-rol` y lugares que usan el rol

**Decisión**: el Gate deja de comparar `$usuario->rol` y decide por página:

| Parámetro `rol` de la ruta | Quién entra |
|---|---|
| `administradora` | rol efectivo `Administradora` o `Suplente` |
| `staff` | cuentas con `rol` staff (también durante una suplencia, S-11) |
| `padre` | cuentas con `rol` padre |

Las acciones **exclusivas** de la administradora (gestionar cuentas de staff, nombrar o quitar suplentes y, en la 016, la auditoría) no se protegen solo con este Gate. Llevan su Policy, que exige el rol efectivo `Administradora` (§9). Así se cumple `docs/permisos.md`: la suplente tiene casi todas las acciones de administración, y las excepciones son pocas y tienen nombre.

Se cambian todos los lugares que hoy usan `$usuario->rol->rutaInicio()` o el rol de la cuenta para presentar la página:

- `RespuestaInicioDeSesion`: `route($cuenta->rutaInicio())`; `puedeAbrir()` ya pregunta al Gate.
- `bootstrap/app.php` (`redirectUsersTo`), `InicioController`, `VerificarCorreoController`, `ComprobarVerificacionController`, `PaginaError` y `EntrarComoController`: `$usuario->rutaInicio()`.
- `MenuLateral`: filtra `config/menu.php` por `rolEfectivo()->value`, y la vista del menú usa `rolEfectivo()->subtituloMenu()` y `descripcion()`.

Los valores de `roles` de `config/menu.php` pasan a ser los de `RolEfectivo`. Las opciones de la 002 (`padre`) no cambian.

**Pruebas de no regresión de la 001 y la 002**: las pruebas actuales de páginas provisionales, menú, inicio de sesión (página intentada), verificación y páginas de error se siguen ejecutando sin cambios. Se agregan casos para la suplente: entra a `administracion.inicio`, sigue entrando a `staff.inicio`, no entra a `familias.*`, su menú dice "Suplente", y al vencer la suplencia vuelve a staff en la petición siguiente. Ver [contracts/rol-efectivo.md](contracts/rol-efectivo.md).

**Alternativas descartadas**:
- Un valor de ruta aparte para "solo administradora" (`administradora-exclusiva`): duplica la autorización que ya dan las Policies y obliga a cambiar la 001.
- Que la suplente pierda las páginas de staff: contradice S-11.

## §3. Cuentas desactivadas o sin activar al iniciar sesión

**Decisión**:

- **Invitación sin aceptar**: la cuenta no tiene contraseña. `IniciarSesion` ya responde con el mensaje genérico y registra `sesion.fallida` (002), así que no cambia.
- **Desactivada**: `IniciarSesion` revisa la contraseña como siempre. Si es correcta y la cuenta está desactivada, registra `sesion.fallida` con `{"motivo": "cuenta_desactivada"}` y lanza la excepción nueva `App\Excepciones\CuentaDesactivada`. El *closure* de `Fortify::authenticateUsing()` la convierte en `ValidationException` sobre `email`, con el texto de `lang/es/auth.php` (`auth.desactivada`): "Tu cuenta está desactivada. Comunícate con la administradora del programa." Si la contraseña es incorrecta, el mensaje es el genérico, de modo que el texto específico no revela qué cuentas existen (S-07).
- **"Entrar como…" (modo demo)**: el selector lista solo las cuentas de staff activas, y `EntrarComoRequest` rechaza las demás.
- **Sesiones abiertas**: `DesactivarCuentaDeStaff` llama a `CerrarOtrasSesiones($cuenta, null)` (pieza de la 002) dentro de su transacción (S-05).

**Por qué**: es la menor desviación posible del flujo de Fortify. El límite de intentos no cuenta este caso, porque la contraseña fue correcta.

**Alternativas descartadas**:
- Un *middleware* que revise el estado en cada petición: hace lo mismo que cerrar las sesiones, con una consulta más por petición. Se puede proponer después si aparece otra forma de entrar (la 004, Google, debe hacer la misma revisión en su acción).

## §4. Recuperación de contraseña para cuentas sin activar o desactivadas

**Decisión**:

- `User::sendPasswordResetNotification()` se sobrescribe: no envía nada si la cuenta es staff y su estado no es `activa` (S-08). Fortify sigue respondiendo lo mismo de siempre (`RespuestaEnlaceDeRecuperacion`). El *broker* crea el token, pero nadie lo recibe.
- Al desactivar, se borran los tokens de `password_reset_tokens` de esa cuenta, para que un enlace enviado antes no sirva después.
- El correo de restablecer contraseña que envía la administradora (FR-015) usa `Password::broker()->createToken($cuenta)` y `$cuenta->sendPasswordResetNotification($token)`. Así no aplica el límite de 60 s del *broker* (`auth.passwords.users.throttle`), que impediría dos envíos seguidos, y se usa el mismo correo 2 y el mismo enlace con el correo cifrado de la 002.
- **Límite de envíos de la administradora** (constitución, "Cuentas y contraseñas"; S-04 cambiado el 2026-12-18): 30 envíos de correo por hora por administradora, con un solo contador para "Reenviar invitación", "Enviar correo para restablecer la contraseña" y el cambio de correo de una invitación en "Editar" (aclaración del 2026-12-18), porque los tres envían un correo a petición de la administradora.
  - Va en las acciones y no en un `throttle` de ruta, porque la ruta de "Editar" también guarda cambios de nombre, que no deben contar. Una acción pequeña, `LimitarEnviosDeLaAdministradora`, envuelve el envío con `RateLimiter::attempt()`: clave `envios-de-la-administradora|<id>`, 30 intentos y 3600 segundos. Si se superó el límite, lanza `App\Excepciones\LimiteDeEnviosAlcanzado`.
  - La usan `ReenviarInvitacion` y `EnviarRestablecimientoDeContrasena`. `EditarCuentaDeStaff` llama a `ReenviarInvitacion` cuando cambia el correo, así que ese envío cuenta sin código aparte, y un cambio solo de nombre no cuenta.
  - `RateLimiter::attempt()` cuenta el envío solo si el *callback* termina bien: un correo que falla no cuenta. La excepción se lanza dentro de la transacción, así que no se guarda nada (tampoco el nombre en "Editar").
  - `LimiteDeEnviosAlcanzado::render()` responde `back()->withInput()` con el aviso de advertencia de la 002 ("Espera unos minutos").

**Alternativas descartadas**:
- Un `UserProvider` propio que no encuentre esas cuentas: cambiaría también el inicio de sesión y la configuración de `auth`.
- `sendResetLink()` desde la acción de la administradora: aplica el límite de 60 s del *broker*, que impide enviar dos correos seguidos. El límite de la administradora lo da su propio limitador.

## §5. Enlace de invitación

**Decisión**:

- El token es `Str::random(64)`. En `invitaciones_staff.token_hash` se guarda solo `hash('sha256', $token)` (único).
- El enlace es `URL::temporarySignedRoute('staff.activar', expira_en, ['token' => $token])`: va **firmado y vence**, como exige la constitución, y no lleva datos personales.
- `ActivarCuentaController` revisa en orden la firma (incluido el vencimiento), la invitación por su huella, que `usada_en` sea nulo, que `expira_en` no haya pasado y que la cuenta siga en `invitacion_enviada`. Cualquier falla muestra la vista `staff/enlace-no-valido` (diseño `S09`) con código 200, **sin** usar el middleware `signed`, que respondería 403.
- **Un solo enlace válido por cuenta**: al reenviar o al cambiar el correo se borran las invitaciones sin usar de esa cuenta antes de crear la nueva (S-03). La fecha "Enviada el…" de la lista es el `created_at` de la invitación vigente.
- **Cancelar** elimina la cuenta, y sus invitaciones se borran en cascada (FK `cascadeOnDelete`). También borra las filas de `password_reset_tokens` de su correo: el *broker* pudo crear una si alguien usó "¿Olvidaste tu contraseña?" con ese correo, aunque no la envíe (§4).
- **Concurrencia**: todas las acciones bloquean las filas en el mismo orden, primero la cuenta y después sus invitaciones, para que MySQL no detecte un bloqueo mutuo (error 1213) y responda con un error 500.
  - Activar busca la invitación por su huella sin bloquear, bloquea la cuenta (`lockForUpdate`), después bloquea la invitación y vuelve a revisar `usada_en`, `expira_en` y el estado de la cuenta.
  - Cancelar, reenviar y editar bloquean la cuenta antes de borrar o crear invitaciones, y vuelven a revisar el estado.
  - Si gana una cancelación, la activación ya no encuentra la cuenta ni la invitación y muestra "Este enlace ya no es válido". Si gana la activación, la cancelación encuentra la cuenta activa y se rechaza con 403.
- **Con sesión iniciada** (S-16): las rutas de activación no usan `guest`, porque `guest` redirigiría sin aviso. El controlador redirige a `$usuario->rutaInicio()` con un aviso informativo y no toca la invitación.
- **Límite**: `throttle:10,1` por IP en GET y POST, para frenar intentos de adivinar tokens. Se responde con el aviso de advertencia de la 002.

**Alternativas descartadas**:
- Usar solo el token, sin firma: funciona igual de bien, pero la constitución pide literalmente "firmados".
- Una columna `anulada_en` en lugar de borrar: el modelo de datos no la tiene y la historia ya queda en la auditoría.

## §6. Correos 3 y 10, y fallas de envío

**Decisión**:

- Dos *Mailables*: `App\Mail\InvitacionDeStaff` (correo 3, "Te invitaron como staff del programa") y `App\Mail\NombramientoDeSuplente` (correo 10, "Tienes permisos de administradora"). Usan `correos.layout` y `correos.boton` de la 002 y se envían de forma síncrona (sin *workers*).
- **El envío va dentro de la transacción**, al final de la acción. Si el servidor de correo falla, se revierte todo (cuenta, invitación, suplencia o token y su auditoría), y el estado queda igual que antes, listo para reintentar (FR-031).
- `bootstrap/app.php` ya registra la falla con un texto fijo. Se agrega un `render` para las rutas `administracion.staff.*` y `administracion.suplencias.*`, que hace `back()->withInput()` con el aviso de error "No pudimos enviar el correo. No se guardó ningún cambio; inténtalo de nuevo." En `administracion.staff.invitar` agrega además el valor *flash* `abrir_invitar`, para que la ventana "Invitar staff" se vuelva a abrir con lo escrito.
- Invitar **no** dispara el evento `Registered` (aviso de la 002): se crea la cuenta con `User::create()` y se envía el *Mailable* directamente. Una prueba confirma que no se envía `VerifyEmail`.

**Por qué**: el riesgo contrario (que el correo salga y luego falle el `commit`) es muy poco probable, y su efecto es un enlace que lleva a "Este enlace ya no es válido". Sin el envío dentro de la transacción, el correo 10 no tendría forma de reenviarse.

**Alternativas descartadas**:
- Enviar después del `commit` y avisar del error: deja suplencias guardadas sin aviso a la persona, y la especificación no tiene "reenviar correo 10".
- Notificaciones en lugar de *Mailables*: la 002 usó notificaciones solo porque Laravel ya trae `VerifyEmail` y `ResetPassword`. Para correos propios, un *Mailable* es más directo.

## §7. Suplencias: validación, estado y vigencia

**Decisión**:

- Formulario con dos campos `datetime-local` (inicio y fin), interpretados en `America/Tijuana` (§8).
- **Validación** en `DarPermisosDeAdministradoraRequest`:
  - Inicio obligatorio, y mayor o igual que el inicio del minuto actual (`now()->startOfMinute()`), porque `datetime-local` no tiene segundos y "ahora mismo" no debe rechazarse.
  - Fin obligatorio y posterior al inicio.
  - La cuenta debe ser staff activa.
- **Cruce de periodos** (S-10): lo revisa la acción `DarPermisosDeAdministradora`, con la fila de la cuenta bloqueada. Si existe otra suplencia de la misma persona sin revocar, con `fin > ahora`, `inicio < nuevo_fin` y `fin > nuevo_inicio`, lanza una `ValidationException` sobre `inicio`. Se revisa en la acción, y no en el Form Request, para que la revisión y el guardado ocurran con la fila bloqueada.
- **Estado calculado**: enum `App\Enums\EstadoSuplencia` (`programada`, `vigente`, `vencida`, `revocada`) y `Suplencia::estado()`. El fin es exclusivo: en el minuto exacto del fin, la suplencia ya venció.
- **Consultas**: *scopes* `vigentes()` y `programadasOVigentes()`, con índice `(user_id, fin)`.
- **Sin tareas programadas**: la vigencia se compara con `now()` en cada petición (constitución, "Permisos efectivos").

**Alternativas descartadas**:
- Guardar el estado en una columna: la especificación y `docs/estados-del-evento.md` dicen que se calcula.
- Un *cron* que revoque las vencidas: la constitución prohíbe depender de procesos permanentes y exige que el permiso venza solo.

## §8. Zona horaria `America/Tijuana`

**Decisión**:

- `config/app.php`: `'timezone' => env('APP_TIMEZONE', 'America/Tijuana')`. Se agrega `APP_TIMEZONE=America/Tijuana` a `.env.example`. `phpunit.xml` no la fija, así que las pruebas usan el mismo valor por defecto.
- **La conexión de MySQL no se configura con la zona** (se descarta la opción `timezone` de `MySqlConnector`):
  - Un nombre de zona (`America/Tijuana`) exige cargar las tablas de zonas horarias en el contenedor de MySQL, que la imagen de Sail no trae.
  - Un desfase fijo (`-08:00`) se equivoca la mitad del año por el horario de verano.
  - Con la sesión de MySQL en UTC, las columnas `timestamp` guardan y devuelven exactamente la hora local que manda la aplicación, sin conversión ni huecos en el cambio de horario.
- **La aplicación siempre envía las fechas**:
  - Eloquent llena `created_at` y `updated_at`, y `RegistroAuditoria` llena `created_at` aunque la columna tenga `useCurrent()`.
  - Laravel envía `failed_at` desde `DatabaseUuidFailedJobProvider`.
  - Convención nueva en el manual técnico: las migraciones no usan valores por defecto de la base para fechas (`useCurrent()`, `CURRENT_TIMESTAMP`), y las acciones guardan `now()` explícitamente.
- **Prueba** `tests/Feature/Entorno/ZonaHorariaTest.php`, con tres comprobaciones:
  - `config('app.timezone')` y `date_default_timezone_get()` valen `America/Tijuana`.
  - Con `travelTo()` en una hora conocida, un registro de auditoría guarda en la base ese mismo texto de hora local (consulta cruda).
  - Ninguna migración contiene `useCurrent()` salvo las dos que ya existen, que Eloquent o Laravel siempre llenan.
- **Datos locales en UTC**: no se migran; se regeneran con `sail artisan migrate:fresh` y `sail artisan demo:preparar`. Se anota en `docs/manual-tecnico/instalacion.md`.
- **Hora ambigua**: al atrasar el reloj (primer domingo de noviembre, de 1:00 a 1:59), esa hora local se repite y no se puede distinguir. Se acepta como limitación conocida y se anota en `docs/manual-tecnico/arquitectura.md`. En el uso real, es improbable un evento o un fin de suplencia a esa hora.

**Revisión de la 001 y la 002**: nada depende de UTC.

- La sesión usa `last_activity` como marca Unix.
- Los enlaces firmados usan `expires` como marca Unix.
- Los tokens de recuperación comparan `created_at` con `now()` en la misma zona.
- Los limitadores usan marcas Unix.
- Las pruebas usan `travel()` relativo.

**Alternativas descartadas**:
- Guardar en UTC y convertir al mostrar: es la práctica general de Laravel, pero la decisión global del 2026-12-17 fija la hora local para todo el sistema, y simplifica las comparaciones de fechas que escribe la administradora.

## §9. Autorización: Policies

**Decisión**:

- `App\Policies\StaffPolicy`, registrada con `Gate::policy(User::class, StaffPolicy::class)`. El modelo `User` no tiene otra Policy, y el nombre en español no coincide con el descubrimiento automático. Métodos:
  - `verLista`: administradora o suplente.
  - `invitar` y `editar`: solo la administradora.
  - `reenviarInvitacion` y `cancelarInvitacion`: solo la administradora, y la cuenta con la invitación sin aceptar.
  - `desactivar` y `enviarRestablecimiento`: solo la administradora, y la cuenta activa.
  - `reactivar`: solo la administradora, y la cuenta desactivada.
  - `darPermisosDeAdministradora`: solo la administradora, y la cuenta activa.
- `App\Policies\SuplenciaPolicy`: `quitar` (solo la administradora, y la suplencia programada o vigente).
- "Solo la administradora" significa `rolEfectivo() === RolEfectivo::Administradora`, así que la suplente queda fuera.
- Si `{cuenta}` no es staff, la Policy responde `Response::denyAsNotFound()` (404), para no confirmar qué identificadores corresponden a otros roles.
- Si el estado no corresponde, responde 403. La interfaz no ofrece esos botones, y el escenario 3.2 pide "rechazar".

**Alternativas descartadas**:
- Revisar el estado en la acción y la autorización en la Policy, por separado: duplica la lectura del estado. La Policy ya recibe la cuenta y la respuesta (403) es la misma.

## §10. Pantallas

**Decisión**:

- **"Staff"** (`administracion/staff/index`): tabla en escritorio y tarjetas en el celular, como los diseños `11` y `M11`. Arriba lleva el apartado de suplencias, una lista de tarjetas con la persona, el periodo, la etiqueta (`azul` Programada, `verde` Vigente) y "Quitar".
- **"Invitar staff"**: ventana sobre la lista, como `12` y `M12` (hoja inferior en el celular). Usa la bolsa de errores `invitar` de `<x-campo>` (002), y la ventana se vuelve a abrir sola si hay errores.
- **"Editar staff"** y **"Dar permisos de administradora"**: páginas propias con `<x-layouts.app>`. No tienen diseño, y una página es más simple y accesible en el celular que una ventana por fila.
- **Desactivar, reactivar, cancelar invitación y quitar suplencia**: `<x-confirmacion>` de la 001. La confirmación de desactivar agrega el texto de la suplencia cuando la persona tiene una programada o vigente.
- **"Activa tu cuenta", "Tu cuenta está lista" y "Este enlace ya no es válido"**: `<x-layouts.acceso>` de la 002.
- **Menú**: opción "Staff", con el ícono `insignia` (001) y los roles `administradora` y `suplente`.
- **Fechas en pantalla**: con `translatedFormat` en español (`12 ago 2026, 18:40`), mediante un método de presentación en el modelo, sin lógica en Blade.

## §11. Modo demo

**Decisión**:

- `UserFactory::staff()` deja la cuenta `activa`, con `activada_en` y `metodo_activacion = contrasena`. Así, `DemoUsuariosSeeder` (001) no cambia y sus 4 cuentas de staff quedan activas.
- Estados nuevos de la *factory*: `invitado()` (invitación enviada, sin contraseña ni verificación) y `desactivado()`.
- Seeder nuevo, `DemoStaffSeeder`, al final de `demo.seeders`:
  - Una suplencia **vigente** (desde ayer hasta dentro de 14 días) para la primera cuenta de staff, otorgada por la administradora del escenario.
  - Una cuenta nueva con la **invitación sin aceptar**. Su token es aleatorio y no se muestra; para probar la activación se usa "Reenviar invitación" y se abre el correo en Mailpit.
  - Una cuenta **desactivada** (otra de las 4), para mostrar los tres estados de la lista (S-15).
- "Entrar como…" muestra solo las cuentas de staff activas (§3).

## §12. Migración

**Decisión**: tres migraciones nuevas. No se modifica ninguna de la 001 ni de la 002.

1. `agregar_cuenta_de_staff_a_users_table`: agrega `estado_staff`, `activada_en`, `metodo_activacion` y `desactivada_en`, todas con nulos. Deja como `activa` las filas de staff que ya existan (sin fecha de activación), para que las bases locales no queden con staff sin estado.
2. `crear_invitaciones_staff_table`.
3. `crear_suplencias_table`.

Las columnas `enum` se guardan como `string`, con el *cast* al enum de PHP, como `users.rol` en la 001.
