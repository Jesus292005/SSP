# Plan de implementación: Staff y suplencias

**Rama**: `003-staff-y-suplencias` | **Fecha**: 2026-12-17 | **Especificación**: [spec.md](spec.md)

**Entrada**: especificación de `specs/003-staff-y-suplencias/spec.md`, con las aclaraciones del 2026-12-17 (supuestos S-01 a S-17 confirmados y S-02 cambiado).

## Resumen

La 003 crea las cuentas reales de staff y la suplencia. Entrega:

- Invitar staff por correo con un enlace firmado de un solo uso que vence en 7 días. Las invitaciones se pueden reenviar, corregir y cancelar.
- Activar la cuenta creando una contraseña.
- La sección "Staff": lista con el estado de cada cuenta; editar, desactivar y reactivar; enviar el correo para restablecer la contraseña.
- Nombrar y quitar suplentes con "Dar permisos de administradora".
- El **rol efectivo**, que se calcula en cada petición y del que dependen todas las Policies siguientes.
- La zona horaria global `America/Tijuana`.

**Enfoque técnico** (detalles en [research.md](research.md)):

- Un enum `RolEfectivo` y `User::rolEfectivo()`. El Gate `acceder-como-rol`, el menú, la página inicial y la auditoría pasan a usarlo. Las acciones exclusivas de la administradora llevan Policies propias (`StaffPolicy` y `SuplenciaPolicy`).
- Controladores delgados, Form Requests y una acción por operación en `app/Acciones/`. La auditoría y el envío del correo van en la misma transacción, así que, si el correo falla, no se guarda nada.
- Se reutilizan piezas de la 001 y la 002:
  - Del layout y los componentes: `<x-layouts.app>`, `<x-layouts.acceso>`, `<x-campo>` con bolsa de errores, `<x-confirmacion>`, `<x-etiqueta-estado>`, `<x-avatar>`, `<x-estado-vacio>` y `<x-boton>`.
  - De los correos: `correos.layout`, `correos.boton` y el correo 2 con su enlace cifrado.
  - De las acciones: `RegistrarEnAuditoria`, `CerrarOtrasSesiones` e `IniciarSesion`.
  - De las cuentas: `NormalizaContacto` y `UserFactory`.
  - Además: `config/menu.php`, el grupo de rutas con `cache.headers` y el modo demo.
- No se agregan dependencias.

## Contexto técnico

**Lenguaje y versión**: PHP 8.5 (Sail) y Blade con Tailwind y Alpine (Vite).

**Dependencias principales**: Laravel 13 y Fortify (002). **Ninguna nueva.**

**Almacenamiento**: MySQL 8.4.
- `users` agrega `estado_staff`, `activada_en`, `metodo_activacion` y `desactivada_en`, en una migración nueva.
- Tablas nuevas `invitaciones_staff` y `suplencias`.
- La sesión de MySQL se queda en UTC y la aplicación siempre envía las fechas en `America/Tijuana` (research §8).

**Pruebas**: Pest (*feature* y unitarias) contra MySQL, con `Mail::fake()`, `Notification::fake()`, `travel()` y `travelTo()`. Más Pint y Larastan de nivel 6.

**Plataforma objetivo**: Chrome (Android y escritorio) y Safari en iOS; revisión en 360 px.

**Tipo de proyecto**: aplicación web monolítica (Laravel con Blade).

**Objetivos de rendimiento**: los de una aplicación interna pequeña (decenas de cuentas de staff).
- `rolEfectivo()` hace una consulta indexada por llamada.
- Las páginas responden en menos de 1 segundo en local.
- Se cumplen SC-001 y SC-002.

**Restricciones**:
- Ningún correo, nombre ni token en el log ni en mensajes de error.
- La única dirección con un dato es la de la invitación, que lleva el token firmado.
- Sin *workers* ni tareas programadas: la suplencia vence sola porque se compara con `now()`.
- Correos síncronos.
- HTTPS local.

