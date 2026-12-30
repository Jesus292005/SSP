---
description: "Lista de tareas de la funcionalidad 007 · Eventos"
---

# Tareas: Eventos

**Entrada**: [plan.md](plan.md), [spec.md](spec.md), [research.md](research.md), [data-model.md](data-model.md), [contracts/](contracts/) y [quickstart.md](quickstart.md).

**Pruebas**: obligatorias (constitución, principio VI). En cada historia se escriben primero y deben fallar antes de implementar. La tabla de quickstart dice qué cubre cada archivo.

**Formato**: `[ID] [P?] [Historia] Descripción`. **[P]**: se puede hacer en paralelo. Las piezas de la 001 a la 003 que cambian llevan ～ y se avisan en el pull request.

Al terminar cada tarea pasan las pruebas afectadas, Pint y Larastan. Al terminar cada fase, la suite completa.

---

## Fase 1: Preparación

- [ ] T001 Confirmar la línea base: rama `007-eventos`, árbol limpio y `pest`, `pint --test` y `phpstan` en verde.
- [ ] T002 [P] ～ Agregar `cola` (`COLA_DE_CORREOS`, por defecto `background`) a `config/mail.php`, documentarla en `.env.example` y fijarla en `sync` en `phpunit.xml` (research §1).
- [ ] T003 [P] ～ Agregar a `lang/es/validation.php` las reglas, atributos y mensajes de la 007 (`date_format`, `integer`, `between`, `min`/`max` numéricos, `required_with`, `exists`, `array`).

## Fase 2: Base común

**⚠️ Ninguna historia empieza antes de terminar esta fase.**

- [ ] T004 [P] Crear el enum `app/Enums/EstadoEvento.php` y `tests/Unit/EstadoEventoTest.php` (data-model.md, "Enum `EstadoEvento`").
- [ ] T005 Crear las migraciones `database/migrations/2026_12_29_000000_crear_eventos_table.php` y `2026_12_29_000001_crear_evento_staff_table.php`, con todas las columnas de data-model.md: `Evento.nombre`, `Evento.fecha`, `Evento.hora_inicio`, `Evento.hora_fin`, `Evento.lugar`, `Evento.tematica`, `Evento.que_llevar`, `Evento.cupo`, `Evento.estado`, `Evento.mensaje_cancelacion`, `Evento.token_entrada`, `Evento.secreto_salida`, `Evento.creado_por`, los momentos de cada transición y la pareja única de `evento_staff`. Sin `useCurrent()`.
- [ ] T006 Crear `app/Models/Evento.php`, `database/factories/EventoFactory.php` y `tests/Unit/EventoTest.php`; ～ agregar `eventosAsignados()` a `app/Models/User.php` (data-model.md, "Modelo `Evento`").
- [ ] T007 [P] Crear `app/Acciones/ContarInscripciones.php` y `app/Acciones/ObtenerPadresInscritos.php`, con el comentario de lo que completa la 008 y su orden de bloqueo (research §2).
- [ ] T008 [P] Crear `app/Jobs/EnviarCorreoACuentas.php` y `tests/Feature/Eventos/EnviarCorreoACuentasTest.php` (research §1).
- [ ] T009 Crear `app/Policies/EventoPolicy.php` con la tabla de estados de contracts/rutas.md.
- [ ] T010 Crear `app/Acciones/SincronizarStaffDelEvento.php`: altas, bajas, auditoría y cuentas desactivadas intactas; devuelve las altas (research §4 y §5).
- [ ] T011 [P] ～ Agregar `tipo="textarea"` y `ejemplo` a `<x-campo>`; crear `<x-fecha-de-evento>` y `<x-menu-de-acciones>` y los íconos `mas`, `puntos` y `candado`; agregarlos a `/desarrollo/componentes` y a `tests/Feature/Interfaz/ComponentesTest.php`.
- [ ] T012 [P] ～ Hacer que `app/View/Components/MenuLateral.php` marque la opción en sus subpáginas, con su prueba en `LayoutYMenuTest.php`.

