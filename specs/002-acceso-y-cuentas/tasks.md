---
description: "Lista de tareas de la funcionalidad 002 · Acceso y cuentas"
---

# Tareas: Acceso y cuentas

**Entrada**: documentos de diseño de `specs/002-acceso-y-cuentas/`: [plan.md](plan.md), [spec.md](spec.md), [research.md](research.md), [data-model.md](data-model.md), [contracts/](contracts/) y [quickstart.md](quickstart.md).

**Pruebas**: son obligatorias. La constitución (principio VI) exige al menos una prueba automática por criterio de aceptación y pruebas de acceso denegado por rol. Dentro de cada historia, las pruebas se escriben primero y deben fallar antes de implementar.

**Organización**: por historia de usuario de la especificación (US1 a US5), en orden de prioridad. Las fases 1 y 2 bloquean a todas las historias.

## Formato: `[ID] [P?] [Historia] Descripción`

- **[P]**: se puede hacer en paralelo (archivos distintos, sin depender de tareas pendientes).
- **[USn]**: historia de usuario a la que pertenece la tarea.
- Todos los comandos se ejecutan con `./vendor/bin/sail` (abreviado `sail`).
- **Piezas de la 001**: cuando una tarea cambia una pieza de la 001, se anota para avisarlo en el pull request ("Reglas para trabajar en paralelo" de `docs/funcionalidades.md`).
- Al terminar cada tarea: `sail pest` (al menos las pruebas afectadas), `sail pint --dirty --format agent` y `sail php vendor/bin/phpstan analyse`.

---

## Fase 1: Preparación (infraestructura compartida)

**Propósito**: instalar Fortify, confirmar sus firmas y dejar la configuración de sesión y autenticación (research §1, §2, §6 y §8).

- [X] T001 Verificar que estás en la rama `002-acceso-y-cuentas` con el árbol limpio. Ejecutar `sail up -d` y `sail composer install`, y comprobar que el servidor MCP de Boost responde (`sail artisan boost:mcp`).
- [X] T002 Instalar Fortify con `sail composer require laravel/fortify` y publicar su configuración y su proveedor con `sail artisan fortify:install --no-interaction`. Borrar lo que el instalador cree y la 002 no usa: `app/Actions/Fortify/*`, la migración de dos factores si existe y las vistas de ejemplo. Registrar `App\Providers\FortifyServiceProvider` en `bootstrap/providers.php`. **Nota**: los nombres de clases y métodos que se usan aquí y en el resto de las tareas vienen de research.md, escrito sin consultar la documentación (aviso al inicio de ese documento); T003 los confirma.
- [X] T003 Con `search-docs` de Boost (paquete `laravel/fortify`), confirmar estas firmas:
  - `Fortify::ignoreRoutes()`, `Fortify::authenticateUsing()`, `Fortify::loginView()`, `Fortify::requestPasswordResetLinkView()` y `Fortify::verifyEmailView()`;
  - los contratos `LoginResponse`, `SuccessfulPasswordResetLinkRequestResponse` y `FailedPasswordResetLinkRequestResponse`;
  - las claves `limiters` y `lowercase_usernames` de `config/fortify.php`;
  - el nombre de ruta `login.store`.

  Confirmar también las de Laravel: `ResetPassword::createUrlUsing()` y `toMailUsing()`, `VerifyEmail::toMailUsing()`, `Password::broker()->tokenExists()` y `cache.headers` con `no_store`. Si algo no coincide, detenerse y corregir `specs/002-acceso-y-cuentas/research.md` y los contratos antes de seguir (constitución, principio III).
- [X] T004 [P] Configurar `config/fortify.php`:
  - `guard` en `web`;
  - `lowercase_usernames` en `true`;
  - `limiters.login` en `null` (research §7, verificado en T003);
  - `views` en `true`;
  - `features` solo con `Features::resetPasswords()` y `Features::emailVerification()`.
- [X] T005 [P] Ajustar `config/session.php`: `lifetime` de 60 por defecto, `secure` en `true` por defecto, `http_only` en `true` y `same_site` en `lax`. En `.env.example`, poner `SESSION_LIFETIME=60` y `SESSION_SECURE_COOKIE=true` con un comentario que cite la constitución ("Sesiones"). Actualizar el `.env` local.
- [X] T006 [P] Ajustar `config/auth.php`: `verification.expire` en 1440 (24 horas). Confirmar `passwords.users.expire` en 60 y `throttle` en 60 (research §4 y §7).
- [X] T007 [P] Crear `lang/es/auth.php` con `failed` ("El correo o la contraseña no son correctos.") y `throttle` ("Demasiados intentos. Intenta de nuevo en :seconds segundos."). Crear `lang/es/passwords.php` con los estados del broker, en español y con el texto que no revela si el correo existe.
- [X] T008 [P] Crear `lang/es/validation.php` solo con las reglas que usa la 002: `required`, `string`, `max`, `email`, `unique`, `digits`, `confirmed`, `min`, `boolean`, `current_password` y `required_if`. Agregar sus `attributes` en español: `nombre`, `apellido_paterno`, `apellido_materno`, `email` (correo electrónico), `telefono`, `password` (contraseña), `contrasena_actual` y `recibe_avisos` (research §13).

**Punto de control**: Fortify instalado, firmas confirmadas y configuración lista.

---

## Fase 2: Base común (prerrequisitos que bloquean)

**Propósito**: el modelo de datos, el layout de acceso, los ajustes de componentes y el proveedor de Fortify que usan todas las historias.

**⚠️ Ninguna historia empieza antes de terminar esta fase.**

