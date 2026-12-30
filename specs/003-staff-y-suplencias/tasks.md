---
description: "Lista de tareas de la funcionalidad 003 · Staff y suplencias"
---

# Tareas: Staff y suplencias

**Entrada**: documentos de diseño de `specs/003-staff-y-suplencias/`: [plan.md](plan.md), [spec.md](spec.md), [research.md](research.md), [data-model.md](data-model.md), [contracts/](contracts/) y [quickstart.md](quickstart.md).

**Pruebas**: son obligatorias. La constitución (principio VI) exige al menos una prueba automática por criterio de aceptación y una prueba de acceso denegado por cada permiso "No". Dentro de cada historia, las pruebas se escriben primero y deben fallar antes de implementar. La tabla de quickstart dice qué cubre cada archivo de pruebas, y la tabla final de contracts/rutas.md lista los rechazos obligatorios.

**Organización**: por historia de usuario de la especificación, en orden de prioridad: primero las P1 (US1, US2 y US5) y después las P2 (US3 y US4). Las fases 1 y 2 bloquean a todas las historias.

## Formato: `[ID] [P?] [Historia] Descripción`

- **[P]**: se puede hacer en paralelo (archivos distintos, sin depender de tareas pendientes).
- **[USn]**: historia de usuario a la que pertenece la tarea.
- Todos los comandos se ejecutan con `./vendor/bin/sail` (abreviado `sail`).
- **Piezas de la 001 y la 002**: cuando una tarea cambia una pieza de otra funcionalidad, se anota para avisarlo en el pull request ("Reglas para trabajar en paralelo" de `docs/funcionalidades.md`).
- Al terminar cada tarea: `sail pest` (al menos las pruebas afectadas), `sail pint --dirty --format agent` y `sail php vendor/bin/phpstan analyse`.
- **La página "Staff" es el centro de todas las historias.** La fase 2 crea la página vacía, y cada historia agrega a `resources/views/administracion/staff/index.blade.php` solo los botones de sus propias rutas. Por eso las tareas que tocan esa vista no llevan [P] entre sí.

---

## Fase 1: Preparación (infraestructura compartida)

**Propósito**: confirmar con Boost las firmas del framework, configurar la zona horaria y preparar las traducciones (research §8 y la nota al inicio de research.md).

- [X] T001 Verificar que estás en la rama `003-staff-y-suplencias` con el árbol limpio. Ejecutar `sail up -d` y comprobar que el servidor MCP de Boost responde (`sail artisan boost:mcp`). Ejecutar `sail pest` completo como línea base: todo debe pasar antes de empezar.
- [X] T002 Con `search-docs` de Boost, confirmar las firmas que research.md revisó en `vendor/` sin Boost:
  - la opción `timezone` de la conexión de MySQL (`MySqlConnector`);
  - `PasswordBroker::createToken()` y `sendResetLink()`, y la clave `auth.passwords.users.throttle`;
  - `failed_at` en `DatabaseUuidFailedJobProvider`;
  - `URL::temporarySignedRoute()`.

  Confirmar también las que usan las tareas siguientes: `Request::hasValidSignature()`, `Gate::policy()`, `Response::denyAsNotFound()`, `HasOne::latestOfMany()`, `lockForUpdate()`, `Carbon::translatedFormat()`, `$exceptions->render()` con `TransportExceptionInterface`, `envelope()` y `content()` de un *Mailable*, las comprobaciones de `Mail::fake()` y `travelTo()`. Si algo no coincide, detenerse y corregir `specs/003-staff-y-suplencias/research.md` y los contratos antes de seguir (constitución, principio III). Al terminar, cambiar la nota del inicio de research.md para decir que las firmas ya se confirmaron con Boost.
- [X] T003 [P] Configurar la zona horaria (research §8). En `config/app.php`: `'timezone' => env('APP_TIMEZONE', 'America/Tijuana')`. En `.env.example`: `APP_TIMEZONE=America/Tijuana`, con un comentario que remita a la convención de `docs/modelo-de-datos.md`. Actualizar el `.env` local y regenerar la base local con `sail artisan migrate:fresh`. No configurar la zona en la conexión de MySQL.
- [X] T004 [P] Crear `tests/Feature/Entorno/ZonaHorariaTest.php` con las tres comprobaciones de research §8:
  - `config('app.timezone')` y `date_default_timezone_get()` valen `America/Tijuana`;
  - con `travelTo()` en una hora local conocida, un registro hecho con `RegistrarEnAuditoria` guarda ese mismo texto de hora en `registros_auditoria.created_at` (consulta cruda con `DB::selectOne`);
  - solo las dos migraciones que ya existen contienen `useCurrent()`.
- [X] T005 [P] Ampliar `lang/es/auth.php` con `desactivada` ("Tu cuenta está desactivada. Comunícate con la administradora del programa."). Ampliar `lang/es/validation.php` solo con lo que usa la 003 y todavía no está: las reglas `date`, `after` y `after_or_equal` (la usa `inicio` en T036), los atributos `inicio` ("inicio") y `fin` ("fin"), y el mensaje propio `custom.inicio.cruce` ("Esta persona ya tiene permisos de administradora en parte de ese periodo.").

**Punto de control**: firmas confirmadas, zona horaria activa y su prueba en verde.

---

## Fase 2: Base común (prerrequisitos que bloquean)

**Propósito**: las tablas, los enums, los modelos, las *factories*, el cambio al rol efectivo y la página "Staff" vacía, que usan todas las historias.

**⚠️ Ninguna historia empieza antes de terminar esta fase.**