**Punto de control**: tablas, modelo y piezas comunes en verde.

## Fase 3: Historia 1 - Preparar un evento en borrador (P1) 🎯 MVP

**Prueba independiente**: crear un borrador con solo fecha y cupo, verlo en la lista, completarlo y eliminar otro.

- [ ] T013 [P] [US1] Escribir `tests/Feature/Eventos/CrearYEditarEventoTest.php` y `EliminarEventoTest.php`.
- [ ] T014 [P] [US1] Escribir `tests/Feature/Eventos/ListaDeEventosTest.php` (lista, filtros, detalle, menú y 403).
- [ ] T015 [US1] Crear `app/Http/Requests/Administracion/EventoRequest.php` con las reglas de data-model.md para `Evento.nombre`, `Evento.fecha`, `Evento.hora_inicio`, `Evento.hora_fin`, `Evento.lugar`, `Evento.tematica`, `Evento.que_llevar` y `Evento.cupo`, más estrictas si se abre al guardar o el evento ya está abierto.
- [ ] T016 [US1] Crear `app/Acciones/CrearEvento.php`, `EditarEvento.php` (borradores y nombre automático, research §6) y `EliminarEvento.php`.
- [ ] T017 [US1] Crear `app/Http/Controllers/Administracion/EventoController.php`, sus rutas en `routes/web.php` y la opción "Eventos" en `config/menu.php` ～.
- [ ] T018 [US1] Crear las vistas `resources/views/administracion/eventos/index.blade.php`, `formulario.blade.php`, `ver.blade.php` y sus `partes/` (diseños `04`, `05`, `05b`, `06` y `M05`).

**Punto de control**: la administradora prepara eventos.

## Fase 4: Historia 2 - Abrir inscripciones y avisar a los padres (P1)

**Prueba independiente**: abrir un borrador completo y comprobar quién recibe el correo 4 y qué ven los padres.

- [ ] T019 [P] [US2] Escribir `tests/Feature/Eventos/AbrirInscripcionesTest.php`.
- [ ] T020 [P] [US2] Escribir `tests/Feature/Eventos/EventosParaPadresTest.php`.
- [ ] T021 [P] [US2] Crear `app/Mail/NuevoEvento.php` y `app/Mail/AsignacionAUnEvento.php` con sus vistas en `resources/views/correos/` (contracts/correos.md).
- [ ] T022 [US2] Crear `app/Acciones/AbrirInscripciones.php`, su ruta y botón, y conectar "Abrir inscripciones al guardar" en `CrearEvento` y `EditarEvento`.
- [ ] T023 [US2] Crear `app/Http/Controllers/Familias/EventosController.php`, su ruta con `verified`, la opción del menú ～ y `resources/views/familias/eventos.blade.php` (diseños `P07` y `MP07`).

**Punto de control**: las familias ven los eventos y reciben el aviso.

## Fase 5: Historia 3 - Asignar staff y "Mis eventos" (P1)

**Prueba independiente**: asignar a dos personas, comprobar el correo 9 y "Mis eventos", y quitar a una.