- [X] T009 Crear la migración `database/migrations/2026_12_17_000000_agregar_contacto_y_avisos_a_users_table.php` según data-model.md: agrega `User.telefono` y `User.recibe_avisos` y hace nula `User.password`. Su `down()` debe negarse con un mensaje claro si hay contraseñas nulas. No tocar la migración de la 001. Ejecutar `sail artisan migrate`.
- [X] T010 Actualizar `app/Models/User.php` según data-model.md, "Modelo `User`": implementar `MustVerifyEmail`, agregar `User.telefono` y `User.recibe_avisos` a `$fillable` y `casts()`, completar el PHPDoc (incluido `User.password` nulo) y agregar el método `tieneContrasena(): bool`.
- [X] T011 [P] Actualizar `database/factories/UserFactory.php`. En `definition()`, agregar `User.telefono` (10 dígitos que empiezan con `646`) y `User.recibe_avisos` (`true`). Agregar los estados `sinContrasena()` y `sinAvisos()`. Es una pieza de la 001: avisar en el pull request.
- [X] T012 [P] Ampliar `tests/Unit/UserTest.php` con `tieneContrasena()` (con y sin contraseña) y con el valor por defecto de `recibe_avisos` al crear sin indicarlo.
- [X] T013 [P] Ampliar `<x-campo>` en `app/View/Components/Campo.php` y `resources/views/components/campo.blade.php`. Agregar la propiedad opcional `autocompletar` (atributo `autocomplete`) y el *slot* opcional `junto_a_etiqueta`, que se pinta a la derecha de la etiqueta (research §14). Los usos actuales no deben cambiar. Es una pieza de la 001: avisar en el pull request.
- [X] T014 [P] Crear el ícono `resources/views/components/iconos/flecha-izquierda.blade.php` (Lucide `arrow-left`, con la misma estructura que los demás íconos).
- [X] T015 [P] Ampliar `tests/Feature/Interfaz/ComponentesTest.php`: `<x-campo>` pinta `autocomplete` y el *slot* `junto_a_etiqueta` solo cuando se pasan, y `<x-icono nombre="flecha-izquierda">` se pinta.
- [X] T016 Crear `resources/views/components/layouts/acceso.blade.php` (research §14), con las props `titulo` y un *slot*:
  - **Escritorio**: panel verde izquierdo con `<x-logotipos>`, "FIAD · UABC ENSENADA", el título "Explorando, creando e innovando en la FIAD" y la descripción; contenido a la derecha.
  - **Celular**: franja verde arriba con lo mismo.
  - Incluye `<x-avisos-breves />` y `<x-aviso-modo-demo />`.
  - Se compara con `admin/01_Iniciar-sesion.png` y `staff/MS00_Iniciar-sesion.png`.
- [X] T017 [P] Crear el layout de correo `resources/views/correos/layout.blade.php` y el botón `resources/views/correos/boton.blade.php` (contracts/correos-y-comando.md): logotipos incrustados con `$message->embed()`, estilos en línea y la firma "Programa Explorando, creando e innovando en la FIAD".
- [X] T018 Crear `app/Providers/FortifyServiceProvider.php` con `Fortify::ignoreRoutes()` en `register()`. El límite de inicio de sesión lo da el `LoginRateLimiter` de Fortify (research §7); no hace falta definir un limitador propio. En `app/Providers/AppServiceProvider.php`, definir el Gate `verificar-correo-propio` (solo `Rol::Padre`; contracts/rutas.md). Las vistas, `authenticateUsing` y las respuestas las agregan las historias.
- [X] T019 Prueba de humo en `tests/Feature/Acceso/ConfiguracionDeAccesoTest.php`. Comprueba que Fortify no registra sus rutas en inglés (`/login`, `/register`, `/forgot-password` y `/user/profile-information` dan 404) y que `users` tiene `telefono`, `recibe_avisos` y `password` nula.

**Punto de control**: base lista; las historias pueden empezar.

---

## Fase 3: Historia de usuario 1 - Iniciar y cerrar sesión con correo y contraseña (Prioridad: P1) 🎯 MVP

**Objetivo**: los tres roles entran con correo y contraseña y llegan a su página inicial; cerrar sesión invalida la sesión; la sesión vence a los 60 minutos; hay límite de intentos y auditoría.

**Prueba independiente**: con una cuenta de cada rol creada por *factory*, entrar, llegar a su página, cerrar sesión y comprobar que las páginas con sesión ya no abren (quickstart, historia 1).

### Pruebas de la historia 1

- [X] T020 [P] [US1] Crear `tests/Feature/Acceso/IniciarSesionTest.php` con los escenarios 1 a 4, 7 y 8 de la historia 1:
  - Cada rol llega a `Rol::rutaInicio()`.
  - Regresa a la página intentada de su rol; una página de otro rol lleva a su propio inicio.
  - El mensaje es el mismo con un correo inexistente, con una contraseña incorrecta y con una cuenta `sinContrasena()`; el correo se conserva.
  - El correo con mayúsculas y espacios funciona.
  - El sexto intento en un minuto se rechaza con `auth.throttle`.
  - Con sesión, `login` redirige.
  - La franja "Modo demo" aparece solo con el modo demo activo (helper `arrancarCon()`).
  - Auditoría: `sesion.iniciada` con `{"origen": "contrasena"}`; `sesion.fallida` ligada a la cuenta, o sin cuenta y sin el correo escrito en ningún campo.
  - No hay casilla "Recordarme".
  - El identificador de sesión cambia después de iniciar sesión (`session()->getId()` antes y después).