- [X] T006 Crear la migración `database/migrations/2026_12_18_000000_agregar_cuenta_de_staff_a_users_table.php` con las columnas de data-model.md `User.estado_staff`, `User.activada_en`, `User.metodo_activacion` y `User.desactivada_en`. Su `up()` deja en `activa` las filas que ya existan con `rol = staff`, y su `down()` borra las cuatro columnas. No tocar las migraciones de la 001 ni de la 002.
- [X] T007 [P] Crear la migración `database/migrations/2026_12_18_000001_crear_invitaciones_staff_table.php` con las columnas de data-model.md `InvitacionStaff.user_id`, `InvitacionStaff.token_hash`, `InvitacionStaff.expira_en`, `InvitacionStaff.usada_en` e `InvitacionStaff.enviada_por`, más las marcas de tiempo. Sin `useCurrent()`.
- [X] T008 [P] Crear la migración `database/migrations/2026_12_18_000002_crear_suplencias_table.php` con las columnas de data-model.md `Suplencia.user_id`, `Suplencia.inicio`, `Suplencia.fin`, `Suplencia.otorgada_por`, `Suplencia.revocada_en` y `Suplencia.revocada_por`, las marcas de tiempo y el índice `(user_id, fin)`. Sin `useCurrent()`. Después de T006 a T008, ejecutar `sail artisan migrate`.
- [X] T009 [P] Crear los enums `app/Enums/EstadoCuentaStaff.php`, `app/Enums/MetodoActivacion.php` y `app/Enums/EstadoSuplencia.php`, con los casos y métodos de data-model.md ("Enums nuevos").
- [X] T010 [P] Crear el enum `app/Enums/RolEfectivo.php` (data-model.md, "Enums nuevos"; research §1): `desde(Rol)`, `subtituloMenu()`, `descripcion()` y `rutaInicio()`. Para la administradora, el staff y los padres, reutiliza los métodos equivalentes de `App\Enums\Rol`. Para la suplente: el subtítulo de la administradora, la descripción "Suplente" y la ruta `administracion.inicio`.
- [X] T011 [P] Crear las pruebas unitarias `tests/Unit/RolEfectivoTest.php` (`desde()` para cada `Rol` y los tres métodos para los cuatro casos) y `tests/Unit/EstadoCuentaStaffTest.php` (etiquetas, colores y `orden()`).
- [X] T012 Crear los modelos `app/Models/InvitacionStaff.php` y `app/Models/Suplencia.php`, con `$table`, `$fillable`, `casts()`, relaciones (`user`, `enviadaPor`, `otorgadaPor` y `revocadaPor`) y PHPDoc, según data-model.md, columnas de `InvitacionStaff.*` y `Suplencia.*`. Métodos: `InvitacionStaff::estaVencida()`, y en `Suplencia`, `estado(): EstadoSuplencia` (en el orden de la tabla "Estado calculado"), los *scopes* `vigentes()` y `programadasOVigentes()`, y `periodoParaMostrar()` (fechas con `translatedFormat`, research §10).
- [X] T013 Actualizar `app/Models/User.php` (data-model.md, "`users` (columnas nuevas)"). Agregar `User.estado_staff`, `User.activada_en`, `User.metodo_activacion` y `User.desactivada_en` a `$fillable` y `casts()`, completar el PHPDoc y agregar `suplencias()`, `invitacionVigente()` (`latestOfMany` sobre las invitaciones sin usar), `esStaffActiva()` y `fechaDeEstadoParaMostrar()` con los tres textos de data-model.md, incluido "· venció". `rolEfectivo()` y `rutaInicio()` se cambian en T017. Es una pieza de la 001 y la 002: avisar en el pull request.
- [X] T014 [P] Actualizar `database/factories/UserFactory.php` (data-model.md, "*Factory*"): `staff()` deja la cuenta `activa`, con `activada_en` y `metodo_activacion`. Agregar los estados `invitado()` y `desactivado()`. Crear `database/factories/InvitacionStaffFactory.php` (estados `vencida()` y `usada()`, y una constante pública con el token conocido cuya huella guarda `definition()`) y `database/factories/SuplenciaFactory.php` (estados `programada()`, `vigente()`, `vencida()` y `revocada()`). Agregar `HasFactory` a los dos modelos nuevos. `UserFactory` es una pieza de la 001 y la 002: avisar en el pull request.
- [X] T015 [P] Crear `tests/Unit/EstadoSuplenciaTest.php`: `Suplencia::estado()` con `travelTo()` en los límites exactos (un segundo antes del inicio, en el inicio, un segundo antes del fin y en el fin), una revocada que sigue en su periodo, y etiquetas y colores del enum. Ampliar `tests/Unit/UserTest.php` con `esStaffActiva()` y `fechaDeEstadoParaMostrar()` en los tres estados y con la invitación vencida.
- [X] T016 Crear `tests/Feature/Staff/RolEfectivoTest.php` con los casos de contracts/rol-efectivo.md ("Pruebas nuevas"), para suplencias programadas, vigentes, vencidas y revocadas: páginas por rol efectivo, inicio de sesión con la página intentada, pie del menú "Suplente", vencimiento con `travel()` en la misma sesión, `rol_efectivo` en la auditoría y una cuenta desactivada con una suplencia vigente que no es suplente. Que la opción "Staff" aparezca en el menú se comprueba en la US2 (T034). Las pruebas deben fallar.
- [X] T017 Pasar todo el sistema al rol efectivo, **en una sola tarea** (plan, punto de atención 3; research §1 y §2; contracts/rol-efectivo.md):
  - `User::rolEfectivo(): RolEfectivo` (sin memorizar el resultado) y `User::rutaInicio()`, en `app/Models/User.php`.
  - El Gate `acceder-como-rol` en `app/Providers/AppServiceProvider.php`, con la tabla de research §2.
  - `app/Acciones/RegistrarEnAuditoria.php`: guardar `rolEfectivo()->value`.
  - Usar `rutaInicio()` en `app/Http/Respuestas/RespuestaInicioDeSesion.php`, `redirectUsersTo` de `bootstrap/app.php`, `app/Http/Controllers/InicioController.php`, `app/Http/Controllers/Acceso/VerificarCorreoController.php`, `app/Http/Controllers/Acceso/ComprobarVerificacionController.php`, `app/View/Components/PaginaError.php` y `app/Http/Controllers/Demo/EntrarComoController.php`.
  - En `app/View/Components/MenuLateral.php`, filtrar por `rolEfectivo()->value`. En `resources/views/components/menu-lateral.blade.php`, usar `rolEfectivo()->subtituloMenu()` y `descripcion()`. Revisar que los `roles` de `config/menu.php` coincidan con los valores de `RolEfectivo`.
  - En `tests/Unit/UserTest.php`, cambiar la expectativa de `rolEfectivo()` de texto a enum.

  Ejecutar `sail pest` completo: las pruebas de no regresión de contracts/rol-efectivo.md deben pasar sin cambios, y T016 también. Son piezas de la 001 y la 002: avisar en el pull request.
