---
description: "Lista de tareas de la funcionalidad 004 · Inicio con Google"
---

# Tareas: Inicio con Google

**Entrada**: [plan.md](plan.md), [spec.md](spec.md), [research.md](research.md), [data-model.md](data-model.md), [contracts/](contracts/) y [quickstart.md](quickstart.md).

**Pruebas**: obligatorias (constitución, principio VI). En cada historia se escriben primero y deben fallar antes de implementar. Ninguna usa la red: Google se simula. La tabla de quickstart dice qué cubre cada archivo de `tests/Feature/Google/`.

**Formato**: `[ID] [P?] [Historia] Descripción`. **[P]**: se puede hacer en paralelo. Las piezas de otras funcionalidades que cambian llevan ～ y se avisan en el pull request.

Al terminar cada tarea pasan las pruebas afectadas, Pint y Larastan. Al terminar cada fase, la suite completa.

---

## Fase 1: Preparación

- [X] T001 Confirmar la línea base: el issue #11 en `main`, la rama actualizada, y `pest`, `pint --test` y `phpstan` en verde.
- [X] T002 Instalar `laravel/socialite` `^5.33` y anotarlo, con lo que trae, en `docs/manual-tecnico/dependencias.md`.
- [X] T003 [P] ～ Agregar `google` a `config/services.php` (credenciales, regreso relativo y límite de 10 segundos) y las dos variables vacías a `.env.example` (research §11). En `phpunit.xml`, credenciales falsas.

## Fase 2: Base común

**⚠️ Ninguna historia empieza antes de terminar esta fase.**

- [X] T004 Escribir `PuedeEntrarTest.php` y ampliar `tests/Unit/UserTest.php` (FR-034 y FR-035).
- [X] T005 ～ Agregar `puedeEntrar()` a `app/Models/User.php` y usarlo en `IniciarSesion`, `RestablecerContrasena`, `NuevaContrasenaController`, el Gate `acceder-como-rol` y `sendPasswordResetNotification()`. Agregar `no_store` a las rutas de activación y del enlace del correo 2 (research §5).
- [X] T006 ～ Crear la migración de `User.google_id`; agregar `tieneGoogle()`, `$hidden` y los estados `conGoogle()` y `soloGoogle()` de `UserFactory` (data-model.md).
- [X] T007 [P] Crear los enums `OrigenConGoogle` y `MotivoDeRechazoConGoogle`, y las excepciones `EntradaConGoogleRechazada` y `GoogleNoDisponible`.
- [X] T008 Crear `app/Google/{Google,CuentaDeGoogle,ProcesoConGoogle}.php` (research §2, §3 y §11).
- [X] T009 [P] ～ Agregar el limitador `google` a `AppServiceProvider` y el registro de `GoogleNoDisponible`, sin su mensaje, a `bootstrap/app.php`.
- [X] T010 [P] Crear `<x-boton-google>` y `<x-rechazo-google>`, agregarlos al catálogo de desarrollo y ampliar `ComponentesTest.php`.

## Fase 3: Historia 1 - Entrar con Google (P1) 🎯 MVP

**Prueba independiente**: entrar con cada rol, quedar vinculado y seguir pudiendo usar la contraseña.

- [X] T011 [P] [US1] Escribir `EntrarConGoogleTest.php` y `CuentaSinVerificarTest.php`.
- [X] T012 [P] [US1] Escribir `RechazosConGoogleTest.php` y `RegresoDeGoogleTest.php`.
- [X] T013 [US1] Crear `app/Acciones/EntrarConGoogle.php` (research §4; contracts/auditoria.md).
- [X] T014 [US1] Crear `ContinuarConGoogleRequest`, `Acceso/GoogleController.php` y las rutas `google.continuar` y `google.regreso` (contracts/rutas.md, "Regreso").
- [X] T015 [US1] ～ Agregar el botón y los rechazos a `resources/views/acceso/iniciar-sesion.blade.php` (diseños `01`, `M01`, `P01`, `MP00` y `MS00`) y ajustar la prueba que afirma que no existe.

**Punto de control**: los tres roles entran con Google.

## Fase 4: Historia 2 - Crear cuenta de padre con Google (P1)

**Prueba independiente**: registrarse, completar los datos y llegar a la página inicial sin el correo 1.