- [X] T021 [P] [US1] Crear `tests/Feature/Acceso/CerrarSesionTest.php` (escenario 5): POST a `cerrar-sesion` invalida la sesión, regenera el token, lleva a `login` y registra `sesion.cerrada` sin `origen`. GET a `/cerrar-sesion` no cierra la sesión. Las páginas con sesión responden con `Cache-Control` que incluye `no-store`. Si la auditoría falla, la sesión sigue abierta. Si se borra la cuenta con la sesión abierta, la siguiente página lleva a `login`.
- [X] T022 [P] [US1] Crear `tests/Feature/Acceso/VencimientoDeSesionTest.php` (escenario 6, FR-007 y FR-008):
  - La configuración es `database`, 60 minutos, `secure`, `http_only` y `lax`.
  - Una petición sin sesión con la cookie `sesion_previa` llega a `login` con el aviso "Tu sesión venció por inactividad" y la cookie se borra; sin la cookie no hay aviso.
  - Iniciar sesión pone la cookie y cerrar sesión la borra.
  - Después de 61 minutos sin actividad (`travel(61)->minutes()`), una página con sesión lleva a `login`.
  - Un POST con la sesión vencida responde 419.
- [X] T023 [US1] Actualizar `tests/Feature/Acceso/EntradaYCerrarSesionTest.php` de la 001: `raiz` y las rutas protegidas sin sesión llevan a `login`, y la ruta `entrada` (`/acceso`) ya no existe (404). "Entrar como…" sigue registrando `{"origen": "modo_demo"}` y regenera el identificador de sesión, en `tests/Feature/Demo/EntrarComoTest.php`.

### Implementación de la historia 1

- [X] T024 [P] [US1] Crear la acción `app/Acciones/IniciarSesion.php` (contracts/auditoria.md): busca la cuenta por correo, revisa `tieneContrasena()` y `Hash::check`, registra `sesion.iniciada` o `sesion.fallida` en una transacción y devuelve `?User`. No guarda el correo escrito.
- [X] T025 [P] [US1] Crear la acción `app/Acciones/CerrarSesion.php`: registra `sesion.cerrada` en una transacción y después hace `logout`, `invalidate` y `regenerateToken`. Borrar `app/Acciones/CerrarSesionDemo.php` y actualizar `app/Http/Controllers/CerrarSesionController.php` para que use `CerrarSesion` y redirija a `login`.
- [X] T026 [P] [US1] Crear `app/Http/Respuestas/RespuestaInicioDeSesion.php`, que implementa `LoginResponse` de Fortify (research §9): toma `url.intended`, busca su ruta y respeta el parámetro `rol`; si no corresponde, va a `Rol::rutaInicio()`.
- [X] T027 [P] [US1] Crear `app/Listeners/MarcarSesionPrevia.php` para los eventos `Login` y `Logout`: pone o borra la cookie `sesion_previa` (`HttpOnly`, valor `1`, sin datos personales).
- [X] T028 [US1] Completar `app/Providers/FortifyServiceProvider.php`: `Fortify::loginView()` → `acceso.iniciar-sesion`, `Fortify::authenticateUsing()` → `IniciarSesion`, y registrar `RespuestaInicioDeSesion` como `LoginResponse`.
- [X] T029 [US1] Crear la vista `resources/views/acceso/iniciar-sesion.blade.php` con `<x-layouts.acceso>`:
  - título y subtítulo de `01` y `M01`;
  - `<x-campo>` de correo (`autocompletar="email"`, `type=email`) y de contraseña (`autocompletar="current-password"`), con el enlace "¿Olvidaste tu contraseña?" en `junto_a_etiqueta` (→ `password.request`);
  - botón "Iniciar sesión";
  - separador y "¿Eres madre, padre o tutor? Crea tu cuenta" (→ `registro`) y el texto para el staff.
  - Sin Google y sin "Prototipo: entrar como staff" (FR-036).
- [X] T030 [US1] Actualizar `routes/web.php` según contracts/rutas.md:
  - Grupo `guest` con `GET /iniciar-sesion` (`login`) y `POST /iniciar-sesion` (`login.store`), con los controladores de Fortify.
  - Agregar `cache.headers:private;no_store` al grupo `auth`.
  - Eliminar la ruta `entrada`, `app/Http/Controllers/EntradaController.php` y `resources/views/entrada/provisional.blade.php`.
  - En `app/Http/Controllers/InicioController.php`, `raiz` sin sesión → `login`.
- [X] T031 [US1] Actualizar `bootstrap/app.php`: `redirectGuestsTo` → `route('login')` y, si llega la cookie `sesion_previa`, poner el aviso informativo de sesión vencida y borrar la cookie (research §8). Actualizar los enlaces de `resources/views/errors/403.blade.php`, `404.blade.php` y `419.blade.php` (y `app/View/Components/PaginaError.php` si construye la ruta) de `entrada` a `login`. Es una pieza de la 001: avisar en el pull request.
- [X] T032 [US1] Ejecutar `sail pest tests/Feature/Acceso tests/Feature/Demo tests/Feature/Errores` y dejar en verde T020 a T023.

**Punto de control**: la historia 1 funciona sola. Ya se puede entrar al sistema sin el modo demo.

---

## Fase 4: Historia de usuario 2 - Crear cuenta de padre y verificar el correo (Prioridad: P1)

**Objetivo**: un padre crea su cuenta, recibe el correo 1 y, hasta verificar, solo ve "Revisa tu correo".

**Prueba independiente**: crear la cuenta, ver el correo 1 con `Notification::fake()`, intentar `familias.inicio` (→ `verification.notice`), abrir el enlace firmado y llegar a la página inicial (quickstart, historia 2).

### Pruebas de la historia 2