- [X] T018 Crear la página "Staff" vacía:
  - `app/Policies/StaffPolicy.php`, con un método privado que pregunta si `rolEfectivo()` es `RolEfectivo::Administradora`, otro que responde `Response::denyAsNotFound()` si `{cuenta}` no es staff (research §9) y `verLista` (administradora o suplente).
  - En `AppServiceProvider`, registrar `Gate::policy(User::class, StaffPolicy::class)`.
  - `app/Http/Controllers/Administracion/StaffController.php`, con `index`.
  - La ruta `administracion.staff` en `routes/web.php`, dentro del grupo con sesión, con `->defaults('rol', 'administradora')`, `can:acceder-como-rol,rol` y `can:verLista,App\Models\User` (contracts/rutas.md).
  - `resources/views/administracion/staff/index.blade.php`, con `<x-layouts.app titulo="Staff">`, el encabezado y los lugares para el apartado de suplencias y la lista.
- [X] T019 En `bootstrap/app.php`, agregar el `render` de `TransportExceptionInterface` para las rutas `administracion.staff.*` y `administracion.suplencias.*`: `back()->withInput()` con el aviso de error "No pudimos enviar el correo. No se guardó ningún cambio; inténtalo de nuevo." En `administracion.staff.invitar` agrega además el valor *flash* `abrir_invitar`, para que la ventana se vuelva a abrir con lo escrito (research §6; contracts/rutas.md, "Falla de un correo"). El registro con texto fijo de la 002 no cambia. Es una pieza de la 002: avisar en el pull request.

**Punto de control**: tablas, modelos y rol efectivo listos. Toda la suite de la 001 y la 002 en verde, y la página "Staff" responde a la administradora y a la suplente.

---

## Fase 3: Historia de usuario 1 - Invitar a una persona de staff y que active su cuenta (Prioridad: P1) 🎯 MVP

**Objetivo**: la administradora invita por correo, y la persona activa su cuenta con una contraseña y entra como staff.

**Prueba independiente**: invitar a un correo nuevo, abrir el correo 3 en Mailpit, activar la cuenta con una contraseña y llegar a la página inicial del staff.

### Pruebas de la historia 1

- [X] T020 [P] [US1] Crear `tests/Feature/Staff/InvitarStaffTest.php` con lo que lista quickstart (historia 1):
  - validaciones en la bolsa `invitar`;
  - correo repetido de cualquier rol, y correo normalizado a minúsculas;
  - cuenta staff en `invitacion_enviada`, sin contraseña;
  - correo 3 con un enlace firmado que vence en 7 días, y **sin** `VerifyEmail` (`Notification::fake()`);
  - auditoría `cuenta.creada` e `invitacion.enviada` (contracts/auditoria.md);
  - una falla de transporte simulada no deja filas, muestra el aviso de error y vuelve a abrir la ventana con lo escrito (valor *flash* `abrir_invitar` y `old()`);
  - 403 para suplente, staff y padre, y `login` sin sesión.
- [X] T021 [P] [US1] Crear `tests/Feature/Staff/ActivarCuentaTest.php` con lo que lista quickstart (historia 1):
  - la pantalla con el correo fijo;
  - contraseña corta o que no coincide;
  - la activación: estado, `activada_en`, método, correo verificado, `usada_en` y sesión regenerada; después "Tu cuenta está lista" y `staff.inicio`;
  - "Tu cuenta está lista" sin el valor *flash* redirige a `rutaInicio()`; da 403 a un padre, lleva a `login` sin sesión y la suplente vigente sí entra (contracts/rutas.md, tabla de rechazos);
  - enlace vencido (7 días y 1 minuto), usado, reemplazado, con la firma alterada o con el token alterado → "Este enlace ya no es válido" con código 200, tanto en GET como en POST;
  - con una sesión iniciada → inicio con el aviso informativo, sin consumir el enlace;
  - auditoría `cuenta.activada` y `sesion.iniciada` con `origen: activacion`;
  - el inicio de sesión de una invitación sin aceptar da el mensaje genérico y registra `sesion.fallida` (FR-034), y "¿Olvidaste tu contraseña?" no le envía el correo 2;
  - el límite `throttle:10,1`.

### Implementación de la historia 1

- [X] T022 [P] [US1] Crear `app/Http/Requests/Administracion/InvitarStaffRequest.php`, con el *trait* `NormalizaContacto`, la bolsa de errores `invitar` (`$errorBag`) y las reglas de nombre(s), apellido paterno, apellido materno opcional y correo único en `users` (FR-001 y FR-002; mismas longitudes que `CrearCuentaRequest` de la 002). Sin teléfono.
- [X] T023 [P] [US1] Crear el *Mailable* `app/Mail/InvitacionDeStaff.php` y su vista `resources/views/correos/invitacion-staff.blade.php` según contracts/correos.md ("Correo 3"), con `correos.layout` y `correos.boton` de la 002.
- [X] T024 [US1] Agregar `StaffPolicy::invitar` (solo la administradora) en `app/Policies/StaffPolicy.php`.
- [X] T025 [US1] Crear la acción `app/Acciones/InvitarStaff.php`. Dentro de una `DB::transaction`:
  - crear la cuenta con `User::create()` (rol staff y data-model.md `User.estado_staff` en `invitacion_enviada`), **sin** disparar `Registered`;
  - generar el token y crear la invitación (data-model.md: `InvitacionStaff.token_hash` con la huella y `InvitacionStaff.expira_en` a 7 días);
  - registrar `cuenta.creada` e `invitacion.enviada`;
  - al final, enviar `InvitacionDeStaff` con el enlace de `URL::temporarySignedRoute('staff.activar', …)` (research §5 y §6).

  La acción genera el token y guarda la invitación, porque guardar es una regla de negocio (constitución, "Estructura"). Como `ReenviarInvitacion` (T045) hace lo mismo, el modelo ofrece como mucho un método estático puro, `InvitacionStaff::huella(string $token): string`, que calcula la huella sin guardar nada.