**Escala y alcance**:
- 6 pantallas: lista de staff (con la ventana "Invitar staff" y el apartado de suplencias), editar, dar permisos, activar cuenta, cuenta activada y enlace no válido.
- 2 correos nuevos y el 2 reutilizado.
- 11 acciones nuevas (10 operaciones y `LimitarEnviosDeLaAdministradora`).
- 15 rutas.
- 2 Policies.
- 4 enums.
- 3 migraciones.

## Revisión de la constitución (v1.4.1)

*Compuerta: se revisa antes de la fase 0 y otra vez después del diseño de la fase 1.*

| Principio o regla | Cómo lo cumple el plan | Estado |
|---|---|---|
| I. Protección de datos de menores | La 003 no toca datos de menores. Prepara la regla del staff: el rol efectivo y el estado de la cuenta se comprueban en el servidor en cada petición. Los correos de staff no aparecen en direcciones; la auditoría guarda solo nombres de campos y nunca correos. No hay `Log` en `app/`. | ✅ |
| II. Seguridad por defecto | CSRF en todos los formularios. Un Form Request por formulario. Gate `acceder-como-rol` en cada ruta con sesión, y `StaffPolicy` y `SuplenciaPolicy` en cada acción. Cada "No" de la tabla de permisos tiene su prueba de rechazo (contracts/rutas.md). Al desactivar se cierran las sesiones. | ✅ |
| III. Especificación antes que código | La especificación está aclarada y no tiene marcas pendientes. Las firmas del framework se revisaron en `vendor/` porque Boost no se conectó; la primera tarea las confirma con `search-docs`. | ✅ |
| IV. Código en español y simple | Acciones, rutas, vistas y enums en español. Sin capas nuevas: una acción por operación y dos Policies. El único catálogo nuevo que no pide la especificación es `RolEfectivo`, justificado en "Seguimiento de la complejidad". | ✅ |
| V. Laravel primero, dependencias mínimas | Sin paquetes nuevos: firmas de URL, el *broker* de contraseñas, Mail y Policies de Laravel. | ✅ |
| VI. Pruebas obligatorias | Cada escenario de aceptación tiene una prueba (tabla en quickstart), incluidas las de no regresión de la 001 y la 002 con el Gate cambiado y la prueba de la zona horaria. Las ventanas y el foco se verifican a mano (quickstart). | ✅ |
| VII. Fiel a los diseños, primero el celular | Pantallas según `11`, `12`, `S07`, `S08` y `S09`, en celular y escritorio. Diferencias justificadas en FR-037: nombre en tres campos, sin Google, sin asignación de eventos, "Cancelar invitación" y el apartado de suplencias. | ✅ |
| VIII. Documentación continua | Manual de usuario (`administradora.md` y `staff.md`) y manual técnico (`arquitectura.md` con el rol efectivo y la hora ambigua, `auditoria.md`, `instalacion.md` con `APP_TIMEZONE` y datos en UTC, `modo-demo.md` e `interfaz.md`). `docs/glosario.md` (rol efectivo e invitación) y "Piezas ya disponibles" en `CLAUDE.md`. | ✅ |
| Seguridad: cuentas y contraseñas | Contraseña de 8 caracteres o más con el hash por defecto. La invitación va firmada, vence en 7 días, sirve una sola vez y guarda solo la huella del token. La recuperación no revela cuentas y no envía el correo a staff inactiva. "Reenviar invitación", "Enviar correo para restablecer la contraseña" y el cambio de correo de una invitación comparten un límite de 30 envíos por hora por administradora (S-04 cambiado el 2026-12-18; research §4). | ✅ |
| Permisos efectivos | `rolEfectivo()` se calcula en cada petición. La suplencia vence sola. La suplente no nombra suplentes, no gestiona staff y no ve la auditoría (Policies con `RolEfectivo::Administradora`). | ✅ |
| Auditoría | Cuentas de staff, invitaciones, suplencias otorgadas y revocadas, y el intento con una cuenta desactivada, todo en la misma transacción. `rol_efectivo = suplente` cuando aplica (contracts/auditoria.md). | ✅ |
| Modo demo | `DemoStaffSeeder` al final de `demo.seeders`, con una suplente vigente, una invitación sin aceptar y una cuenta desactivada. "Entrar como…" solo muestra staff activa. | ✅ |
| Despliegue | Sin procesos permanentes: ni *cron* ni colas. | ✅ |
| Git y colaboración | Rama `003-staff-y-suplencias`. Los cambios a piezas de la 001 y la 002 (`User::rolEfectivo()`, Gate, `RespuestaInicioDeSesion`, `MenuLateral`, `IniciarSesion`, `UserFactory::staff()`, `EntrarComoController` y `config/app.php`) se avisan en el pull request. | ✅ |