- [X] T033 [P] [US2] Crear `tests/Feature/Acceso/CrearCuentaTest.php` (escenarios 1 a 3, FR-012 a FR-017):
  - Cuenta con rol padre, `recibe_avisos` en `true`, sin verificar y con sesión iniciada; redirige a `verification.notice`.
  - Se envía `VerifyEmail` a la cuenta.
  - Auditoría: `cuenta.creada` con `{"rol": "padre"}` y `sesion.iniciada` con `{"origen": "registro"}`.
  - Validaciones de cada campo según data-model.md, "Reglas de validación" (`User.nombre`, `User.apellido_paterno`, `User.apellido_materno`, `User.email`, `User.telefono` y `User.password`).
  - "646 123-4567" se guarda como `6461234567`.
  - El correo se guarda en minúsculas y sin espacios.
  - Correo duplicado (también con otra capitalización) → mensaje propio y ninguna cuenta nueva.
  - Enviar `rol=administradora` en el cuerpo crea igual una cuenta de padre.
  - Las contraseñas no se devuelven en `old()`.
  - Con sesión, `registro` redirige.
  - El identificador de sesión cambia al crear la cuenta.
- [X] T034 [P] [US2] Crear `tests/Feature/Acceso/VerificarCorreoTest.php` (escenarios 4 a 10):
  - Sin verificar, `familias.inicio` → `verification.notice`, y la vista muestra el correo de la cuenta.
  - Enlace válido → verificado, `correo.verificado`, inicio de padres con aviso.
  - Enlace a las 24 horas y 1 minuto (`travel`) → no verifica y muestra un aviso de error.
  - Firma alterada → no verifica.
  - Enlace de otra cuenta → ninguna de las dos cambia.
  - Ya verificada → inicio sin cambios.
  - Sin sesión → `login` y, al entrar, se completa.
  - "Reenviar correo": envía `VerifyEmail`; el segundo intento en el mismo minuto recibe el aviso de espera; el séptimo en la hora, también.
  - `verification.comprobar`: sin verificar regresa con un aviso; verificada va al inicio.
  - Administradora y staff verificados nunca ven "Revisa tu correo", y reciben 403 en las rutas de verificación y de "Corregir mi correo" (Gate `verificar-correo-propio`).
  - "Corregir mi correo" (escenario 11): con la contraseña correcta, el correo cambia, sigue sin verificar, se envía `VerifyEmail` a la nueva dirección y se registra `correo.cambiado`; con la contraseña incorrecta o un correo repetido, nada cambia; con la cuenta verificada, el GET lleva a `familias.mi-cuenta`.

### Implementación de la historia 2

- [X] T035 [P] [US2] Crear `app/Http/Requests/Acceso/CrearCuentaRequest.php`. En `prepareForValidation()`, pasar el correo a minúsculas sin espacios y quitar espacios y guiones del teléfono. Las reglas son las de data-model.md, "Reglas de validación", columna "Registro", para `User.nombre`, `User.apellido_paterno`, `User.apellido_materno`, `User.email`, `User.telefono` y `User.password`. Mensaje propio para `email.unique` (research §13).
- [X] T036 [P] [US2] Crear la acción `app/Acciones/CrearCuentaDePadre.php` (contracts/auditoria.md). En una transacción: crea la cuenta solo con los campos validados (rol `Rol::Padre`, `User.recibe_avisos` en `true`, `email_verified_at` nulo), inicia sesión y registra `cuenta.creada` y `sesion.iniciada` con `{"origen": "registro"}`. Si la auditoría falla, cierra la sesión. Después regenera la sesión y dispara `Registered`.
- [X] T037 [P] [US2] Crear la acción `app/Acciones/VerificarCorreo.php`: `markEmailAsVerified()` y `correo.verificado` en una transacción; después dispara `Verified`.
- [X] T038 [P] [US2] Crear la acción `app/Acciones/ActualizarDatosDeContacto.php` (research §13 y contracts/auditoria.md); la usan "Corregir mi correo" (US2) y "Mi cuenta" (US4). En una transacción: guarda; si cambió el correo, pone `email_verified_at` en nulo; registra `cuenta.editada` solo si cambiaron nombre, apellidos o teléfono (sin `email`) y `correo.cambiado` si cambió el correo. Después de la transacción envía `VerifyEmail`. Devuelve `true` si cambió el correo.
- [X] T039 [US2] Crear `app/Http/Controllers/Acceso/RegistroController.php` (`mostrar` y `guardar`). `guardar` llama a `CrearCuentaDePadre` y redirige a `verification.notice` con un aviso de éxito. Si el envío del correo falla, muestra un aviso de advertencia que invita a "Reenviar correo", sin escribir en el log (research §12).
- [X] T040 [P] [US2] Crear `app/Http/Controllers/Acceso/VerificarCorreoController.php` (research §6): revisa `hasValidSignature()`, `id` y `hash`, y responde según contracts/rutas.md.
- [X] T041 [P] [US2] Crear `app/Http/Controllers/Acceso/ComprobarVerificacionController.php`.
- [X] T042 [US2] Crear `app/Http/Requests/Acceso/CorregirCorreoRequest.php`, con la normalización del correo de T035 y las reglas de data-model.md, columna "Corregir mi correo", para `User.email` y `contrasena_actual`. Crear también `app/Http/Controllers/Acceso/CorregirCorreoController.php` (`mostrar` y `guardar`, que llama a `ActualizarDatosDeContacto`), según contracts/rutas.md.
- [X] T043 [US2] En `app/Providers/AppServiceProvider.php`, agregar `VerifyEmail::toMailUsing()` con el asunto "Confirma tu correo" y la vista `resources/views/correos/verificacion.blade.php` (contracts/correos-y-comando.md, correo 1). Agregar también el limitador `reenviar-verificacion`: 1 por minuto y 6 por hora por cuenta, y con `->response()` regresa con un aviso de advertencia.
- [X] T044 [US2] Crear las vistas `resources/views/acceso/crear-cuenta.blade.php`, `resources/views/acceso/verificar-correo.blade.php` y `resources/views/acceso/corregir-correo.blade.php`.
  - **Crear cuenta** (`P02` y `MP02_Crear-cuenta`): "Volver a iniciar sesión" con `flecha-izquierda`; campos nombre(s), apellido paterno, apellido materno, correo, teléfono (`type=tel`, `autocompletar="tel"`), contraseña con la ayuda "Mínimo 8 caracteres." (`new-password`) y su confirmación.
  - **Revisa tu correo** (`P03` y `MP03`): el correo de la cuenta, la caja informativa, "Ya verifiqué mi correo" (→ `verification.comprobar`), "Reenviar correo" (POST a `verification.send`), el enlace "¿Escribiste mal tu correo? Corrígelo" (→ `verification.corregir`) y "Cerrar sesión".
  - **Corregir mi correo** (sin diseño; se adapta de `P03`, FR-036): correo nuevo (`autocompletar="email"`), contraseña actual (`current-password`), "Guardar y reenviar" y "Volver".
