# Investigación (fase 0): Acceso y cuentas

**Fecha**: 2026-12-17 · **Especificación**: [spec.md](spec.md) · **Plan**: [plan.md](plan.md)

Cada sección registra una decisión, por qué se tomó y qué alternativas se descartaron. No quedan puntos "NEEDS CLARIFICATION".

> **Verificado el 2026-12-17 (T003)** contra el código de `laravel/fortify` v1.45.0 y de Laravel 13 instalados en `vendor/`: las firmas citadas existen como se describen. Dos ajustes: el límite de inicio de sesión se configura con `limiters.login` en `null` (§7), y Fortify ofrece `paths` para cambiar las direcciones, pero se mantiene `ignoreRoutes()` porque la 002 no usa la mayoría de sus rutas (§2).
>
> **Nota original**: el servidor MCP de Laravel Boost no estaba disponible al escribir este documento, porque esta copia del repositorio todavía no tiene `vendor/`. Las firmas de Fortify citadas aquí (`Fortify::ignoreRoutes()`, `Fortify::authenticateUsing()`, `Fortify::loginView()` y las demás vistas, los contratos de respuesta y las claves `limiters` y `lowercase_usernames` de `config/fortify.php`) son las de Fortify 1.x. La primera tarea de implementación las confirma con `search-docs` de Boost después de instalar el paquete. Si alguna cambió, se ajusta este documento antes de seguir (constitución, principio III).

## §1. Cómo se usa Fortify

**Decisión**: instalar `laravel/fortify`, que ya está en la tabla del stack de la constitución, y usarlo solo donde su diseño no choca con las convenciones del proyecto:

| Flujo | Quién lo atiende |
|---|---|
| Iniciar sesión (GET y POST) | Controlador de Fortify (`AuthenticatedSessionController`), con `Fortify::authenticateUsing()` que llama a la acción `IniciarSesion` y el limitador `login`. |
| Pedir el enlace de recuperación (GET y POST) | Controlador de Fortify (`PasswordResetLinkController`), con respuestas propias (§5). |
| "Revisa tu correo" (GET) | Controlador de Fortify (`EmailVerificationPromptController`). |
| Reenviar el correo de verificación (POST) | Controlador de Fortify (`EmailVerificationNotificationController`), con limitador propio (§7). |
| Crear cuenta, verificar el correo, crear la nueva contraseña, cerrar sesión y "Mi cuenta" | Controladores propios con Form Request y acción en `app/Acciones/`. |

Las vistas de Fortify se registran con `Fortify::loginView()`, `requestPasswordResetLinkView()` y `verifyEmailView()`.

**Por qué**: la constitución pide Fortify con vistas propias y, a la vez, tres reglas que los contratos de Fortify no respetan:

1. Validar en Form Request.
2. Poner las reglas de negocio en acciones con un único método `ejecutar` (`tests/ArquitecturaTest.php`).
3. Guardar cada cambio y su auditoría en la misma transacción (contrato de auditoría de la 001).

Los contratos `CreatesNewUsers` y `ResetsUserPasswords` exigen métodos `create()` y `reset()` que validan dentro de la acción. Además, los controladores de Fortify que cambian datos (registro, verificación y nueva contraseña) solo avisan con eventos (`Registered`, `Verified` y `PasswordReset`) después de guardar. Un *listener* de auditoría quedaría fuera de la transacción: si fallara, el cambio ya estaría hecho y sin registro.

**Alternativas descartadas**:
- **Fortify completo, con sus contratos y la auditoría en *listeners***: rompe la atomicidad de la auditoría y la regla de las acciones.
- **Adaptadores de los contratos de Fortify en una carpeta nueva**: dos clases más que no aportan nada y una carpeta base sin aprobar.
- **No usar Fortify**: contradice la tabla del stack.

## §2. Rutas en español sin perder los nombres que exige Laravel

**Decisión**: llamar a `Fortify::ignoreRoutes()` y declarar todas las rutas de acceso en `routes/web.php`, con direcciones en español. Se conservan los **nombres** que usan Laravel y Fortify (`login`, `password.request`, `password.email`, `password.reset`, `password.update`, `verification.notice`, `verification.verify` y `verification.send`), porque los usan el middleware `verified`, las notificaciones del framework y Fortify. La constitución deja en inglés "lo que crea o exige el framework". Las rutas propias llevan nombres en español (`registro`, `cerrar-sesion` y `familias.mi-cuenta.*`). Ver [contracts/rutas.md](contracts/rutas.md).

