# Plan de implementación: Eventos

**Rama**: `007-eventos` | **Fecha**: 2026-12-29 | **Especificación**: [spec.md](spec.md)

## Resumen

La 007 crea los eventos: prepararlos en borrador, abrir inscripciones, asignar staff, editarlos y cancelarlos, con sus listas para la administradora, el staff y los padres, y los correos 4, 6, 8 y 9.

**Enfoque técnico** (detalles en [research.md](research.md)):

- Dos tablas, un modelo, un enum de estados y una Policy que combina rol efectivo y estado.
- Una acción por operación. Cada una bloquea el evento, revisa el estado, guarda y audita en una transacción.
- Los correos salen después de guardar, en un proceso aparte que Laravel ya trae: nadie espera y no hace falta un *worker* ni cambiar el `.env`.
- Las inscripciones se consultan en dos acciones que hoy responden "ninguna" y que la 008 completará.

## Contexto técnico

**Lenguaje y versión**: PHP 8.5; Blade con Tailwind y Alpine.
**Dependencias**: Laravel 13. **Ninguna nueva.**
**Almacenamiento**: MySQL 8.4; tablas `eventos` y `evento_staff` ([data-model.md](data-model.md)).
**Pruebas**: Pest contra MySQL, con `Mail::fake()` y `travelTo()`; Pint y Larastan nivel 6.
**Plataforma objetivo**: Chrome y Safari en iOS; 360 px y escritorio.
**Rendimiento**: las listas hacen un número fijo de consultas; guardar responde en menos de 3 s con 300 padres.
**Restricciones**: sin procesos permanentes; sin datos personales en registros ni direcciones.
**Escala**: 7 pantallas nuevas (lista, formulario de crear y editar, detalle, staff, cancelar, "Mis eventos" y eventos para padres), 3 pantallas de la 003 que cambian, 4 correos, 13 rutas nuevas, 2 migraciones.

## Revisión de la constitución (v1.4.1)

| Principio o regla | Cómo lo cumple | Estado |
|---|---|---|
| I. Datos de menores | Ninguna pantalla ni correo los usa; una prueba revisa que las listas no traen más que conteos. | ✅ |
| II. Seguridad | Form Requests, CSRF, Gate por rol y `EventoPolicy` por estado, con pruebas de 403 para staff y padre en cada ruta. | ✅ |
| III. Especificación primero | Aprobada, sin marcas pendientes. | ✅ |
| IV. Código en español y simple | Términos del glosario (`AbrirInscripciones`, `estaLleno()`). | ✅ |
| V. Dependencias mínimas | Ningún paquete. | ✅ |
| VI. Pruebas | Tabla por historia en [quickstart.md](quickstart.md). | ✅ |
| VII. Diseños | Diferencias justificadas en FR-037. | ✅ |
| VIII. Documentación | Manuales de los tres roles y técnico, glosario y "Piezas ya disponibles". | ✅ |
| Colas y despliegue | Sin *worker* ni *cron*. | ✅ |
| Auditoría | Siete acciones ([contracts/auditoria.md](contracts/auditoria.md)). | ✅ |
| Modo demo | `DemoEventosSeeder` al final de la lista. | ✅ |

**Resultado**: pasa, antes y después del diseño.

## Estructura del código

＋ se crea, ～ cambia.

```text
app/
├── Acciones/
│   ├── CrearEvento, EditarEvento, EliminarEvento          ＋
│   ├── AbrirInscripciones, CancelarEvento                 ＋
│   ├── AsignarStaff, SincronizarStaffDelEvento            ＋
│   ├── ContarInscripciones, ObtenerPadresInscritos        ＋ las completa la 008
│   └── InvitarStaff, DesactivarCuentaDeStaff              ～ eventos asignados
├── Enums/EstadoEvento                                     ＋
├── Jobs/EnviarCorreoACuentas                              ＋
├── Mail/{NuevoEvento,EventoCancelado,CambioEnElEvento,AsignacionAUnEvento}  ＋
├── Models/Evento ＋, User ～
├── Policies/EventoPolicy                                  ＋
├── Http/Controllers/
│   ├── Administracion/EventoController, StaffDelEventoController, CancelarEventoController  ＋
│   ├── Administracion/StaffController                     ～
│   ├── Staff/MisEventosController ＋, CuentaActivadaController ～
│   └── Familias/EventosController                         ＋
├── Http/Requests/Administracion/{Evento,AsignarStaff,CancelarEvento}Request  ＋, InvitarStaffRequest ～
└── View/Components/{Campo,MenuLateral}                    ～
config/{menu,demo,mail}.php · lang/es/validation.php · phpunit.xml · .env.example · routes/web.php  ～
database/ migraciones, EventoFactory, DemoEventosSeeder    ＋
resources/views/
├── administracion/eventos/ (index, formulario, ver, staff, cancelar y partes)  ＋
├── staff/mis-eventos, familias/eventos                    ＋
├── components/{fecha-de-evento,menu-de-acciones}, íconos nuevos  ＋
├── correos/ (cuatro vistas)                               ＋
└── administracion/staff/partes, staff/cuenta-activada     ～
tests/Feature/Eventos/, tests/Unit/                        ＋
```

La única carpeta nueva es `app/Jobs`, convención de Laravel.

## Puntos de atención

1. **Pruebas de la 001 a la 003 que cambian a propósito**: las que esperan la página provisional del staff, el menú sin eventos y la lista de staff sin "Eventos asignados".
2. **`{evento}` inexistente**: responde 404 a cualquier rol, porque Laravel busca el modelo antes de revisar el Gate. No revela datos: los identificadores de eventos no son sensibles.
3. **Lista con menú desplegable**: el contenedor de la lista no puede recortar su contenido (`overflow-hidden`), como sí hace la de staff.
4. **Avisos para `CLAUDE.md`**: 008 (las dos acciones, el orden de bloqueo, los enlaces de los correos 4 y 8, los botones de la lista de padres), 009 (transiciones, `asignarStaff` en curso, "Entrar al evento") y 012 (códigos ya generados).

## Seguimiento de la complejidad

| Decisión | Por qué | Alternativa más simple descartada |
|---|---|---|
| Correos en un proceso aparte | FR-030 y SC-003 | Envío síncrono: minutos de espera con cientos de padres |
| Dos acciones de consulta que hoy devuelven vacío | La 008 no existe y sus reglas sí son de la 007 | Dejar las reglas pendientes obligaría a rehacer acciones |