- [X] T045 [US2] Registrar en `app/Providers/FortifyServiceProvider.php` `Fortify::verifyEmailView()`. En `routes/web.php`, agregar:
  - `registro` y `registro.guardar` (grupo `guest`);
  - `verification.notice`, `verification.comprobar`, `verification.send` (con el limitador), `verification.verify` (`throttle:6,1`), `verification.corregir` y `verification.corregir.guardar`, en el grupo `auth` y todas con `can:verificar-correo-propio`;
  - `verified` a `familias.inicio`.
- [X] T046 [US2] Ejecutar `sail pest tests/Feature/Acceso` y dejar en verde T033 y T034.

**Punto de control**: las historias 1 y 2 funcionan; un padre nuevo entra al sistema sin ayuda.

---

## Fase 5: Historia de usuario 3 - Recuperar la contraseña (Prioridad: P1)

**Objetivo**: cualquier persona recupera su contraseña con un enlace de 60 minutos y de un solo uso, sin que el sistema revele qué correos existen.

**Prueba independiente**: pedir el enlace con un correo registrado y con uno no registrado (respuesta idéntica), usar el enlace y entrar con la nueva contraseña (quickstart, historia 3).

### Pruebas de la historia 3

- [X] T047 [P] [US3] Crear `tests/Feature/Acceso/RecuperarContrasenaTest.php` (escenarios 1 a 6, FR-021 a FR-024 y SC-004 a SC-005):
  - Respuesta idéntica (contenido de la página después de la redirección) para un correo registrado, uno no registrado y uno que repite antes de 60 segundos.
  - `ResetPassword` se envía solo al registrado.
  - El séptimo intento en una hora desde la misma IP recibe el aviso de espera.
  - La URL del correo no contiene el correo ni `email=`.
  - Con el enlace válido se ve el formulario; al guardar, cambia la contraseña, se borran todas las filas de `sessions` de la cuenta, se registra `contrasena.restablecida` y se redirige a `login` con un aviso.
  - Enlace vencido (61 minutos), usado, con `cuenta` alterada o anterior a uno nuevo → `acceso/enlace-no-valido`.
  - Contraseña corta o sin confirmar → errores.
  - Con sesión, `password.request` redirige.
  - Alguien bloqueado por el límite de inicio de sesión puede seguir pidiendo el enlace de recuperación.

### Implementación de la historia 3

- [X] T048 [P] [US3] Crear la acción `app/Acciones/CerrarOtrasSesiones.php` (research §8): borra las filas de `sessions` de la cuenta, salvo `$sesionActual`, y devuelve cuántas borró.
- [X] T049 [P] [US3] Crear `app/Http/Respuestas/RespuestaEnlaceDeRecuperacion.php`, que implementa los contratos de éxito y de fallo de la solicitud del enlace con la **misma** respuesta: `back()->withInput(['email'])->with('enlace_enviado', true)` (research §5).
- [X] T050 [P] [US3] Crear `app/Http/Requests/Acceso/CrearNuevaContrasenaRequest.php` (data-model.md: `token`, `email` oculto y `User.password`).
- [X] T051 [US3] Crear la acción `app/Acciones/RestablecerContrasena.php`. Usa `Password::broker()->reset()`; dentro del callback y en una transacción, guarda `User.password`, registra `contrasena.restablecida` y llama a `CerrarOtrasSesiones` sin sesión actual. Devuelve el estado del broker.
- [X] T052 [US3] Crear `app/Http/Controllers/Acceso/NuevaContrasenaController.php`.
  - `mostrar`: descifra `cuenta`; si falla o `tokenExists()` da `false`, muestra la vista `acceso/enlace-no-valido`.
  - `guardar`: llama a `RestablecerContrasena`; con `PASSWORD_RESET` redirige a `login` con un aviso de éxito; con cualquier otro estado, muestra la vista de enlace no válido.
- [X] T053 [US3] En `app/Providers/AppServiceProvider.php`, agregar:
  - `ResetPassword::createUrlUsing()` con la dirección de research §4 (correo cifrado en `cuenta`);
  - `ResetPassword::toMailUsing()` con el asunto "Crea una nueva contraseña" y la vista `resources/views/correos/recuperacion.blade.php` (contracts/correos-y-comando.md, correo 2);
  - el limitador `recuperar-contrasena`, de 6 por hora por IP, con `->response()` que devuelve un aviso de advertencia.