**Por qué**: la constitución pide direcciones en español, y Fortify registra `/login`, `/register`, `/forgot-password`, etc.

**Alternativa descartada**: dejar las rutas de Fortify en inglés. Contradice la constitución.

## §3. Inicio de sesión auditado sin sesiones sin registro

**Decisión**: `Fortify::authenticateUsing()` llama a `App\Acciones\IniciarSesion::ejecutar(string $correo, string $contrasena): ?User`. La acción:

1. Busca la cuenta por correo, en minúsculas.
2. Si la cuenta existe, tiene contraseña y esta coincide, registra `sesion.iniciada` con `{"origen": "contrasena"}` en una transacción y devuelve la cuenta.
3. Si no, registra `sesion.fallida`, ligada a la cuenta si el correo existe y sin cuenta si no (nunca guarda el correo escrito), y devuelve `null`.

Fortify inicia la sesión solo si recibe la cuenta y después regenera el identificador de sesión (`PrepareAuthenticatedSession`). El registro se escribe **antes** de iniciar la sesión: si la auditoría falla, se lanza `AuditoriaNoRegistrada` y no se inicia ninguna sesión.

**Por qué**: con el evento `Login` de Laravel, la sesión ya estaría escrita cuando fallara la auditoría. Hacerlo dentro del callback cumple la regla "no hay sesión sin registro" sin reemplazar la *pipeline* de Fortify.

**Alternativas descartadas**:
- **Reemplazar la *pipeline* con `Fortify::authenticateThrough()`**: necesita una clase "pipe" fuera de `app/Acciones/` y no aporta nada.
- ***Listener* del evento `Failed`**: con `authenticateUsing()`, el evento llega sin la cuenta y habría que buscarla dos veces.