- [ ] T024 [P] [US3] Escribir `tests/Feature/Eventos/AsignarStaffTest.php`.
- [ ] T025 [P] [US3] Escribir `tests/Feature/Eventos/MisEventosTest.php`.
- [ ] T026 [P] [US3] Escribir `tests/Feature/Eventos/StaffYEventosTest.php`.
- [ ] T027 [US3] Crear `app/Acciones/AsignarStaff.php` (correo 9 y límite de envíos, research §4), `AsignarStaffRequest`, `StaffDelEventoController`, sus rutas y `resources/views/administracion/eventos/staff.blade.php`.
- [ ] T028 [US3] ～ Crear `app/Http/Controllers/Staff/MisEventosController.php` y `resources/views/staff/mis-eventos.blade.php` (diseños `S01`, `MS01`, `S10` y `MS10`) en la ruta `staff.inicio`; agregar "Mis eventos" al menú y ajustar las pruebas que esperaban la página provisional.
- [ ] T029 [US3] ～ Agregar "Asignar a eventos" a `InvitarStaff`, `InvitarStaffRequest` y `ventana-invitar.blade.php`; "Te asignaron a" a `cuenta-activada.blade.php`; y "Eventos asignados" a `StaffController@index` y `lista.blade.php` (diseños `11`, `12`, `S08` y sus versiones móviles).
- [ ] T030 [US3] ～ Quitar las asignaciones al desactivar en `app/Acciones/DesactivarCuentaDeStaff.php` y avisarlo en la confirmación (FR-026).

**Punto de control**: el staff conoce sus eventos.

## Fase 6: Historia 4 - Cambiar un evento con inscripciones abiertas (P2)

**Prueba independiente**: cambiar el lugar y revisar el correo 8; cambiar la temática y comprobar que no se envía.

- [ ] T031 [P] [US4] Escribir `tests/Feature/Eventos/CambiosEnUnEventoAbiertoTest.php`.
- [ ] T032 [P] [US4] Crear `app/Mail/CambioEnElEvento.php` y su vista, con la versión para padres y la del staff.
- [ ] T033 [US4] Completar `app/Acciones/EditarEvento.php`: cupo mínimo, datos obligatorios, correos 8 y 9 y límite de envíos.

## Fase 7: Historia 5 - Cancelar un evento (P2)

**Prueba independiente**: cancelar con mensaje y revisar el correo 6, el estado y las listas.

- [ ] T034 [P] [US5] Escribir `tests/Feature/Eventos/CancelarEventoTest.php`.
- [ ] T035 [P] [US5] Crear `app/Mail/EventoCancelado.php` y su vista.
- [ ] T036 [US5] Crear `app/Acciones/CancelarEvento.php`, `CancelarEventoRequest` (data-model.md, `Evento.mensaje_cancelacion`), `CancelarEventoController`, sus rutas y `resources/views/administracion/eventos/cancelar.blade.php`.

## Fase 8: Cierre

- [ ] T037 [P] Crear `database/seeders/Demo/DemoEventosSeeder.php` (eventos en los cinco estados, con staff), agregarlo a `config/demo.php` y ampliar `PrepararDemoTest.php`.
- [ ] T038 [P] Actualizar `docs/manual-usuario/` (administradora, staff y padres).
- [ ] T039 [P] Actualizar `docs/manual-tecnico/` (arquitectura, auditoría, interfaz, modo demo y los correos en segundo plano) y `docs/glosario.md`.
- [ ] T040 Actualizar "Piezas ya disponibles" y los avisos para la 008, 009 y 012 en `CLAUDE.md`.
- [ ] T041 Revisar en el navegador, en 360 px y en escritorio, la lista de quickstart y anotar ahí el resultado.
- [ ] T042 Actualizar la rama con `main`, correr la suite completa, Pint y Larastan, y abrir el pull request con las piezas de otras funcionalidades que cambiaron.

---

## Dependencias

- Fase 1 → fase 2 → historias. La US2, la US4 y la US5 necesitan la US1. La US3 necesita la US1 y el correo 9 de T021. La US4 agrega sus reglas a la edición de la US1. El cierre va al final.
- Las tareas de rutas y menú (T017, T022, T023, T027, T028 y T036) cambian los mismos archivos: van en orden.

## En paralelo

- Fase 2: T004, T007, T008, T011 y T012. En cada historia, sus pruebas y sus correos.
- Los subagentes se usan para escribir pruebas y para la revisión en el navegador por rol; la integración la hace una sola sesión.

## Entrega

La US1 sola ya sirve como primera versión. Se entrega todo en un solo pull request, con un commit por fase.