- [X] T054 [US3] Crear las vistas `resources/views/acceso/recuperar-contrasena.blade.php`, `resources/views/acceso/nueva-contrasena.blade.php` y `resources/views/acceso/enlace-no-valido.blade.php`.
  - **Recuperar contraseña** (`02`, `MP02` y `MS02`): con `enlace_enviado`, la caja "Revisa tu correo" y "Enviar de nuevo" (`02b`, `MP02b` y `MS02b`).
  - **Nueva contraseña**: se adapta de `02`, con el correo en un campo oculto, dos contraseñas (`new-password`) y el botón "Guardar contraseña".
  - **Enlace no válido**: "El enlace venció o ya se usó" y "Pedir un enlace nuevo".
- [X] T055 [US3] Registrar `Fortify::requestPasswordResetLinkView()` y las dos respuestas en `app/Providers/FortifyServiceProvider.php`. En `routes/web.php`, agregar al grupo `guest`: `password.request`, `password.email` (con el limitador), `password.reset` y `password.update`.
- [X] T056 [US3] Ejecutar `sail pest tests/Feature/Acceso` y dejar T047 en verde.

**Punto de control**: las historias 1 a 3 funcionan; el acceso está completo para los tres roles.

---

## Fase 6: Historia de usuario 4 - "Mi cuenta" del padre (Prioridad: P2)

**Objetivo**: el padre edita sus datos de contacto, cambia su contraseña y sus avisos; si cambia el correo, debe dar su contraseña y volver a verificar.

**Prueba independiente**: como padre, cambiar cada dato, la contraseña y los avisos; como administradora y staff, recibir 403 (quickstart, historia 4).

**Depende de**: la historia 2 (verificación, correo 1 y la acción `ActualizarDatosDeContacto`).

### Pruebas de la historia 4

- [X] T057 [P] [US4] Crear `tests/Feature/Acceso/MiCuentaTest.php` (escenarios 1 a 8, FR-025 a FR-029):
  - La página muestra los datos, "Correo verificado", el control de avisos y "Privacidad"; el menú tiene "Mi cuenta" solo para padres.
  - Editar nombre, apellidos y teléfono → `cuenta.editada` solo con los nombres de los campos que cambiaron; sin cambios no hay registro.
  - Cambiar el correo sin contraseña o con una incorrecta → error y nada cambia.
  - Con la contraseña correcta → `email_verified_at` nulo, `VerifyEmail` a la nueva dirección, `correo.cambiado` sin correos y redirección a `verification.notice`.
  - Correo de otra cuenta → error.
  - Cambiar la contraseña: actual incorrecta, corta y sin coincidencia → errores. Si es correcta, cambia, la sesión actual sigue y se borran las demás filas de `sessions` de la cuenta; se registra `contrasena.cambiada`.
  - Avisos apagados y encendidos → `recibe_avisos` y `avisos.cambiados`.
  - **403 para administradora y staff** en el GET y en los tres PUT; padre sin verificar → `verification.notice`; sin sesión → `login`.

### Implementación de la historia 4

- [X] T058 [P] [US4] Crear `app/Http/Requests/Familias/ActualizarDatosDeContactoRequest.php`: la normalización de T035 y las reglas de data-model.md, columna "Mi cuenta", para `User.nombre`, `User.apellido_paterno`, `User.apellido_materno`, `User.email` (único sin contar la propia cuenta), `User.telefono` y `contrasena_actual`.
- [X] T059 [P] [US4] Crear `app/Http/Requests/Familias/CambiarContrasenaRequest.php` (`contrasena_actual` con `current_password`, y `User.password` según data-model.md) y `app/Http/Requests/Familias/CambiarAvisosRequest.php` (`User.recibe_avisos`).
- [X] T060 [P] [US4] Crear la acción `app/Acciones/CambiarContrasena.php` (guarda `User.password`, registra `contrasena.cambiada` y llama a `CerrarOtrasSesiones` con la sesión actual) y la acción `app/Acciones/CambiarAvisos.php` (`User.recibe_avisos` y `avisos.cambiados`).
- [X] T061 [US4] Crear `app/Http/Controllers/Familias/MiCuentaController.php` con `mostrar`, `actualizarDatos`, `cambiarContrasena` y `cambiarAvisos`. Son delgados: Form Request, acción y redirección con aviso, según contracts/rutas.md.
- [X] T062 [US4] Crear la vista `resources/views/familias/mi-cuenta.blade.php` con `<x-layouts.app titulo="Mi cuenta">` (`P11` y `MP11`):
  - **Datos de contacto**: nombre(s), apellido paterno, apellido materno, teléfono y correo, más "Contraseña actual" con la ayuda "Solo si cambias tu correo"; etiqueta "Correo verificado" (`<x-etiqueta-estado color="verde">`) y "Guardar cambios".
  - **Avisos de nuevos eventos**: casilla y botón "Guardar".
  - **Cambiar contraseña**.
  - **Privacidad**, con el texto del diseño y la nota de pendiente.
- [X] T063 [US4] En `routes/web.php`, agregar `familias.mi-cuenta` y sus tres PUT con `auth`, `verified`, `->defaults('rol', 'padre')` y `can:acceder-como-rol,rol`. Agregar la opción "Mi cuenta" (`icono` `usuario`, roles `padre`) en `config/menu.php`.
- [X] T064 [US4] Ejecutar `sail pest tests/Feature/Acceso` y dejar T057 en verde.

**Punto de control**: las historias 1 a 4 funcionan.

---

## Fase 7: Historia de usuario 5 - Cuenta de la administradora al instalar (Prioridad: P2)