- [X] T026 [US1] Agregar `StaffController@invitar` y la ruta `administracion.staff.invitar` en `routes/web.php` (contracts/rutas.md). En `resources/views/administracion/staff/index.blade.php`, agregar el botón "Invitar staff" y la ventana de los diseños `12` y `M12` (hoja inferior en el celular): `<x-campo>` con `bolsa="invitar"`, el texto informativo del escenario 1.1 y sin "Asignar a eventos" (FR-037). Los dos solo se muestran con `@can('invitar', App\Models\User::class)`. La ventana se vuelve a abrir sola, con lo escrito, si la bolsa `invitar` tiene errores o si llega el valor *flash* `abrir_invitar` (falla del correo, T019); con errores, el foco va al primer campo con error.
- [X] T027 [P] [US1] Crear `app/Http/Requests/Staff/ActivarCuentaRequest.php`: contraseña obligatoria, de al menos 8 caracteres y confirmada (FR-006).
- [X] T028 [US1] Crear la acción `app/Acciones/ActivarCuentaDeStaff.php`. Dentro de una `DB::transaction`, bloquear las filas en el orden común de research §5 ("Concurrencia"): primero la cuenta y después la invitación, las dos con `lockForUpdate`, para no chocar con `CancelarInvitacion`, `ReenviarInvitacion` y `EditarCuentaDeStaff`, que bloquean la cuenta primero. Volver a revisar que la invitación siga existiendo, sin usar y sin vencer, y la cuenta en `invitacion_enviada`; si algo falla, lanzar una excepción que el controlador convierta en la vista "Este enlace ya no es válido". Después:
  - guardar la contraseña y data-model.md `User.estado_staff` (`activa`), `User.activada_en`, `User.metodo_activacion` (`contrasena`) y `email_verified_at`;
  - guardar `InvitacionStaff.usada_en`;
  - registrar `cuenta.activada` y `sesion.iniciada` (`origen: activacion`).
- [X] T029 [US1] Crear `app/Http/Controllers/Staff/ActivarCuentaController.php` (`mostrar` y `guardar`) y `app/Http/Controllers/Staff/CuentaActivadaController.php`, según contracts/rutas.md y research §5:
  - **Orden de revisión**: firma (`hasValidSignature()`, sin el middleware `signed`), invitación por su huella, `usada_en`, `expira_en` y estado de la cuenta.
  - **Con sesión iniciada**: redirige a `rutaInicio()` con el aviso informativo "Cierra sesión para activar otra cuenta", sin tocar la invitación.
  - **Al activar**: `Auth::login()`, regenerar la sesión y redirigir a `staff.cuenta-activada` con el valor *flash* `cuenta_activada`.

  Agregar a `routes/web.php` `staff.activar` y `staff.activar.guardar` (fuera del grupo con sesión, sin `guest` y con `throttle:10,1`, con el aviso de advertencia de la 002), y `staff.cuenta-activada` dentro del grupo con sesión (`rol = staff`).
- [X] T030 [P] [US1] Crear las vistas `resources/views/staff/activar-cuenta.blade.php` (`S07`/`MS07`), `resources/views/staff/cuenta-activada.blade.php` (`S08`/`MS08`, con el botón "Ir a mis eventos") y `resources/views/staff/enlace-no-valido.blade.php` (`S09`/`MS09`, con "Ir a iniciar sesión"), con `<x-layouts.acceso>` y sin Google ni "Te asignaron a" (FR-037).
- [X] T031 [US1] En `app/Models/User.php`, sobrescribir `sendPasswordResetNotification()` para que no envíe nada a una cuenta staff cuyo estado no sea `activa` (research §4; FR-009). Comprobar que la respuesta de "¿Olvidaste tu contraseña?" no cambia (`RespuestaEnlaceDeRecuperacion`).

**Punto de control**: T020 y T021 en verde. Una persona invitada activa su cuenta de principio a fin.

---

## Fase 4: Historia de usuario 2 - Ver la lista de staff (Prioridad: P1)

**Objetivo**: la administradora y la suplente ven todas las cuentas de staff con su estado, su fecha y su método, en celular y escritorio.

**Prueba independiente**: con cuentas en los tres estados (*factories* o demo), abrir "Staff" en 360 px y en escritorio y comprobar la etiqueta, la fecha y el método de cada fila.

### Pruebas de la historia 2

- [X] T032 [P] [US2] Crear `tests/Feature/Staff/ListaDeStaffTest.php` con lo que lista quickstart (historia 2):
  - filas por estado con su etiqueta, su fecha y su método, y la invitación vencida indicada;
  - orden por estado y por apellido paterno;
  - estado vacío con "Invitar staff";
  - la suplente vigente ve la lista sin "Invitar staff" ni formularios de acción;
  - 403 para staff y padre, y `login` sin sesión;
  - la opción "Staff" del menú, solo para la administradora y la suplente vigente.

  Los botones de cada estado los comprueban las pruebas de la US3, la US4 y la US5.

### Implementación de la historia 2

- [X] T033 [US2] Completar `StaffController@index`: todas las cuentas con `rol = staff`, con `invitacionVigente` cargada, ordenadas con `EstadoCuentaStaff::orden()` y luego por `apellido_paterno` (FR-011).
- [X] T034 [US2] En `resources/views/administracion/staff/index.blade.php`, pintar la lista de los diseños `11` (tabla en escritorio) y `M11` (tarjetas en el celular), sin la columna "Eventos asignados" (FR-037):
  - cada fila con `<x-avatar>`, nombre completo, correo, `<x-etiqueta-estado>` con `etiqueta()` y `color()`, y `fechaDeEstadoParaMostrar()`;
  - un lugar para las acciones de la fila, que llenan la US3, la US4 y la US5;
  - `<x-estado-vacio>` con la acción "Invitar staff" (solo con `@can('invitar', …)`).

  Agregar a `config/menu.php` la opción "Staff" de contracts/rutas.md ("Menú").

**Punto de control**: T032 en verde. La lista se ve bien en 360 px y en escritorio.

---

## Fase 5: Historia de usuario 5 - Nombrar y quitar suplentes (Prioridad: P1)

**Objetivo**: la administradora nombra suplentes con un periodo y las quita; el rol efectivo (fase 2) les da y les quita los permisos solos.

