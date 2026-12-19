# Plan de implementación: Inicio con Google

**Rama**: `004-inicio-con-google` | **Fecha**: 2026-12-18 | **Especificación**: [spec.md](spec.md)

**Entrada**: especificación de `specs/004-inicio-con-google/spec.md`, aclarada el 2026-12-18.

**Condición para implementar**: la 003 (PR #10) debe estar en `main` y el issue #11, resuelto. Este plan se basa en su commit `feea061`; si la revisión la cambia, se repasan los §4, §6 y §8 de [research.md](research.md).

## Resumen

La 004 agrega "Continuar con Google" como segunda forma de entrar. Entrega:

- Entrar con Google en los tres roles y vincular la cuenta la primera vez, por el correo.
- Crear una cuenta de padre con Google desde "Crea tu cuenta", con la pantalla "Completa tus datos".
- Activar la cuenta de staff con Google desde la invitación.
- "Crear contraseña" en "Mi cuenta" para los padres que no tienen, y el enlace del correo 2 utilizable con la sesión abierta.

**Enfoque técnico** (detalles en [research.md](research.md)):

- Laravel Socialite habla con Google. Hay un solo regreso (`google.regreso`), y la sesión recuerda de qué pantalla salió la persona.
- La acción `EntrarConGoogle` concentra las reglas para entrar, vincular y rechazar.
- Se reutilizan `RespuestaInicioDeSesion`, `ActivarCuentaDeStaff`, `RestablecerContrasena`, `CerrarOtrasSesiones`, `RegistrarEnAuditoria`, `NormalizaContacto`, los limitadores y los componentes de la 001 y la 002.

## Contexto técnico

**Lenguaje y versión**: PHP 8.5 (Sail) y Blade con Tailwind y Alpine (Vite).

**Dependencias principales**: Laravel 13, Fortify y **`laravel/socialite` `^5.33` (nueva; ya aprobada en la constitución)**.

**Almacenamiento**: MySQL 8.4. Una migración agrega a `users` `google_id` (y `tuvo_correo_verificado`, que se quita al ajustar el plan). Los datos temporales van en la sesión.

**Pruebas**: Pest contra MySQL, con `Socialite::fake()` y sin usar la red. Más Pint y Larastan de nivel 6.

**Plataforma objetivo**: Chrome (Android y escritorio) y Safari en iOS; revisión en 360 px. "Continuar con Google" se prueba solo en la computadora, con `https://localhost`: Google no acepta la IP local y no se configurará un dominio. En los celulares se prueba el resto con correo y contraseña.

**Tipo de proyecto**: aplicación web monolítica (Laravel con Blade).

**Objetivos de rendimiento**: SC-001 a SC-003. Al regresar se hacen dos peticiones a Google, con un límite de 10 segundos cada una.

**Restricciones**: ningún correo, nombre, `google_id` ni token en registros técnicos, auditoría, mensajes o direcciones propias; sin colas ni tareas programadas; credenciales solo en `.env`.

**Escala y alcance**: 1 pantalla nueva y 8 que cambian, 6 rutas nuevas, 3 acciones nuevas y 3 que cambian, 2 enums, 1 migración y ningún correo nuevo.

## Revisión de la constitución (v1.4.1)

*Compuerta: se revisa antes de la fase 0 y otra vez después del diseño de la fase 1.*

| Principio o regla | Cómo lo cumple el plan | Estado |
|---|---|---|
| I. Protección de datos de menores | No toca datos de menores. A Google no se le envía ningún dato del sistema. | ✅ |
| II. Seguridad por defecto | El proceso empieza con un POST con CSRF; el regreso se valida con `state` y PKCE. `guest` en las rutas sin sesión y Gate en las de "Mi cuenta". Cada rechazo tiene su prueba. | ✅ |
| III. Especificación antes que código | Sin marcas pendientes. La columna `tuvo_correo_verificado` se descartó; el plan se ajusta antes de las tareas. | ✅ |
| IV. Código en español y simple | Una acción por operación. Se amplía `ActivarCuentaDeStaff` en lugar de duplicarla. | ✅ |
| V. Laravel primero, dependencias mínimas | Solo Socialite, que está en la tabla del stack. Se anota en `dependencias.md`. | ✅ |
| VI. Pruebas obligatorias | Cada escenario tiene su archivo en [quickstart.md](quickstart.md). | ✅ |
| VII. Fiel a los diseños, primero el celular | Según `01`, `S07`, `S08` y `S09` con sus versiones de celular; diferencias en FR-032. | ✅ |
| VIII. Documentación continua | Manuales, glosario, modelo de datos y "Piezas ya disponibles". | ✅ |
| Sesiones, cuentas y contraseñas | Sesión regenerada, 60 minutos y sin "Recordarme". Límites en todos los formularios que los necesitan. La recuperación sin sesión no cambia sus respuestas. | ✅ |
| Auditoría | En la misma transacción que el cambio, sin datos personales ([contracts/auditoria.md](contracts/auditoria.md)). | ✅ |
| Modo demo | "Entrar como…" no usa Google. Sin *seeder* nuevo. | ✅ |
| Despliegue | Sin procesos permanentes. | ✅ |

**Antes de la fase 0**: pasa. **Después de la fase 1**: pasa.

## Estructura del proyecto

### Documentación (esta funcionalidad)

```text
specs/004-inicio-con-google/
├── spec.md
├── plan.md                      # este archivo
├── research.md                  # fase 0
├── data-model.md                # fase 1
├── quickstart.md                # fase 1
├── contracts/{rutas,auditoria}.md # fase 1
├── checklists/requirements.md
└── tasks.md                     # fase 2 (/speckit-tasks)
```

### Código fuente (raíz del repositorio)

Solo los archivos que la 004 crea (＋) o cambia (～).

```text
composer.json, composer.lock                ～ laravel/socialite
.env.example                                ～ GOOGLE_CLIENT_ID y GOOGLE_CLIENT_SECRET, vacíos
config/services.php                         ～ google
bootstrap/app.php                           ～ registro de GoogleNoDisponible sin su mensaje; falla del correo 2 en "Mi cuenta"
routes/web.php                              ～ contracts/rutas.md

app/
├── Acciones/
│   ├── EntrarConGoogle.php                 ＋
│   ├── CrearCuentaDePadreConGoogle.php     ＋
│   ├── EnviarEnlaceParaCrearContrasena.php ＋
│   ├── ActivarCuentaDeStaff.php            ～ contraseña o google_id
│   ├── RestablecerContrasena.php           ～ audita el cierre de la sesión de otra cuenta
│   └── ActualizarDatosDeContacto.php       ～ marca tuvo_correo_verificado
├── Enums/{OrigenConGoogle,MotivoDeRechazoConGoogle}.php ＋
├── Excepciones/{EntradaConGoogleRechazada,GoogleNoDisponible}.php ＋
├── Google/{Google,CuentaDeGoogle,ProcesoConGoogle}.php ＋
├── Http/
│   ├── Controllers/
│   │   ├── Acceso/GoogleController.php             ＋ continuar y regresar
│   │   ├── Acceso/CompletarRegistroController.php  ＋
│   │   ├── Acceso/NuevaContrasenaController.php    ～ funciona con sesión y la cierra
│   │   ├── Staff/ActivarCuentaController.php       ～ continuarConGoogle
│   │   └── Familias/MiCuentaController.php         ～ enviarEnlaceParaCrearContrasena
│   └── Requests/
│       ├── Acceso/{ContinuarConGoogleRequest,CompletarDatosRequest}.php ＋
│       └── Familias/ActualizarDatosDeContactoRequest.php ～ sin contraseña no cambia el correo
├── Models/User.php                         ～ google_id oculto, cast y tieneGoogle()
└── Providers/AppServiceProvider.php        ～ limitador google

database/
├── migrations/2026_12_19_000000_agregar_google_a_users_table.php ＋
└── factories/UserFactory.php               ～ conGoogle() y soloGoogle()

resources/views/
├── components/boton-google.blade.php       ＋ formulario POST, logotipo de Google en SVG local, 44 px
├── components/rechazo-google.blade.php     ＋ mensaje fijo, con enlace cuando aplica
├── acceso/completar-datos.blade.php        ＋
├── acceso/{iniciar-sesion,crear-cuenta,enlace-no-valido}.blade.php ～
├── staff/{activar-cuenta,cuenta-activada,enlace-no-valido}.blade.php ～
├── familias/mi-cuenta.blade.php            ～
├── administracion/staff/partes/ventana-invitar.blade.php ～
└── correos/invitacion-staff.blade.php      ～

tests/Feature/Google/                       ＋ archivos de quickstart.md
tests/Unit/UserTest.php                     ～

docs/
├── manual-usuario/{comunes,padres,staff,administradora}.md ～
├── manual-tecnico/{arquitectura,auditoria,dependencias,instalacion,interfaz}.md ～
└── {modelo-de-datos,glosario}.md           ～
CLAUDE.md                                   ～ "Piezas ya disponibles" y avisos
```

**Decisión de estructura**: se mantiene el monolito. `app/Google` sigue el ejemplo de `app/Demo`: reúne las clases que no son acciones, modelos ni enums.

## Puntos de atención para la implementación

1. **Orden**: primero la columna, la configuración y el botón; después la historia 1, de la que dependen la 2 y la 3. La 4 puede avanzar aparte.
2. **Rechazos**: se auditan en una transacción que sí se guarda y después se lanza la excepción. Si se lanza dentro, se pierde el registro.
3. **Sesión después del *commit***: se inicia en el controlador, nunca dentro de la transacción (FR-028).
4. **Al restablecer con sesión**: primero se cierra la sesión del navegador y después se escribe el aviso; al revés, el aviso se pierde.
5. **No disparar `Registered`** al crear la cuenta con Google: enviaría el correo 1.
6. **`google_id`** nunca se acepta de un formulario ni entra en `$fillable`.
7. **Límite al activar**: `staff.activar.google` aplica también el límite de la 003 (10 por minuto por IP, compartido con abrir el enlace), más estricto que los 30 de FR-030.
8. **Pruebas anteriores**: cambian solo las que afirman que el botón no existe o que el enlace del correo 2 exige no tener sesión.
9. **Cambios a piezas ajenas**: se avisan en el pull request los de la 002 (enlace del correo 2, "Mi cuenta" y `ActualizarDatosDeContacto`) y los de la 003 (`ActivarCuentaDeStaff`).
10. **Aviso para la 005**: un padre puede no tener contraseña; para eliminar su cuenta necesita crearla antes o confirmar de otra forma.

## Pendiente antes de `/speckit-tasks`

**Decidido el 2026-12-18**: primero se resuelve el issue #11 (conservar el correo anterior hasta verificar el nuevo) en su propia rama. Con eso deja de existir el caso de FR-014b y la columna `users.tuvo_correo_verificado` **no se agrega**.

Este plan todavía la menciona. Se ajusta, en otro commit, cuando el #11 esté resuelto y la 003 esté en `main`. Entonces se revisan:

- FR-014b, el escenario 3b de la historia 1 y el motivo `correo_sin_verificar` de FR-028a;
- la columna en este plan, `research.md` §4 y §5, `data-model.md`, `quickstart.md` y los contratos;
- SC-001 en `spec.md`: el tiempo para entrar con Google se mide solo en escritorio;
- "Pendientes externos" en `spec.md`: "Continuar con Google" no se prueba en celulares reales.

## Seguimiento de la complejidad

No hay violaciones de la constitución. Estas piezas se justifican:

| Decisión | Por qué se necesita | Alternativa más simple descartada porque… |
|---|---|---|
| Columna `tuvo_correo_verificado` | FR-014a y FR-014b tratan de forma opuesta dos cuentas que hoy se ven iguales. | Buscar en la auditoría falla hacia el lado inseguro si se depuran registros. |
| Carpeta `app/Google` | El controlador de acceso y el de activación comparten el proceso guardado en la sesión. | Repetir las claves de sesión en cada controlador permite que se desincronicen. |
| `<x-rechazo-google>` | FR-010 pide un enlace dentro del mensaje. | Los avisos breves no admiten enlaces y desaparecen a los 5 segundos. |