**Objetivo**: un comando crea la única administradora, sin contraseña, y le envía el correo 2 para que la cree.

**Prueba independiente**: con la base vacía, ejecutar el comando, usar el enlace del correo 2 e iniciar sesión; repetir el comando y ver que se niega (quickstart, historia 5).

**Depende de**: la historia 3 (enlace de recuperación y nueva contraseña).

### Pruebas de la historia 5

- [X] T065 [P] [US5] Crear `tests/Feature/Acceso/CrearAdministradoraTest.php` (escenarios 1 a 4 y FR-030):
  - Con las opciones y `--no-interaction` se crea una administradora con el correo verificado, `password` nula y sin teléfono; se registra `cuenta.creada` con `{"rol": "administradora"}` y sin usuario, y se envía `ResetPassword`; código 0.
  - Con una administradora existente → mensaje y código 1, sin crear nada.
  - Datos no válidos o correo repetido → errores y código 1.
  - Recorrido completo: el enlace de la notificación permite crear la contraseña y después iniciar sesión hasta `administracion.inicio`.
  - Si el envío falla (transporte de correo que lanza un error) → advertencia y código 0.

### Implementación de la historia 5

- [X] T066 [P] [US5] Crear la excepción `app/Excepciones/AdministradoraYaExiste.php`.
- [X] T067 [US5] Crear la acción `app/Acciones/CrearCuentaDeAdministradora.php` (research §11 y contracts/auditoria.md). Se niega con `AdministradoraYaExiste`. En una transacción, crea la cuenta (`User.password` nula y `email_verified_at` con la fecha actual) y registra `cuenta.creada`. Después envía el correo 2 con `Password::broker()->sendResetLink()`.
- [X] T068 [US5] Crear el comando `app/Console/Commands/CrearAdministradora.php` (`administradora:crear`), según contracts/correos-y-comando.md: opciones o preguntas, validación con las reglas de data-model.md, columna "Comando", para `User.nombre`, `User.apellido_paterno`, `User.apellido_materno` y `User.email`, y las salidas y códigos de la tabla. No escribe en el log.
- [X] T069 [US5] Ejecutar `sail pest tests/Feature/Acceso` y dejar T065 en verde.

**Punto de control**: todas las historias funcionan de forma independiente.

---

## Fase 8: Cierre y verificaciones transversales

**Propósito**: demo, documentación, "Piezas ya disponibles" y la validación completa.

- [X] T070 [P] Crear `database/seeders/Demo/DemoAccesoSeeder.php` (un padre con el correo sin verificar) y agregarlo al final de `demo.seeders` en `config/demo.php`. Comprobar `sail artisan demo:preparar --force` y ampliar `tests/Feature/Demo/PrepararDemoTest.php` si cuenta usuarios.
- [X] T071 [P] Actualizar el manual de usuario:
  - `docs/manual-usuario/comunes.md`: iniciar y cerrar sesión, sesión vencida y recuperar la contraseña.
  - `docs/manual-usuario/padres.md`: crear cuenta, verificar el correo y "Mi cuenta", incluido el cambio de correo.
  - `docs/manual-usuario/administradora.md`: primera contraseña con el correo y que, por ahora, la cambia con "¿Olvidaste tu contraseña?".
- [X] T072 [P] Actualizar el manual técnico:
  - `docs/manual-tecnico/instalacion.md`: `administradora:crear` y las variables de sesión.
  - `docs/manual-tecnico/arquitectura.md`: Fortify parcial, rutas, respuestas, cookie `sesion_previa`, limitadores y reemplazo de las piezas provisionales de la 001.
  - `docs/manual-tecnico/auditoria.md`: el catálogo de contracts/auditoria.md, reemplazando la fila `sesion.cerrada` de modo demo.
  - `docs/manual-tecnico/interfaz.md`: `<x-layouts.acceso>`, los cambios de `<x-campo>`, `flecha-izquierda` y el layout de correo.
  - `docs/manual-tecnico/dependencias.md`: `laravel/fortify`.
- [X] T073 [P] Agregar a `docs/permisos.md`, en "Cuentas y acceso", la nota de la aclaración P1: en la 002, la administradora y el staff no tienen pantalla para editar sus datos ni su contraseña (usan "Recuperar contraseña"); falta asignar la funcionalidad que la incluya.
- [X] T074 Actualizar "Piezas ya disponibles" en `CLAUDE.md`:
  - acciones `IniciarSesion`, `CerrarSesion`, `CerrarOtrasSesiones` y las demás de la 002;
  - `<x-layouts.acceso>` y los cambios de `<x-campo>`;
  - layout y botón de correo;
  - respuestas de Fortify;
  - comando `administradora:crear`;
  - la cookie `sesion_previa`;
  - el middleware `verified` para rutas de padres;
  - los limitadores.

  Marcar como reemplazadas las filas de la 001 sobre `CerrarSesionDemo` y las rutas provisionales `entrada` y `cerrar-sesion`.
- [X] T075 Revisar con `grep -rn` que ningún archivo de `app/`, `routes/` ni `resources/views/` usa `Log`, `logger()`, `{!! !!}` con datos de usuario ni pone `email` en una URL. Ejecutar `sail pest`, `sail pint --test` y `sail php vendor/bin/phpstan analyse` completos, sin errores.
- [X] T076 Seguir la verificación a mano de `specs/002-acceso-y-cuentas/quickstart.md` (historias 1 a 5 y la revisión visual y de JavaScript en 360 px y escritorio, Android y iPhone). Anotar el resultado en la descripción del pull request, junto con la lista de piezas de la 001 que cambiaron (T011, T013, T023, T025, T030 y T031). *Resultado (2026-12-17): escritorio e iPhone correctos; Android pendiente (sin equipo disponible).*