**Resultado antes de la fase 0**: pasa. **Resultado después de la fase 1**: pasa.

## Estructura del proyecto

### Documentación (esta funcionalidad)

```text
specs/003-staff-y-suplencias/
├── spec.md
├── plan.md                      # este archivo
├── research.md                  # fase 0
├── data-model.md                # fase 1
├── quickstart.md                # fase 1
├── contracts/                   # fase 1
│   ├── rutas.md
│   ├── auditoria.md
│   ├── correos.md
│   └── rol-efectivo.md
├── checklists/requirements.md
└── tasks.md                     # fase 2 (/speckit-tasks)
```

### Código fuente (raíz del repositorio)

Solo se listan los archivos que la 003 crea (＋) o cambia (～).

```text
.env.example                                ～ APP_TIMEZONE=America/Tijuana
config/
├── app.php                                 ～ 'timezone' => env('APP_TIMEZONE', 'America/Tijuana')
├── demo.php                                ～ + DemoStaffSeeder al final
└── menu.php                                ～ opción "Staff" (administradora, suplente); roles = valores de RolEfectivo
bootstrap/app.php                           ～ redirectUsersTo con rutaInicio(); render de TransportException para administracion.staff.* y administracion.suplencias.*
lang/es/
├── auth.php                                ～ + desactivada
└── validation.php                          ～ atributos y mensajes de la 003 (inicio, fin y cruce de suplencias)

app/
├── Acciones/
│   ├── InvitarStaff.php                    ＋
│   ├── ReenviarInvitacion.php              ＋
│   ├── CancelarInvitacion.php              ＋
│   ├── ActivarCuentaDeStaff.php            ＋
│   ├── EditarCuentaDeStaff.php             ＋
│   ├── EnviarRestablecimientoDeContrasena.php ＋
│   ├── DesactivarCuentaDeStaff.php         ＋
│   ├── ReactivarCuentaDeStaff.php          ＋
│   ├── DarPermisosDeAdministradora.php     ＋
│   ├── QuitarSuplencia.php                 ＋
│   ├── LimitarEnviosDeLaAdministradora.php ＋ límite de 30 envíos por hora (research §4)
│   ├── IniciarSesion.php                   ～ cuenta desactivada → sesion.fallida con motivo y CuentaDesactivada
│   └── RegistrarEnAuditoria.php            ～ rolEfectivo()->value
├── Enums/
│   ├── RolEfectivo.php                     ＋
│   ├── EstadoCuentaStaff.php               ＋
│   ├── MetodoActivacion.php                ＋
│   └── EstadoSuplencia.php                 ＋
├── Excepciones/CuentaDesactivada.php       ＋
├── Excepciones/LimiteDeEnviosAlcanzado.php ＋ con render() del aviso de advertencia
├── Mail/
│   ├── InvitacionDeStaff.php               ＋ correo 3
│   └── NombramientoDeSuplente.php          ＋ correo 10
├── Models/
│   ├── User.php                            ～ columnas y casts, rolEfectivo(): RolEfectivo, rutaInicio(), suplencias(), invitacionVigente(), esStaffActiva(), fechaDeEstadoParaMostrar(), sendPasswordResetNotification()
│   ├── InvitacionStaff.php                 ＋
│   └── Suplencia.php                       ＋ estado(), scopes vigentes() y programadasOVigentes(), periodoParaMostrar()
├── Policies/
│   ├── StaffPolicy.php                     ＋
│   └── SuplenciaPolicy.php                 ＋
├── Http/
│   ├── Controllers/
│   │   ├── Administracion/StaffController.php      ＋
│   │   ├── Administracion/SuplenciaController.php  ＋
│   │   ├── Staff/ActivarCuentaController.php       ＋
│   │   ├── Staff/CuentaActivadaController.php      ＋
│   │   ├── InicioController.php                    ～ rutaInicio()
│   │   ├── Acceso/VerificarCorreoController.php    ～ rutaInicio()
│   │   ├── Acceso/ComprobarVerificacionController.php ～ rutaInicio()
│   │   └── Demo/EntrarComoController.php           ～ solo staff activa; rutaInicio()
│   ├── Requests/
│   │   ├── Administracion/InvitarStaffRequest.php          ＋ (usa NormalizaContacto)
│   │   ├── Administracion/EditarCuentaDeStaffRequest.php   ＋ (usa NormalizaContacto)
│   │   ├── Administracion/DarPermisosDeAdministradoraRequest.php ＋
│   │   ├── Staff/ActivarCuentaRequest.php                  ＋
│   │   └── Demo/EntrarComoRequest.php                      ～ rechaza staff no activa
│   └── Respuestas/RespuestaInicioDeSesion.php      ～ rutaInicio()
├── View/Components/
│   ├── MenuLateral.php                     ～ filtra por rolEfectivo()
│   └── PaginaError.php                     ～ rutaInicio()
└── Providers/
    ├── AppServiceProvider.php              ～ Gate acceder-como-rol por rol efectivo; Gate::policy(User, StaffPolicy)
    └── FortifyServiceProvider.php          ～ authenticateUsing convierte CuentaDesactivada en ValidationException

database/
├── migrations/
│   ├── 2026_12_18_000000_agregar_cuenta_de_staff_a_users_table.php ＋
│   ├── 2026_12_18_000001_crear_invitaciones_staff_table.php       ＋
│   └── 2026_12_18_000002_crear_suplencias_table.php               ＋
├── factories/
│   ├── UserFactory.php                     ～ staff() activa; invitado(), desactivado()
│   ├── InvitacionStaffFactory.php          ＋
│   └── SuplenciaFactory.php                ＋
└── seeders/Demo/DemoStaffSeeder.php        ＋

resources/views/
├── components/menu-lateral.blade.php       ～ rolEfectivo()->subtituloMenu() y descripcion()
├── administracion/staff/
│   ├── index.blade.php                     ＋ apartado de suplencias, tabla y tarjetas, ventana "Invitar staff" y confirmaciones
│   ├── editar.blade.php                    ＋
│   └── dar-permisos.blade.php              ＋
├── staff/
│   ├── activar-cuenta.blade.php            ＋
│   ├── cuenta-activada.blade.php           ＋
│   └── enlace-no-valido.blade.php          ＋
└── correos/
    ├── invitacion-staff.blade.php          ＋
    └── nombramiento-suplente.blade.php     ＋

routes/web.php                              ～ rutas de contracts/rutas.md

tests/
├── Feature/Staff/                          ＋ los archivos listados en quickstart
├── Feature/Entorno/ZonaHorariaTest.php     ＋
├── Feature/Demo/{PrepararDemoTest,EntrarComoTest}.php ～
├── Unit/{RolEfectivoTest,EstadoSuplenciaTest,EstadoCuentaStaffTest}.php ＋
└── Unit/UserTest.php                       ～

docs/
├── manual-usuario/{administradora,staff}.md            ～
├── manual-tecnico/{arquitectura,auditoria,instalacion,modo-demo,interfaz}.md ～
└── glosario.md                             ～ Rol efectivo (RolEfectivo), Invitación de staff (InvitacionStaff), EstadoSuplencia
CLAUDE.md                                   ～ "Piezas ya disponibles" y avisos para la 004 y la 007
```

