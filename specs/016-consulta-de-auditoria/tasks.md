---
description: "Lista de tareas de la funcionalidad 016 · Consulta de auditoría"
---

# Tareas: Consulta de auditoría

**Entrada**: [plan.md](plan.md), [spec.md](spec.md), [research.md](research.md), [data-model.md](data-model.md), [contracts/rutas.md](contracts/rutas.md) y [quickstart.md](quickstart.md).

**Pruebas**: obligatorias (constitución, principio VI). En cada historia se escriben primero y deben fallar antes de implementar. La tabla de quickstart dice qué cubre cada archivo.

**Formato**: `[ID] [P?] [Historia] Descripción`. **[P]**: se puede hacer en paralelo. Las piezas de otras funcionalidades que cambian llevan ～ y se avisan en el pull request.

Al terminar cada tarea pasan las pruebas afectadas, Pint y Larastan. Al terminar, la suite completa.

---

## Fase 1: Preparación

- [X] T001 Confirmar la línea base: rama `016-consulta-de-auditoria`, árbol limpio y `pest`, `pint --test` y `phpstan` en verde.

## Fase 2: Base común

**⚠️ Ninguna historia empieza antes de terminar esta fase.**

- [X] T002 [P] Crear `app/Enums/GrupoDeAcciones.php` y `app/Enums/AccionAuditada.php`, con `tests/Unit/AccionAuditadaTest.php` y `tests/Feature/Auditoria/CatalogoDeAccionesTest.php` (research §1; FR-005).
- [X] T003 [P] Crear `app/Enums/ElementoAuditado.php` y `tests/Unit/ElementoAuditadoTest.php` (research §2 y §4).
- [X] T004 [P] ～ Escribir `tests/Feature/Auditoria/DatosPersonalesEnAuditoriaTest.php`; crear `app/Models/ConDatosPersonales.php`, implementarla en `app/Models/User.php` y aplicarla en `app/Acciones/RegistrarEnAuditoria.php` (research §5; FR-019).
- [X] T005 [P] ～ Agregar `HasFactory` a `app/Models/RegistroAuditoria.php` y crear `database/factories/RegistroAuditoriaFactory.php`.
- [X] T006 [P] Crear `app/View/Components/Seleccion.php` y su vista, con opciones agrupadas; ～ agregarlo a `/desarrollo/componentes` y a `tests/Feature/Interfaz/ComponentesTest.php`.

**Punto de control**: catálogos y piezas comunes en verde.

## Fase 3: Historia 1 - Ver qué ha pasado en el sistema (P1) 🎯 MVP

**Prueba independiente**: hacer varias acciones con distintas cuentas y ver que la administradora las encuentra y las entiende.

- [X] T007 [US1] Escribir `tests/Feature/Auditoria/ConsultarAuditoriaTest.php`.
- [X] T008 [US1] Crear `app/Policies/RegistroAuditoriaPolicy.php` (FR-001).
- [X] T009 [US1] Crear `lang/es/auditoria.php` y `app/Acciones/DescribirRegistrosDeAuditoria.php` (research §2 a §4; FR-006 a FR-010).
- [X] T010 [US1] Crear `app/Acciones/ConsultarAuditoria.php`, `app/Http/Controllers/Administracion/AuditoriaController.php`, su ruta en `routes/web.php` y ～ la opción en `config/menu.php` (FR-002 a FR-004 y FR-017).
- [X] T011 [US1] Crear `resources/views/administracion/auditoria/index.blade.php` y sus `partes/`, con la lista, el detalle y las páginas (research §8; FR-021).

**Punto de control**: la administradora consulta la auditoría.

## Fase 4: Historia 2 - Encontrar algo concreto con filtros (P1)

**Prueba independiente**: aplicar cada filtro por separado y los tres juntos.

- [X] T012 [US2] Escribir `tests/Feature/Auditoria/FiltrosDeAuditoriaTest.php`.
- [X] T013 [US2] Crear `app/Http/Requests/Administracion/ConsultarAuditoriaRequest.php` y ～ agregar sus mensajes a `lang/es/validation.php` (data-model.md, "Filtros"; research §6).
- [X] T014 [US2] Aplicar los filtros en `ConsultarAuditoria` y agregar el formulario, el total, el estado vacío y "Quitar filtros" (FR-011 a FR-015).

## Fase 5: Historia 3 - Ver la historia de un elemento (P2)

**Prueba independiente**: desde un registro de un evento, ver solo los de ese evento.

- [X] T015 [US3] Escribir `tests/Feature/Auditoria/HistoriaDeUnElementoTest.php`.
- [X] T016 [US3] Agregar el filtro por elemento, su enlace en el detalle y su encabezado en la lista (FR-016).

## Fase 6: Cierre

- [X] T017 [P] Crear `database/seeders/Demo/DemoAuditoriaSeeder.php`, agregarlo a `config/demo.php` ～ y ampliar `PrepararDemoTest.php`.
- [X] T018 [P] Corregir los documentos que contradicen FR-019: `docs/modelo-de-datos.md`, `docs/decisiones-funcionales.md`, `docs/manual-tecnico/auditoria.md` y `specs/001-base-del-proyecto/contracts/auditoria.md` (FR-018 y FR-020).
- [X] T019 [P] Actualizar `docs/funcionalidades.md` (consulta por elemento), `docs/manual-usuario/administradora.md`, `docs/manual-tecnico/interfaz.md`, `docs/manual-tecnico/modo-demo.md` y `docs/glosario.md`.
- [X] T020 Actualizar "Piezas ya disponibles" y los avisos para la 005 a la 014 en `CLAUDE.md`.
- [X] T021 Medir la lista con 100,000 registros (SC-002) y revisar en el navegador la lista de quickstart; anotar ahí el resultado.
- [X] T022 Actualizar la rama con `main`, correr la suite completa, Pint y Larastan, y abrir el pull request con las piezas de otras funcionalidades que cambiaron.

---

## Dependencias

- Fase 1 → fase 2 → US1 → US2 → US3 → cierre. La US2 y la US3 cambian los archivos de la US1: van en orden.

## En paralelo

- Fase 2: T002 a T006. Cierre: T017 a T019.

## Entrega

Un solo pull request, con un commit por fase.