- [X] T016 [P] [US2] Escribir `RegistroConGoogleTest.php`.
- [X] T017 [US2] Crear `CompletarDatosRequest` y `app/Acciones/CrearCuentaDePadreConGoogle.php` (research §7).
- [X] T018 [US2] Crear `Acceso/CompletarRegistroController.php`, sus rutas y `resources/views/acceso/completar-datos.blade.php`; ～ agregar el botón a `crear-cuenta.blade.php` y ajustar su prueba (FR-032).

## Fase 5: Historia 3 - Activar la cuenta de staff con Google (P1)

**Prueba independiente**: activar con el correo invitado, ver "con Google" en la lista y comprobar que otro correo no consume el enlace.

- [X] T019 [P] [US3] Escribir `ActivarConGoogleTest.php`.
- [X] T020 [US3] ～ Ampliar `app/Acciones/ActivarCuentaDeStaff.php` para recibir una contraseña o un `google_id` (research §6).
- [X] T021 [US3] ～ Agregar `continuarConGoogle` a `ActivarCuentaController`, su ruta y el origen `activacion` en `GoogleController@regresar`.
- [X] T022 [US3] ～ Actualizar los textos de `activar-cuenta`, `cuenta-activada` y `enlace-no-valido` (diseños `S07` a `S09` y sus versiones móviles), el correo 3 y el aviso de "Invitar staff", y las pruebas que afirman que no mencionan Google. Sin credenciales, se conservan los textos actuales.

## Fase 6: Historia 4 - Cuenta sin contraseña (P2)

**Prueba independiente**: crear la contraseña desde "Mi cuenta" con la sesión abierta y entrar con ella.

- [X] T023 [P] [US4] Escribir `CuentaSinContrasenaTest.php` y `EnlaceDeContrasenaConSesionTest.php`.
- [X] T024 [US4] ～ Actualizar FR-009 y `contracts/rutas.md` de la 002; después sacar `password.reset` y `password.update` del grupo `guest`, cerrar la sesión propia de forma explícita antes del aviso, pedir que cierre sesión si es de otra cuenta (FR-019a) y ajustar la prueba "lleva a su página inicial a quien ya tiene sesión".
- [X] T025 [US4] ～ Crear `EnviarEnlaceParaCrearContrasena`, su ruta y su falla de correo; rechazar el cambio de correo sin contraseña en `ActualizarDatosDeContactoRequest`; y mostrar "Crear contraseña" en `mi-cuenta.blade.php` (FR-020).

## Fase 7: Cierre

- [X] T026 [P] Escribir `LimitesDeGoogleTest.php`, `GoogleSinConfigurarTest.php` y `AuditoriaDeGoogleTest.php`.
- [X] T027 [P] Actualizar los manuales de usuario y técnico (incluidos los pasos para crear las credenciales en `instalacion.md`), el catálogo de auditoría, `docs/modelo-de-datos.md` y `docs/glosario.md`.
- [X] T028 Actualizar "Piezas ya disponibles" en `CLAUDE.md`, marcar resuelto el aviso para la 004 y agregar el de la 005 (un padre puede no tener contraseña).
- [X] T029 Revisar en el navegador, en 360, 1024 px y escritorio, con Google simulado, y anotar el resultado en quickstart.
- [ ] T030 Prueba a mano con Google real en `https://localhost` (quickstart, "Verificación a mano"), con una cuenta personal y una UABC. La hace Jesus con sus credenciales.
- [X] T031 Actualizar la rama con `main`, correr la suite completa, Pint y Larastan, y abrir el pull request con las piezas de otras funcionalidades que cambiaron.

---

## Dependencias

- Fase 1 → fase 2 → historias. La US2 y la US3 necesitan la US1 (comparten el regreso de Google). La US4 solo necesita la fase 2. El cierre va al final.
- T014, T018, T021, T024 y T025 cambian `routes/web.php`: van en orden.

## En paralelo

- Fase 2: T007, T009 y T010. Las pruebas de cada historia.
- Los subagentes se usan para escribir pruebas y para la revisión en el navegador; la integración la hace una sola sesión.

## Entrega

La US1 sola ya sirve como primera versión. Se entrega todo en un solo pull request, con un commit por fase.