**Prueba independiente**: nombrar una suplencia que empieza en el futuro, comprobar con `travel()` que antes del inicio es staff, durante el periodo es suplente y al vencer vuelve a staff; quitar otra suplencia vigente y comprobar que pierde los permisos en la petición siguiente.

### Pruebas de la historia 5

- [X] T035 [P] [US5] Crear `tests/Feature/Staff/SuplenciasTest.php` con lo que lista quickstart (historia 5):
  - el apartado muestra programadas y vigentes, sin vencidas ni revocadas, e indica cuando no hay ninguna;
  - "Dar permisos de administradora" solo en las filas activas;
  - nombrar: correo 10 y `suplencia.otorgada` con inicio y fin;
  - validaciones: fin no posterior al inicio, inicio pasado, inicio en el minuto actual aceptado, cuenta no activa y cruce con otra suplencia de la misma persona (error en `inicio`);
  - varias suplentes a la vez;
  - quitar: `revocada_en`, `revocada_por`, `suplencia.revocada` con motivo `quitada` y sin correo;
  - 403 al quitar una vencida o una revocada;
  - la suplente no ve "Quitar";
  - 403 para suplente, staff y padre en las tres rutas, `login` sin sesión y 404 con `{cuenta}` de una administradora o un padre;
  - una falla de transporte no guarda la suplencia;
  - los mensajes de error salen en español, sin claves `validation.*` (por ejemplo, `after_or_equal` en `inicio`).

### Implementación de la historia 5

- [X] T036 [P] [US5] Crear `app/Http/Requests/Administracion/DarPermisosDeAdministradoraRequest.php` (research §7), para data-model.md `Suplencia.inicio` (obligatorio, fecha, mayor o igual que `now()->startOfMinute()`) y `Suplencia.fin` (obligatorio, fecha, posterior a `inicio`). La fecha escrita en `datetime-local` se interpreta en la zona de la aplicación.
- [X] T037 [P] [US5] Crear el *Mailable* `app/Mail/NombramientoDeSuplente.php` y su vista `resources/views/correos/nombramiento-suplente.blade.php` según contracts/correos.md ("Correo 10").
- [X] T038 [US5] Agregar `StaffPolicy::darPermisosDeAdministradora` (solo la administradora, con la cuenta activa) y crear `app/Policies/SuplenciaPolicy.php` con `quitar` (solo la administradora, con la suplencia programada o vigente), según research §9.
- [X] T039 [US5] Crear la acción `app/Acciones/DarPermisosDeAdministradora.php`. Dentro de una `DB::transaction`:
  - bloquear la fila de la cuenta;
  - revisar que siga como staff activa y que no haya otra suplencia de la persona que se cruce (data-model.md, reglas de `suplencias`); si se cruza, `ValidationException` sobre `inicio` con `custom.inicio.cruce`;
  - crear la suplencia (data-model.md `Suplencia.inicio`, `Suplencia.fin` y `Suplencia.otorgada_por`);
  - registrar `suplencia.otorgada` (fechas en `Y-m-d H:i:s`);
  - al final, enviar `NombramientoDeSuplente`.
- [X] T040 [P] [US5] Crear la acción `app/Acciones/QuitarSuplencia.php`: en una `DB::transaction`, guardar data-model.md `Suplencia.revocada_en` y `Suplencia.revocada_por` y registrar `suplencia.revocada` con `{"motivo": "quitada"}`. No envía correo.
- [X] T041 [US5] Crear `app/Http/Controllers/Administracion/SuplenciaController.php` (`crear`, `guardar` y `quitar`) y las rutas `administracion.staff.suplencias.crear`, `administracion.staff.suplencias.guardar` y `administracion.suplencias.quitar` en `routes/web.php`, con la autorización de contracts/rutas.md.
- [X] T042 [US5] Crear `resources/views/administracion/staff/dar-permisos.blade.php` con `<x-layouts.app>`: el nombre de la persona y los campos `datetime-local` de inicio y fin con `<x-campo>`. En `StaffController@index`, cargar `Suplencia::programadasOVigentes()` con la persona. En `resources/views/administracion/staff/index.blade.php`:
  - arriba de la lista, el apartado de suplencias con tarjetas (persona, `periodoParaMostrar()`, `<x-etiqueta-estado>` y "Quitar" con `<x-confirmacion>`, solo con `@can('quitar', $suplencia)`) y un texto cuando no hay ninguna;
  - el botón "Dar permisos de administradora" en las filas, con `@can('darPermisosDeAdministradora', $cuenta)`.

**Punto de control**: T035 y T016 en verde. Una suplencia da y quita los permisos sola.

---

## Fase 6: Historia de usuario 3 - Reenviar o cancelar la invitación (Prioridad: P2)

**Objetivo**: la administradora reenvía una invitación (vigente o vencida) o la cancela.

**Prueba independiente**: invitar, reenviar y comprobar que el primer enlace ya no sirve y el segundo sí; invitar a otra persona, cancelar y volver a invitar al mismo correo.

### Pruebas de la historia 3

- [X] T043 [P] [US3] Crear `tests/Feature/Staff/ReenviarYCancelarInvitacionTest.php` con lo que lista quickstart (historia 3):
  - los botones "Reenviar invitación" y "Cancelar invitación" solo en las filas con la invitación sin aceptar;
  - reenviar: correo 3 nuevo, el enlace anterior deja de servir, la fecha cambia, `invitacion.reenviada` y también con la invitación vencida;
  - cancelar: cuenta e invitaciones borradas, el enlace lleva a "no válido", el correo se puede invitar de nuevo e `invitacion.cancelada` sin nombre ni correo;
  - 403 por estado (cuentas activas o desactivadas) y por rol (suplente, staff y padre), y `login` sin sesión;
  - una falla de transporte al reenviar no borra la invitación anterior;
  - el límite `envios-de-la-administradora`: con 30 envíos en la última hora (reenvíos y correos de restablecer, contados juntos), el siguiente reenvío no envía nada, no cambia la invitación y regresa con el aviso de advertencia; con `travel()` de una hora vuelve a funcionar; el contador es de cada administradora; un reenvío cuyo correo falla no cuenta;
  - cancelar borra las filas de `password_reset_tokens` de su correo.