Los intentos que el limitador rechaza (§7) no se registran como `sesion.fallida`: no se llegó a revisar ninguna contraseña. El bloqueo sí se registra, **una vez**, como `sesion.bloqueada` (revisión del PR #7): el *listener* `AuditarBloqueoDeInicioDeSesion` recibe el evento `Lockout` de Fortify y llama a la acción `RegistrarBloqueoDeInicioDeSesion`, que deja una marca en la caché con la duración del bloqueo (clave con hash, porque la del limitador puede llevar el correo).

**Sin "Recordarme" (FR-005; revisión del PR #7)**: el formulario no tiene la casilla, pero Fortify llama a `login($cuenta, $request->boolean('remember'))`, así que una petición con `remember=1` crearía la cookie de larga duración y se saltaría el vencimiento de 60 minutos. `FortifyServiceProvider` fija `remember` en `false` en el `LoginRequest` (`afterResolving`) antes de la *pipeline*. Además, `CambiarContrasena` y `RestablecerContrasena` cambian el `remember_token`.

**Tiempo de respuesta (revisión del PR #7)**: si el correo no existe o la cuenta no tiene contraseña, `IniciarSesion` compara contra un hash de relleno (generado una vez con la configuración de hashing y guardado en la caché), para que el tiempo no delate qué correos existen. Se suma al `Timebox` que Fortify ya aplica con `authenticateUsing`.

## §4. El enlace de recuperación no lleva el correo en la dirección

**Decisión**: la notificación `ResetPassword` de Laravel pone el correo en la dirección (`?email=…`), y eso contradice FR-034 y la constitución. Con `ResetPassword::createUrlUsing()`, el enlace queda así:

```
/restablecer-contrasena/{token}?cuenta={correo cifrado con Crypt::encryptString}
```

El controlador propio `NuevaContrasenaController@mostrar` descifra `cuenta`. Si no se puede descifrar, o si `Password::broker()->tokenExists()` dice que el token venció o ya se usó, muestra la vista "enlace no válido" con el botón para pedir otro (escenario 4 de la historia 3). Si todo está bien, pinta el formulario de dos contraseñas con el correo en un campo oculto, que viaja en el cuerpo del POST y nunca en la dirección.

`NuevaContrasenaController@guardar` valida con `CrearNuevaContrasenaRequest` y llama a la acción `RestablecerContrasena`. La acción usa `Password::broker()->reset()`; dentro del callback del broker, en una transacción, guarda la contraseña, registra `contrasena.restablecida` y cierra todas las sesiones de la cuenta (§8). La vigencia de 60 minutos y la regla de un solo uso son las del broker (`config/auth.php`: `expire` 60). El broker borra el token anterior cada vez que se pide uno nuevo, así que el enlace anterior deja de servir (escenario 5).

**Por qué**: el broker de Laravel guarda el token por correo y lo necesita para validarlo. Cifrar el correo con la `APP_KEY` cumple "sin datos personales en URLs" sin cambiar la tabla `password_reset_tokens`.

**Alternativas descartadas**:
- **Pedir el correo en el formulario**: contradice FR-036 (dos campos de contraseña).
- **Un repositorio de tokens propio indexado por token**: más código y cambiar una tabla de Laravel.

## §5. Recuperación que no revela si el correo existe

**Decisión**: se registran implementaciones propias de los contratos de Fortify `SuccessfulPasswordResetLinkRequestResponse` y `FailedPasswordResetLinkRequestResponse`. **Las dos** devuelven lo mismo: `back()->withInput(['email'])->with('enlace_enviado', true)`. Así, un correo inexistente (`INVALID_USER`) y un correo que pidió otro enlace hace menos de 60 segundos (`RESET_THROTTLED`) responden igual que un envío correcto (FR-021, FR-022 y SC-004). La vista muestra la caja "Revisa tu correo" de los diseños `02b`, `MP02b` y `MS02b`. "Enviar de nuevo" reenvía el mismo formulario con el correo conservado en `old()`.

**Por qué**: es la regla de la constitución, y Fortify permite cambiar estas dos respuestas sin tocar su controlador.

## §6. Verificación de correo solo para padres

**Decisión**:
- `User` implementa `MustVerifyEmail`.
- Las rutas de padres llevan el middleware `verified`, que redirige a `verification.notice`. Las de administradora y staff no lo llevan.
- La cuenta de la administradora se crea verificada (§11). Las de staff las verificará la 003 al aceptar la invitación, y las *factories* crean cuentas verificadas por defecto.
- `config/auth.php` pasa a `verification.expire = 1440` (24 horas).
- La verificación la hace el controlador propio `VerificarCorreoController`. Revisa la firma con `$request->hasValidSignature()` y que `id` y `hash` correspondan a la cuenta con sesión. Si algo falla, redirige a "Revisa tu correo" con un aviso de error y la opción de reenviar; no muestra la página 403 (escenario 6 de la historia 2 y el caso límite "enlace abierto con otra cuenta").
- Si la cuenta ya está verificada, lleva a la página inicial sin cambiar nada (escenario 7).
- Si todo está bien, la acción `VerificarCorreo` marca el correo como verificado y registra `correo.verificado` en una transacción.
- La ruta de verificación lleva `auth`: abrir el enlace sin sesión pide iniciar sesión, y Fortify regresa al enlace con `redirect()->intended()` (escenario 10).
- "Ya verifiqué mi correo" es un GET a `verification.comprobar` (`ComprobarVerificacionController`). Si el correo está verificado, lleva a la página inicial de padres; si no, regresa con un aviso informativo (escenario 9).

**Autorización**: todas las rutas de verificación y "Corregir mi correo" llevan el Gate `verificar-correo-propio` (solo padres), por la constitución II ("toda ruta protegida tiene una Policy o Gate").

**Hash en la dirección del enlace**: el enlace de Laravel lleva el `id` de la cuenta y el `sha1` del correo, nunca el correo en claro. Se acepta, igual que el `id` en otras rutas.

## §7. Límites de intentos

| Límite | Dónde | Valor | Respuesta al rebasarlo |
|---|---|---|---|
| Inicio de sesión (`LoginRateLimiter` de Fortify) | `config/fortify.php`: `limiters.login` en `null` | 5 intentos **fallidos** por minuto por correo (o cuenta) e IP; un inicio correcto limpia el contador | Fortify responde con un error de validación y el texto `auth.throttle` en español, con los segundos de espera (escenario 4 de la historia 1). |
| Enlace de recuperación por correo | Broker (`config/auth.php`: `throttle` 60) | 1 por minuto | La misma respuesta que un envío correcto (§5). |
| `recuperar-contrasena` (`RateLimiter::for`) | Ruta `password.email` | 6 por hora por IP | `back()` con un aviso de advertencia ("Espera unos minutos antes de volver a intentarlo"), igual para cualquier correo. |
| `reenviar-verificacion` (`RateLimiter::for`) | Ruta `verification.send` | 1 por minuto y 6 por hora por cuenta | `back()` con un aviso de advertencia. |
| `crear-cuenta` (`RateLimiter::for`; revisión del PR #7) | Ruta `registro.guardar` | 10 por hora por IP (deja margen para varias familias en la misma red) | `back()` con un aviso de advertencia. |
| `corregir-correo` (`RateLimiter::for`; revisión del PR #7) | Ruta `verification.corregir.guardar` | 6 por hora por cuenta (pide la contraseña y envía el correo 1) | `back()` con un aviso de advertencia. |

**Por qué estas respuestas**: los limitadores con `->response()` evitan la página 429, que la 001 no tiene en español.

**Por qué `limiters.login` en `null`** (verificado en T003): si `limiters.login` tiene un nombre, Fortify quita su paso `EnsureLoginIsNotThrottled` y espera que la ruta lleve el middleware `throttle:login`, que solo existe en sus rutas propias (aquí se usan `ignoreRoutes()`). Con `null`, el paso se queda en la *pipeline* y usa `LoginRateLimiter`: cuenta solo los intentos fallidos, bloquea a partir del quinto durante 60 segundos y responde con `auth.throttle`. Es exactamente FR-003.

## §8. Vencimiento de la sesión, cookies y cierre de otras sesiones

**Configuración de la sesión**: `SESSION_LIFETIME=60` en `.env.example` y en el valor por defecto de `config/session.php`. Además, `SESSION_SECURE_COOKIE=true`, `http_only` en `true` y `same_site` en `lax`. El *driver* ya es `database` desde la 001. Una prueba verifica estos valores (FR-007 y FR-008).

**Aviso de sesión vencida**: Laravel no distingue "nunca tuvo sesión" de "su sesión venció". Por eso, al iniciar sesión se guarda la cookie `sesion_previa`, que es `HttpOnly`, vale `1` y no lleva datos personales. Al cerrar sesión se borra. Cuando `redirectGuestsTo` manda a "Iniciar sesión" a alguien que trae esa cookie, agrega el aviso informativo "Tu sesión venció por inactividad" y borra la cookie. La guardan y la borran *listeners* de los eventos `Login` y `Logout`, que no cambian datos y no necesitan transacción.

**Botón "atrás"**: el grupo de rutas con sesión lleva `cache.headers:private;no_store`, para que el navegador no muestre desde su caché páginas con datos después de cerrar sesión (escenario 5 de la historia 1).

**Cerrar las demás sesiones**: la acción `CerrarOtrasSesiones::ejecutar(User $cuenta, ?string $sesionActual)` borra de la tabla `sessions` las filas de la cuenta, salvo la sesión actual. Se usa al restablecer la contraseña (sin sesión actual, así que se cierran todas) y al cambiarla desde "Mi cuenta" (se conserva la actual). Con sesiones en base de datos es directo y se puede probar.

**Alternativa descartada**: `Auth::logoutOtherDevices()` junto con el middleware `auth.session`. Depende de comparar el hash de la contraseña en cada petición, y no sirve para el restablecimiento sin sesión.

**Cerrar sesión**: el controlador propio `CerrarSesionController` llama a la acción `CerrarSesion`, que reemplaza a `CerrarSesionDemo` (§10). La acción registra `sesion.cerrada` en una transacción y después hace `logout`, `invalidate` y `regenerateToken`. Fortify no registra su ruta `logout` (§2).

## §9. A dónde lleva el inicio de sesión

**Decisión**: una implementación propia del contrato `LoginResponse` de Fortify (`App\Http\Respuestas\RespuestaInicioDeSesion`) toma la dirección guardada en `url.intended` y busca su ruta:

- Si la ruta no tiene el parámetro `rol`, o si el Gate `acceder-como-rol` permite ese `rol` a la cuenta (`Gate::forUser($cuenta)->allows(...)`, el mismo Gate que protege la ruta), la persona va ahí.
- Si no, va a `route($cuenta->rol->rutaInicio())`.

Las páginas por rol ya fijan `rol` con `defaults()` desde la 001.

`redirectGuestsTo` pasa de `entrada` a `login`, y `redirectUsersTo` no cambia (FR-009 y FR-011).

**Alternativa descartada**: `redirect()->intended()` sin revisar el rol. Llevaría a una página 403 a quien abrió un enlace de otro rol (escenario 1 de la historia 1).

## §10. Qué pasa con las piezas provisionales de la 001

| Pieza de la 001 | Qué pasa en la 002 |
|---|---|
| Ruta `entrada` (`/acceso`), `EntradaController` y `entrada/provisional.blade.php` | Se eliminan. `raiz` y `redirectGuestsTo` llevan a `login`. Con el modo demo activo, "Iniciar sesión" muestra la franja "Modo demo" (FR-010 y FR-011). |
| `CerrarSesionDemo` | Se reemplaza por `CerrarSesion`, sin `origen`. La ruta `cerrar-sesion` y su controlador se conservan, y ahora llevan a `login`. |
| `IniciarSesionDemo` | **Se conserva**: "Entrar como…" sigue registrando `{"origen": "modo_demo"}`. |
| `tests/Feature/Acceso/EntradaYCerrarSesionTest.php` | Se actualiza a los nuevos destinos. |

Se avisa al responsable de la 001 en el pull request.

## §11. Cuenta de la administradora al instalar

**Decisión**: el comando `administradora:crear` (`app/Console/Commands/CrearAdministradora.php`) pide nombre(s), apellido paterno, apellido materno (opcional) y correo. También los acepta como opciones (`--nombre`, `--apellido-paterno`, `--apellido-materno` y `--correo`) para usarlo con `--no-interaction`.

El comando valida los datos con las mismas reglas del registro (sin teléfono ni contraseña) y llama a la acción `CrearCuentaDeAdministradora`. La acción:

1. Se niega si ya existe una administradora.
2. En una transacción, crea la cuenta con el correo verificado, sin contraseña y sin teléfono, y registra `cuenta.creada` con `{"rol": "administradora"}`, sin usuario porque se ejecuta desde la consola.
3. Fuera de la transacción, envía el correo 2 con `Password::broker()->sendResetLink()`.

Para eso, la columna `password` de `users` pasa a admitir nulos (ver data-model). Si el correo no se puede enviar, el comando lo dice y recuerda que la encargada puede usar "¿Olvidaste tu contraseña?" (supuesto de la especificación).

**Por qué un comando**: se ejecuta una vez por instalación; un seeder no puede negarse con un mensaje claro ni pedir datos. El comando no se registra en `demo:preparar`.

## §12. Correos 1 y 2

**Decisión**: `VerifyEmail::toMailUsing()` y `ResetPassword::toMailUsing()` construyen un `MailMessage` con:
- el asunto en español ("Confirma tu correo" y "Crea una nueva contraseña");
- una vista Blade propia (`correos/verificacion` y `correos/recuperacion`) que extiende un layout de correo común (`correos/layout`), con los logotipos incrustados con `$message->embed()`, el botón, la vigencia ("vence en 24 horas" y "vence en 60 minutos") y la firma "Programa Explorando, creando e innovando en la FIAD" (FR-031).

El layout de correo queda disponible para los correos 3 a 12 y se anota en "Piezas ya disponibles".

**Envío**: síncrono, porque la constitución no permite *workers* permanentes. Los correos se envían **después** de cerrar la transacción, así que un fallo del envío no revierte la cuenta. Si el envío falla al crear la cuenta o al cambiar el correo, la persona llega igual a "Revisa tu correo" con un aviso de advertencia que le pide usar "Reenviar correo". No se escribe nada en el log (regla de arquitectura).

## §13. Formularios: normalización y mensajes en español

- `CrearCuentaRequest` y `ActualizarDatosDeContactoRequest`, en `prepareForValidation()`:
  - pasan el correo a minúsculas y le quitan los espacios;
  - quitan espacios y guiones del teléfono (FR-014 y FR-015).
- Reglas: `nombre` y `apellido_paterno` son obligatorios y `apellido_materno` es opcional (los tres de 100 caracteres como máximo, como en la migración de la 001). El correo es `email` con un máximo de 255, único en `users`. El teléfono es `digits:10`. La contraseña es `Password::min(8)` y `confirmed`.
- El mensaje de correo duplicado es propio: "Ya existe una cuenta con este correo. Inicia sesión o recupera tu contraseña." (escenario 3 de la historia 2).
- La 001 no publicó archivos de idioma. La 002 crea a mano `lang/es/auth.php`, `lang/es/passwords.php` y `lang/es/validation.php`, solo con los mensajes que usan sus formularios y los nombres de sus atributos, sin paquetes de traducciones (no se agregan dependencias). `APP_LOCALE=es` ya está desde la 001.
- **Cambio de correo en "Mi cuenta"**: `contrasena_actual` es obligatoria y `current_password` solo cuando el correo cambia (`Rule::requiredIf`). La acción `ActualizarDatosDeContacto`, en una transacción:
  1. guarda los cambios;
  2. si cambió el correo, pone `email_verified_at` en nulo;
  3. registra `cuenta.editada` con los **nombres** de los campos que cambiaron, salvo el correo (valores en nulo), y, si cambió el correo, `correo.cambiado` sin valores.

  "Corregir mi correo" (aclaración del 2026-12-17) reutiliza la misma acción, con `CorregirCorreoRequest` (correo nuevo y contraseña actual siempre obligatoria), desde "Revisa tu correo".

  Después envía el correo 1 a la nueva dirección y el controlador redirige a `verification.notice` (FR-026a). **Desde el issue #11 esto vale solo para "Corregir mi correo"; "Mi cuenta" sigue §16.**

## §14. Ajustes a componentes de la 001

`<x-campo>` no reenvía atributos al `<input>` y no tiene lugar para un enlace junto a la etiqueta. La 002 le agrega, sin romper los usos actuales:
- la propiedad opcional `autocompletar` (atributo `autocomplete`: `email`, `current-password`, `new-password`, `tel`, `given-name`…);
- el *slot* opcional `junto_a_etiqueta`, para "¿Olvidaste tu contraseña?".

Se agrega el ícono `flecha-izquierda` (Lucide, `arrow-left`) para "Volver a iniciar sesión". Las pruebas de `ComponentesTest` de la 001 se amplían con los casos nuevos. Se avisa en el pull request.

**Layout de acceso**: los diseños de la 002 usan un panel verde partido (`01`, `P01`, `02`, `P02` y `P03`; en el celular, una franja verde arriba, como `MS00` y `MP02`), distinto del `<x-layouts.publico>` centrado de la 001. Se crea `<x-layouts.acceso>`, con los avisos breves y la franja "Modo demo", en lugar de modificar el de la 001, que siguen usando las páginas de error.

## §15. Datos de demostración

- `UserFactory` agrega `telefono` (10 dígitos que empiezan con `646`) y `recibe_avisos` (`true`) en `definition()`, más los estados `sinContrasena()` y `sinAvisos()`. Con eso, los padres de `DemoUsuariosSeeder` ya tienen teléfono sin modificar el seeder de la 001.
- `DemoAccesoSeeder` (al final de `config/demo.php`) crea un padre con el correo sin verificar, para mostrar "Revisa tu correo" en las demostraciones.

## §16. Conservar el correo anterior hasta verificar el nuevo (issue #11)

**Problema**: al cambiar el correo en "Mi cuenta", `email` cambia de inmediato. Si está mal escrito, quien tenga esa dirección puede pedir el correo 2 y quedarse con la cuenta y los datos de los hijos.

**Decisión**: la columna `users.correo_pendiente` guarda el correo nuevo y `email` no cambia hasta verificarlo. Como el inicio de sesión, el correo 2 y los avisos leen `email`, ninguno necesita cambios.

- El correo 1 se envía a la dirección pendiente con la misma vista y la misma ruta firmada (`verification.verify`), con el `sha1` del correo pendiente. Un pendiente nuevo o cancelado invalida solo el enlace anterior, porque el `hash` ya no coincide.
- El enlace exige la sesión de la cuenta: quien reciba por error el correo 1 no puede usarlo.
- `ConfirmarCorreoPendiente` lo confirma en una transacción con la fila bloqueada y vuelve a revisar que ninguna cuenta use ese correo. El índice único de `email` cubre dos confirmaciones a la vez.
- `RestablecerContrasena` descarta el pendiente: si otra persona pidió el cambio, el dueño lo anula al recuperar su cuenta.
- "Corregir mi correo" no cambia (FR-026d).
- Cambiar el correo en "Mi cuenta" se limita a 6 veces por hora: antes, cada cambio dejaba la cuenta sin verificar y no se podía repetir desde ahí.

**Alternativas descartadas**:
- **Una tabla de cambios pendientes**: solo hay uno por cuenta.
- **Bloquear la recuperación mientras el correo no esté verificado**: deja sin salida a quien se equivocó.

**No se incluye**: un correo a la dirección anterior para avisar del cambio. `docs/correos.md` no lo tiene y agregarlo es una decisión del equipo.