**Decisión de estructura**: se mantiene el monolito. Las carpetas nuevas cuelgan de carpetas existentes o son convenciones de Laravel:
- `app/Policies` y `app/Mail`;
- `app/Http/Controllers/Administracion` y `app/Http/Controllers/Staff`;
- `app/Http/Requests/Administracion` y `app/Http/Requests/Staff`;
- `resources/views/administracion/staff` y `resources/views/staff`.

No se crea ninguna carpeta base nueva.

## Puntos de atención para la implementación

1. **No disparar `Registered`** al invitar. `InvitarStaff` crea la cuenta con `User::create()` y envía el *Mailable*. Una prueba confirma que no sale `VerifyEmail`.
2. **Grupo con sesión**: toda ruta nueva con sesión va dentro de `Route::middleware(['auth', 'cache.headers:private;no_store'])`. Las de activación quedan fuera de propósito (sin sesión, research §5).
3. **Gate y rol efectivo**: cambiar el Gate, `RespuestaInicioDeSesion`, `redirectUsersTo`, `MenuLateral`, la vista del menú, `PaginaError`, `InicioController`, los dos controladores de verificación y `EntrarComoController`, **en una sola tarea**, y correr toda la suite de la 001 y la 002 antes de seguir.
4. **Migraciones**: tres archivos nuevos. No se toca ninguna migración de la 001 ni de la 002.
5. **Zona horaria**: `config/app.php`, `.env.example`, la prueba `ZonaHorariaTest` y la nota en el manual técnico (datos locales en UTC y hora ambigua), antes de las tareas que guardan fechas.
6. **Exclusividad de la administradora**: toda Policy de la 003 que no sea `verLista` exige `RolEfectivo::Administradora`. La prueba de rechazo de la suplente es obligatoria en cada ruta.
7. **Avisos para otras funcionalidades** (en `CLAUDE.md` al terminar):
   - **004**: la acción de entrar con Google debe rechazar a la staff no activa, igual que `IniciarSesion`, y activar la cuenta con `MetodoActivacion::Google` y `ActivarCuentaDeStaff` o una variante.
   - **007**: "Mis eventos" usa `rol === Rol::Staff`; también debe decidir qué pasa con las asignaciones de una cuenta desactivada y agregar la asignación a la invitación.
   - **006 a 016**: autorizan a la suplente según contracts/rol-efectivo.md.

## Seguimiento de la complejidad

No hay violaciones de la constitución. Estas decisiones parecen agregar piezas, y se dejan anotadas:

| Decisión | Por qué se necesita | Alternativa más simple descartada porque… |
|---|---|---|
| Enum `RolEfectivo`, además de `Rol` (research §1) | La suplente necesita su menú, su página inicial, su texto en el menú y su valor en la auditoría, sin ser un rol de cuenta. | Un texto `'suplente'` repetido viola "Estados y catálogos como enum"; agregarlo a `Rol` contradice el glosario y el modelo de datos. |
| Enlace firmado **y** con token (research §5) | La constitución pide enlaces de invitación firmados, y el token con huella da el "un solo uso". | Solo la firma no permite anular el enlace al reenviar; solo el token no cumple "firmados". |
| Correo dentro de la transacción (research §6) | FR-031 pide un estado desde el que se pueda reintentar, y el correo 10 no tiene reenvío. | Enviar después del `commit` deja suplencias o invitaciones guardadas sin aviso a la persona. |
| `Gate::policy(User::class, StaffPolicy::class)` explícito | El nombre en español no lo descubre Laravel solo. | Llamarla `UserPolicy` rompe la convención de nombres en español. |