### Implementación de la historia 3

- [X] T044 [US3] Agregar `StaffPolicy::reenviarInvitacion` y `StaffPolicy::cancelarInvitacion` (solo la administradora, con la cuenta en `invitacion_enviada`; research §9).
- [X] T045 [P] [US3] Crear la acción `app/Acciones/ReenviarInvitacion.php`. Dentro de una `DB::transaction`, bloquear la cuenta (research §5, "Concurrencia"), volver a revisar que siga en `invitacion_enviada`, borrar sus invitaciones sin usar, generar el token y guardar la nueva invitación con `InvitacionStaff::huella()` (T025), registrar `invitacion.reenviada` y, al final, enviar `InvitacionDeStaff`. Hacerla reutilizable desde `EditarCuentaDeStaff` (T053). El envío va dentro de `LimitarEnviosDeLaAdministradora` (research §4). Crear en esta tarea esa acción, `app/Acciones/LimitarEnviosDeLaAdministradora.php` (`RateLimiter::attempt()` con la clave `envios-de-la-administradora|<id>`, 30 intentos y 3600 s), y la excepción `app/Excepciones/LimiteDeEnviosAlcanzado.php`, con `render()` que responde `back()->withInput()` con el aviso de advertencia de la 002. Las usan T053 (a través de esta acción) y T054.
- [X] T046 [P] [US3] Crear la acción `app/Acciones/CancelarInvitacion.php`. En una `DB::transaction`:
  - bloquear la cuenta (research §5, "Concurrencia") y comprobar que sigue en `invitacion_enviada`; si una activación ganó, lanzar `AuthorizationException` (403);
  - registrar `invitacion.cancelada` **antes** de borrar (con el id de la cuenta y `campos` nulo);
  - borrar las filas de `password_reset_tokens` de su correo (research §5);
  - borrar la cuenta, que borra sus invitaciones en cascada (data-model.md `InvitacionStaff.user_id`).

  No envía correo.
- [X] T047 [US3] Agregar `StaffController@reenviarInvitacion` y `StaffController@cancelarInvitacion`, y las rutas `administracion.staff.reenviar-invitacion` y `administracion.staff.cancelar-invitacion` en `routes/web.php` (contracts/rutas.md). En las filas de `resources/views/administracion/staff/index.blade.php`, agregar "Reenviar invitación" (formulario POST) y "Cancelar invitación" (`<x-confirmacion destructiva>`), cada uno con su `@can`.

**Punto de control**: T043 en verde.

---

## Fase 7: Historia de usuario 4 - Editar, desactivar y reactivar una cuenta de staff (Prioridad: P2)

**Objetivo**: la administradora edita los datos, envía el correo para restablecer la contraseña, desactiva y reactiva cuentas.

**Prueba independiente**: editar el nombre de una cuenta activa, enviarle el correo 2, desactivarla (la sesión abierta se cierra y no puede entrar) y reactivarla (vuelve a entrar con su contraseña).

### Pruebas de la historia 4

- [X] T048 [P] [US4] Crear `tests/Feature/Staff/EditarCuentaDeStaffTest.php` con lo que lista quickstart (historia 4):
  - "Editar" en las tres clases de fila;
  - nombre y apellidos, con `cuenta.editada` solo con los nombres de los campos, y nada en la auditoría si no hubo cambios;
  - el correo de una invitación: correo 3 al correo nuevo, enlace anterior anulado, `correo.cambiado` e `invitacion.reenviada` sin correos, y el correo repetido se rechaza;
  - el correo de una cuenta activa o desactivada no cambia aunque se envíe;
  - enviar el correo 2 dos veces seguidas (sin el límite de 60 s), `contrasena.restablecimiento_enviado` y 403 si la cuenta no está activa;
  - el límite `envios-de-la-administradora`: el envío 31 de la hora, contando también los reenvíos de invitación, no envía nada y regresa con el aviso de advertencia; cambiar el correo de una invitación cuenta dentro del límite (con el límite alcanzado no se guarda nada, tampoco el nombre, y sale el aviso de advertencia), y un cambio solo de nombre no cuenta;
  - 403 para suplente, staff y padre, `login` sin sesión y 404 con `{cuenta}` de una administradora o un padre;
  - una falla de transporte al cambiar el correo no guarda nada.
- [X] T049 [P] [US4] Crear `tests/Feature/Staff/DesactivarYReactivarTest.php` con lo que lista quickstart (historia 4):
  - "Desactivar" solo en las filas activas y "Reactivar" solo en las desactivadas, y la confirmación avisa de la suplencia cuando hay una;
  - desactivar: estado, `desactivada_en`, sesiones cerradas (filas de `sessions`), tokens de recuperación borrados, suplencias programadas y vigentes revocadas con `suplencia.revocada` (motivo `cuenta_desactivada`) y `cuenta.desactivada` con `sesiones_cerradas`;
  - una sesión abierta de la cuenta desactivada pide iniciar sesión en la petición siguiente;
  - iniciar sesión desactivada con la contraseña correcta → mensaje `auth.desactivada` y `sesion.fallida` con motivo; con una contraseña incorrecta → mensaje genérico;
  - "¿Olvidaste tu contraseña?" no envía el correo 2 a una cuenta desactivada;
  - reactivar: vuelve a entrar con su contraseña, conserva `activada_en` y el método, `desactivada_en` queda nulo, las suplencias no vuelven y se registra `cuenta.reactivada`;
  - ninguna de las dos envía correo;
  - 403 por estado y por rol, y `login` sin sesión.

### Implementación de la historia 4

- [X] T050 [P] [US4] Crear `app/Http/Requests/Administracion/EditarCuentaDeStaffRequest.php` con `NormalizaContacto`: nombre(s), apellido paterno y apellido materno opcional. El correo se valida (formato y único en `users`, sin contar la propia cuenta) solo si la cuenta está en `invitacion_enviada`; en otro caso se ignora (FR-014a).
- [X] T051 [P] [US4] Crear la excepción `app/Excepciones/CuentaDesactivada.php` (research §3):
  - En `app/Acciones/IniciarSesion.php`: si la contraseña es correcta y la cuenta es staff desactivada, registrar `sesion.fallida` con `{"motivo": "cuenta_desactivada"}` y lanzar `CuentaDesactivada`.
  - En `app/Providers/FortifyServiceProvider.php`: el *closure* de `authenticateUsing` la convierte en `ValidationException` sobre `email` con `auth.desactivada`.

  Son piezas de la 002: avisar en el pull request.