---

## Fase 9: Conservar el correo anterior hasta verificar el nuevo (issue #11)

**Prueba independiente**: cambiar el correo en "Mi cuenta", comprobar que se sigue entrando y recuperando la contraseña solo con el anterior, abrir el enlace y comprobar que ya se usa el nuevo.

- [ ] T077 Ampliar `tests/Feature/Acceso/MiCuentaTest.php`, `VerificarCorreoTest.php` y `RecuperarContrasenaTest.php` con los escenarios 3 a 3d de la historia 4 y FR-026a a FR-026d, incluido que la dirección pendiente no recibe el correo 2 ni sirve para entrar, y el rechazo por rol de las dos rutas nuevas. Cambiar solo la prueba que esperaba "Revisa tu correo" al cambiar el correo.
- [ ] T078 Crear la migración de `User.correo_pendiente` y ajustar `app/Models/User.php` y `database/factories/UserFactory.php` (estado `conCorreoPendiente()`), según data-model.md.
- [ ] T079 Cambiar `app/Acciones/ActualizarDatosDeContacto.php` (pendiente desde "Mi cuenta", directo desde "Corregir mi correo") y agregar el envío del correo 1 a la dirección pendiente.
- [ ] T080 Cambiar `app/Acciones/VerificarCorreo.php` y `VerificarCorreoController.php` para confirmar el pendiente; crear `app/Acciones/CancelarCambioDeCorreo.php`; descartar el pendiente en `RestablecerContrasena.php`.
- [ ] T081 Agregar las dos rutas y los métodos de `MiCuentaController`, y mostrar el correo pendiente en `resources/views/familias/mi-cuenta.blade.php`.
- [ ] T082 Actualizar los manuales de usuario y técnico, `docs/modelo-de-datos.md` y "Piezas ya disponibles". Revisar en 360, 1024 px y escritorio; correr la suite completa, Pint y Larastan, y abrir el pull request que cierra el issue #11.

---

## Dependencias y orden de ejecución

### Dependencias entre fases

- **Fase 1 (preparación)**: sin dependencias. T003 bloquea al resto si encuentra diferencias con research.md.
- **Fase 2 (base común)**: depende de la fase 1 y bloquea a todas las historias.
- **US1 (fase 3)**: depende de la fase 2.
- **US2 (fase 4)**: depende de la fase 2. Usa `login` de la US1 en el escenario 10 (verificar sin sesión); conviene hacerla después de la US1.
- **US3 (fase 5)**: depende de la fase 2. Su redirección final a `login` necesita la US1.
- **US4 (fase 6)**: depende de la US2 (verificación y correo 1) y usa `CerrarOtrasSesiones` de la US3 (T048).
- **US5 (fase 7)**: depende de la US3 (correo 2 y nueva contraseña).
- **Fase 8 (cierre)**: depende de todas las historias.

### Dentro de cada historia

- Primero las pruebas, que deben fallar.
- Después Form Requests y acciones ([P] entre sí), luego controladores y respuestas, después vistas y por último rutas.
- Al final, todas las pruebas de la historia en verde.

### Oportunidades de paralelismo

- **Fase 1**: T004 a T008, después de T003.
- **Fase 2**: T011 a T015 y T017, en paralelo con T009 y T010 (T011 y T012 esperan a T009 y T010).
- Pruebas de cada historia: T020 a T022; T033 y T034; T057.
- Acciones y Form Requests de cada historia: T024 a T027; T035 a T038; T048 a T050; T058, T059 y T060.
- Documentación del cierre: T070 a T073.
- Con dos personas: después de la US1, una puede llevar la US2 y la US4, y la otra la US3 y la US5.

---

## Ejemplo de paralelismo: historia 1

```bash
# Pruebas de la US1 en paralelo:
Tarea: "T020 IniciarSesionTest en tests/Feature/Acceso/IniciarSesionTest.php"
Tarea: "T021 CerrarSesionTest en tests/Feature/Acceso/CerrarSesionTest.php"
Tarea: "T022 VencimientoDeSesionTest en tests/Feature/Acceso/VencimientoDeSesionTest.php"

# Piezas independientes de la US1:
Tarea: "T024 Acción IniciarSesion en app/Acciones/IniciarSesion.php"
Tarea: "T025 Acción CerrarSesion en app/Acciones/CerrarSesion.php"
Tarea: "T026 RespuestaInicioDeSesion en app/Http/Respuestas/RespuestaInicioDeSesion.php"
Tarea: "T027 Listener MarcarSesionPrevia en app/Listeners/MarcarSesionPrevia.php"
```

---

## Estrategia de implementación

### Primero el MVP (historia 1)

1. Fases 1 y 2.
2. Fase 3 (US1): con las cuentas que crean la *factory* o el modo demo ya se entra con correo y contraseña.
3. **Detenerse y validar** la historia 1 con quickstart.

### Entrega incremental

1. US1: acceso real.
2. US2: los padres se registran solos.
3. US3: nadie queda fuera por olvidar su contraseña. Con esto termina la parte P1, que corresponde al entregable de la semana 1.
4. US4 ("Mi cuenta") y US5 (administradora al instalar).
5. Cierre: manuales, "Piezas ya disponibles" y pull request.

### Notas

- Commits pequeños con el formato `tipo: descripción en español`, sin coautoría.
- Si una prueba revela un caso que la especificación no cubre, detenerse y actualizar `spec.md` antes de seguir.
- No modificar código de otras funcionalidades fuera de lo que indican T011, T013, T023, T025, T030 y T031.