- [X] T052 [US4] Agregar a `app/Policies/StaffPolicy.php` `editar` (solo la administradora, cualquier estado), `enviarRestablecimiento` y `desactivar` (con la cuenta activa) y `reactivar` (con la cuenta desactivada), según research §9.
- [X] T053 [US4] Crear la acción `app/Acciones/EditarCuentaDeStaff.php`. Dentro de una `DB::transaction` con la cuenta bloqueada:
  - guardar nombre y apellidos y registrar `cuenta.editada` con los nombres de los campos que cambiaron (sin cambios no se registra);
  - si la cuenta está en `invitacion_enviada` y el correo cambió: guardarlo, registrar `correo.cambiado` y llamar a `ReenviarInvitacion` (T045), que aplica el límite de envíos (research §4). Si se superó, la excepción revierte también el cambio de nombre.

  Devuelve si cambió el correo, para elegir el aviso.
- [X] T054 [P] [US4] Crear la acción `app/Acciones/EnviarRestablecimientoDeContrasena.php`: en una `DB::transaction`, `Password::broker()->createToken($cuenta)`, registrar `contrasena.restablecimiento_enviado` y `$cuenta->sendPasswordResetNotification($token)` (research §4). El envío va dentro de `LimitarEnviosDeLaAdministradora` (T045), que comparte el contador con los reenvíos.
- [X] T055 [P] [US4] Crear la acción `app/Acciones/DesactivarCuentaDeStaff.php`. Dentro de una `DB::transaction` con la cuenta bloqueada:
  - guardar data-model.md `User.estado_staff` (`desactivada`) y `User.desactivada_en`;
  - revocar cada suplencia programada o vigente (data-model.md `Suplencia.revocada_en` y `Suplencia.revocada_por`) y registrar un `suplencia.revocada` por cada una, con motivo `cuenta_desactivada`;
  - borrar sus filas de `password_reset_tokens`;
  - llamar a `CerrarOtrasSesiones($cuenta, null)` y registrar `cuenta.desactivada` con `sesiones_cerradas`.
- [X] T056 [P] [US4] Crear la acción `app/Acciones/ReactivarCuentaDeStaff.php`: en una `DB::transaction`, devolver data-model.md `User.estado_staff` a `activa`, dejar nulo `User.desactivada_en` (conserva `User.activada_en` y `User.metodo_activacion`) y registrar `cuenta.reactivada`.
- [X] T057 [US4] Agregar a `StaffController` `editar`, `actualizar`, `desactivar`, `reactivar` y `enviarRestablecimiento`, con sus rutas en `routes/web.php` (contracts/rutas.md). Al actualizar, el aviso es "Enviamos la invitación al correo nuevo" si cambió el correo.
- [X] T058 [US4] Crear `resources/views/administracion/staff/editar.blade.php` con `<x-layouts.app>`:
  - los campos de nombre;
  - el correo, editable solo en una invitación sin aceptar; en las otras cuentas se muestra sin poder cambiarlo;
  - "Enviar correo para restablecer la contraseña" (formulario POST), solo con `@can('enviarRestablecimiento', $cuenta)`.

  En las filas de `resources/views/administracion/staff/index.blade.php`, agregar "Editar", "Desactivar" y "Reactivar", con `<x-confirmacion>` y `@can`. La confirmación de desactivar agrega el aviso de la suplencia cuando la persona tiene una programada o vigente; el dato llega cargado desde `StaffController@index` (por ejemplo con `withExists`), sin consultas en Blade.

**Punto de control**: T048 y T049 en verde.

---

## Fase 8: Cierre y verificaciones transversales

**Propósito**: modo demo, documentación, "Piezas ya disponibles" y la validación completa.

- [X] T059 [P] Crear `database/seeders/Demo/DemoStaffSeeder.php` según research §11: una suplencia vigente para la primera cuenta de staff, una cuenta nueva con la invitación sin aceptar (con token aleatorio) y otra de las 4 cuentas desactivada. Agregarlo al final de `demo.seeders` en `config/demo.php`. Ampliar `tests/Feature/Demo/PrepararDemoTest.php` y comprobar `sail artisan demo:preparar --force`.
- [X] T060 [P] "Entrar como…" solo con staff activa (research §3): filtrar el selector en `app/Http/Controllers/Demo/EntrarComoController.php` y rechazar las demás cuentas de staff en `app/Http/Requests/Demo/EntrarComoRequest.php`. Ampliar `tests/Feature/Demo/EntrarComoTest.php`, incluida la suplente del escenario, que entra con sus permisos de suplente. Son piezas de la 001: avisar en el pull request.
- [X] T061 [P] Actualizar el manual de usuario: `docs/manual-usuario/administradora.md` (invitar, la lista, reenviar y cancelar, editar, desactivar, reactivar, el correo de restablecer y las suplencias) y `docs/manual-usuario/staff.md` (activar la cuenta, cuenta desactivada y qué cambia durante una suplencia).
- [X] T062 [P] Actualizar el manual técnico:
  - `docs/manual-tecnico/arquitectura.md`: rol efectivo, Gate y Policies, enlace de invitación firmado con token, correo dentro de la transacción y la hora ambigua.
  - `docs/manual-tecnico/auditoria.md`: catálogo de contracts/auditoria.md con la funcionalidad `003`.
  - `docs/manual-tecnico/instalacion.md`: `APP_TIMEZONE`, los datos locales en UTC que se regeneran y la convención de no usar valores por defecto de la base para fechas.
  - `docs/manual-tecnico/modo-demo.md`: `DemoStaffSeeder`.
  - `docs/manual-tecnico/interfaz.md`: la ventana "Invitar staff" y las pantallas de activación.
- [X] T063 [P] Actualizar `docs/glosario.md` con "Rol efectivo" (`RolEfectivo`), "Invitación de staff" (`InvitacionStaff`) y `EstadoSuplencia`.
- [X] T064 Actualizar "Piezas ya disponibles" en `CLAUDE.md`:
  - enums `RolEfectivo`, `EstadoCuentaStaff`, `MetodoActivacion` y `EstadoSuplencia`;
  - `User::rolEfectivo()` y `rutaInicio()`, y los modelos `InvitacionStaff` y `Suplencia`;
  - `StaffPolicy` y `SuplenciaPolicy`;
  - las acciones de la 003 y la excepción `CuentaDesactivada`;
  - los correos 3 y 10;
  - las *factories* y sus estados;
  - el `render` de `TransportExceptionInterface` y el valor *flash* `abrir_invitar`;
  - la acción `LimitarEnviosDeLaAdministradora` y la excepción `LimiteDeEnviosAlcanzado` (mencionarlas también en la fila "Limitadores");
  - `DemoStaffSeeder`.

  Marcar como resueltos los avisos para la 003 y la fila de la zona horaria. Agregar los avisos para la 004, la 007 y de la 006 a la 016 del plan (punto de atención 7).
- [X] T065 Revisar con `grep -rn` que ningún archivo de `app/`, `routes/` ni `resources/views/` usa `Log`, `logger()` ni `{!! !!}` con datos de usuario, ni pone un correo o un nombre en una URL, y que ninguna migración nueva usa `useCurrent()`. Ejecutar `sail pest`, `sail pint --test` y `sail php vendor/bin/phpstan analyse` completos, sin errores.
- [X] T066 Seguir la verificación a mano de `specs/003-staff-y-suplencias/quickstart.md`: historias 1 a 5, y la revisión visual y de JavaScript en 360 px y escritorio, Android y iPhone. Anotar el resultado en la descripción del pull request, junto con la lista de piezas de la 001 y la 002 que cambiaron (T013, T014, T017, T019, T051 y T060). *Resultado (2026-12-18): Chrome en escritorio y en 360 px, correcto (invitar, lista, reenviar y cancelar, editar, suplencias y revisión visual). (2026-12-29): Android real, correcto (campos de fecha y hora, invitar y activar, confirmaciones y vista de la suplente). Pendiente: iPhone (Safari y su selector de fecha y hora); la tarea se cierra con ese pendiente anotado.*

---

## Dependencias y orden de ejecución

### Dependencias entre fases

- **Fase 1 (preparación)**: sin dependencias. T002 bloquea al resto si encuentra diferencias con research.md.
- **Fase 2 (base común)**: depende de la fase 1 y bloquea a todas las historias. Dentro de ella: T006 a T008 → T012 y T013 → T014 y T015 → T016 → T017 → T018 y T019.
- **US1 (fase 3)**: depende de la fase 2.
- **US2 (fase 4)**: depende de la fase 2. Sus pruebas usan *factories* y no necesitan la US1, pero las dos tocan `index.blade.php`, así que conviene hacerla después.
- **US5 (fase 5)**: depende de la fase 2 y de la lista de la US2 (las filas donde va "Dar permisos de administradora").
- **US3 (fase 6)**: depende de la US1 (`InvitarStaff`, el correo 3 y la invitación) y de la US2 (las filas).
- **US4 (fase 7)**: depende de la US3 (`EditarCuentaDeStaff` reutiliza `ReenviarInvitacion`) y de la US2. Desactivar revoca suplencias con el modelo de la fase 2, así que no necesita la US5.
- **Fase 8 (cierre)**: depende de todas las historias.

### Dentro de cada historia

- Primero las pruebas, que deben fallar.
- Después Form Requests, *Mailables* y acciones ([P] entre sí), luego la Policy, el controlador y las rutas, y por último las vistas.
- Al final, todas las pruebas de la historia en verde y la suite completa sin regresiones.

### Oportunidades de paralelismo

- **Fase 1**: T003, T004 y T005, después de T002.
- **Fase 2**: T007 y T008 junto con T006; T009, T010 y T011 en paralelo con las migraciones; T014 y T015 después de T012 y T013.
- Pruebas de cada historia: T020 y T021; T048 y T049.
- Piezas de cada historia: T022, T023 y T027 (US1); T036, T037 y T040 (US5); T045 y T046 (US3); T050, T051 y T054 a T056 (US4).
- Cierre: T059 a T063.
- Con dos personas: después de la fase 2, una lleva la US1 y la US3, y la otra la US2 y la US5. La US4 va al final. Se coordinan los cambios a `index.blade.php` y a `routes/web.php`.

---

## Ejemplo de paralelismo: historia 1

```bash
# Pruebas de la US1 en paralelo:
Tarea: "T020 InvitarStaffTest en tests/Feature/Staff/InvitarStaffTest.php"
Tarea: "T021 ActivarCuentaTest en tests/Feature/Staff/ActivarCuentaTest.php"

# Piezas independientes de la US1:
Tarea: "T022 InvitarStaffRequest en app/Http/Requests/Administracion/InvitarStaffRequest.php"
Tarea: "T023 Mailable InvitacionDeStaff en app/Mail/InvitacionDeStaff.php"
Tarea: "T027 ActivarCuentaRequest en app/Http/Requests/Staff/ActivarCuentaRequest.php"
```

---

## Estrategia de implementación

### Primero el MVP (historia 1)

1. Fases 1 y 2: con el rol efectivo en su lugar y toda la suite de la 001 y la 002 en verde.
2. Fase 3 (US1): la administradora invita y la persona activa su cuenta.
3. **Detenerse y validar** la historia 1 con quickstart.

### Entrega incremental

1. US1: cuentas de staff reales.
2. US2: la lista con el estado de cada cuenta.
3. US5: suplencias. Con esto termina la parte P1: las funcionalidades siguientes ya pueden autorizar a la suplente.
4. US3 (reenviar y cancelar) y US4 (editar, desactivar y reactivar).
5. Cierre: modo demo, manuales, "Piezas ya disponibles" y pull request.

### Notas

- Commits pequeños con el formato `tipo: descripción en español`, hechos a mano con los archivos explícitos y sin coautoría.
- Si una prueba revela un caso que la especificación no cubre, detenerse y actualizar `spec.md` antes de seguir.
- No modificar código de otras funcionalidades fuera de lo que indican T013, T014, T017, T019, T051 y T060.
