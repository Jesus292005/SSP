# Plan de implementación: Acceso y cuentas

**Rama**: `002-acceso-y-cuentas` | **Fecha**: 2026-12-17 | **Especificación**: [spec.md](spec.md)

**Entrada**: especificación de `specs/002-acceso-y-cuentas/spec.md`, con las aclaraciones del 2026-12-17.

## Resumen

Abrir el sistema a personas reales. La 002 entrega:

- Inicio y cierre de sesión con correo y contraseña para los tres roles.
- Registro de padres con verificación de correo (enlace de 24 horas).
- Recuperación de contraseña (enlace de 60 minutos, de un solo uso, sin revelar qué correos existen).
- Sesiones en la base de datos que vencen a los 60 minutos.
- Límites de intentos.
- "Mi cuenta" para padres: datos de contacto, contraseña y avisos.
- El comando que crea la única cuenta de administradora y le envía el correo para crear su contraseña.

**Enfoque técnico** (detalles en [research.md](research.md)):

- **Fortify**, que está en la tabla del stack, atiende el inicio de sesión, la solicitud del enlace de recuperación y la pantalla "Revisa tu correo", con sus limitadores y vistas propias en Blade.
- Lo que **cambia datos** usa controladores propios con Form Request y una acción en `app/Acciones/`: crear cuenta, verificar el correo, crear la nueva contraseña, cerrar sesión y "Mi cuenta". Así la auditoría queda en la misma transacción que el cambio, como exige el contrato de la 001.
- Las **rutas** van en español, con `Fortify::ignoreRoutes()`.
- El **enlace de recuperación** lleva el correo cifrado en lugar de en claro.
- Se **reemplazan** las piezas provisionales de la 001: la entrada `/acceso` y `CerrarSesionDemo`.

## Contexto técnico

**Lenguaje y versión**: PHP 8.5 (Sail) y Blade con Tailwind y Alpine (Vite).

**Dependencias principales**:
- Laravel 13.
- **Nueva**: `laravel/fortify` (producción). Ya figura en la tabla del stack de la constitución; se registra en `docs/manual-tecnico/dependencias.md`.
- No se agregan paquetes de npm ni de traducciones.

**Almacenamiento**: MySQL 8.4.
- `users`: agrega `telefono` y `recibe_avisos`, y `password` pasa a admitir nulos.
- Se usan `sessions` y `password_reset_tokens` de Laravel, sin cambios de esquema.

**Pruebas**: Pest (*feature* y unitarias) contra MySQL, con `Notification::fake()` y `Mail::fake()` para los correos y `travel()` para los vencimientos. Más Pint y Larastan de nivel 6.

**Plataforma objetivo**: Chrome (Android y escritorio) y Safari en iOS; revisión en 360 px.

**Tipo de proyecto**: aplicación web monolítica (Laravel con Blade).

**Objetivos de rendimiento**: los de una aplicación interna pequeña.
- Las pantallas de acceso responden en menos de 1 segundo en local.
- El envío síncrono de un correo no pasa de unos segundos.
- Se cumplen SC-001 y SC-002.

**Restricciones**:
- Ningún correo, nombre ni teléfono en direcciones, mensajes de error ni log.
- Sin *workers*: los correos se envían de forma síncrona.
- Cookies `Secure`, `HttpOnly` y `SameSite=Lax`.
- HTTPS local.
- Sin páginas 429 en inglés (los limitadores responden con un aviso).

**Escala y alcance**:
- 8 pantallas: iniciar sesión, crear cuenta, recuperar contraseña (y su estado "enviado"), nueva contraseña, enlace no válido, revisa tu correo, corregir mi correo y mi cuenta.
- 2 correos y 1 comando.
- 10 acciones.
- 19 rutas.

## Revisión de la constitución (v1.4.0)

*Compuerta: se revisa antes de la fase 0 y otra vez después del diseño de la fase 1.*

| Principio o regla | Cómo lo cumple el plan | Estado |
|---|---|---|
| I. Protección de datos de menores | La 002 no toca datos de menores. Los datos de los tutores no aparecen en direcciones: el enlace de recuperación lleva el correo cifrado (research §4) y el de verificación, `id` y `sha1`. La auditoría guarda nombres de campos, sin valores, y nunca el correo de un intento fallido. No hay `Log` en `app/`. | ✅ |
| II. Seguridad por defecto | CSRF en todos los formularios y en el cierre de sesión (solo POST). Form Request en cada formulario propio; Fortify valida los suyos. Gate `acceder-como-rol` y `verified` en "Mi cuenta", y Gate nuevo `verificar-correo-propio` (solo padres) en las rutas de verificación y "Corregir mi correo", con pruebas de rechazo para administradora, staff, padre sin verificar y sin sesión. `cerrar-sesion` usa solo `auth` a propósito: actúa sobre la sesión propia y no recibe identificadores (contracts/rutas.md). | ✅ |
| III. Especificación antes que código | La especificación está aclarada. Las firmas de Fortify se confirman con Boost al instalar (nota de research); si algo no coincide, se detiene el trabajo y se actualizan los documentos. | ✅ |
| IV. Código en español y simple | Acciones, controladores, vistas y rutas propias en español. Los nombres de ruta que exige el framework (`login`, `password.*` y `verification.*`) se quedan en inglés. Sin capas nuevas: dos respuestas de Fortify en `app/Http/Respuestas/`. | ✅ |
| V. Laravel primero, dependencias mínimas | La única dependencia nueva es Fortify, que está en el stack. Mensajes en español escritos a mano, sin paquetes. | ✅ |
| VI. Pruebas obligatorias | Cada escenario de aceptación tiene una prueba (tabla en quickstart). El comportamiento en el navegador (avisos, foco y teclados) se verifica a mano con la lista de quickstart. | ✅ |
| VII. Fiel a los diseños, primero el celular | Pantallas según la sección 002 de los diseños. Diferencias justificadas en FR-036 (Google, nombre en tres campos, avisos y nueva contraseña). Layout de acceso nuevo, fiel al panel partido de los diseños (research §14). | ✅ |
| VIII. Documentación continua | Manual de usuario: secciones comunes (iniciar sesión, recuperar contraseña) y de padres (crear cuenta, verificar, Mi cuenta). Manual técnico: instalación (`administradora:crear`), arquitectura (acceso con Fortify), auditoría (catálogo), interfaz (layout de acceso y `<x-campo>`) y dependencias (Fortify). "Piezas ya disponibles" en `CLAUDE.md`. | ✅ |
| Seguridad: sesiones | Base de datos, 60 minutos de inactividad, regeneración al entrar e invalidación al salir, cookies `Secure`, `HttpOnly` y `Lax` (research §8). | ✅ |
| Seguridad: cuentas y contraseñas | Hash por defecto y mínimo de 8 caracteres. Límites en el inicio de sesión, la recuperación y el reenvío (research §7). La recuperación no revela correos (research §5). Enlaces firmados o con token, con vencimiento y de un solo uso. | ✅ |
| Auditoría | Inicios, cierres e intentos fallidos de sesión, más los cambios de cuenta, en la misma transacción (contracts/auditoria.md). | ✅ |
| Modo demo | "Entrar como…" se conserva y se sigue auditando como `modo_demo`. La franja aparece en "Iniciar sesión". El seeder nuevo se agrega al final de `demo.seeders`. | ✅ |
| Git y colaboración | Rama `002-acceso-y-cuentas`. Los cambios a piezas de la 001 (`<x-campo>`, rutas provisionales, `CerrarSesionDemo`, páginas de error y `UserFactory`) se avisan en el pull request (`docs/funcionalidades.md`, "Reglas para trabajar en paralelo"). | ✅ |

**Resultado antes de la fase 0**: pasa. **Resultado después de la fase 1**: pasa. No hay violaciones que justificar; ver "Seguimiento de la complejidad".

## Estructura del proyecto

### Documentación (esta funcionalidad)

```text
specs/002-acceso-y-cuentas/
├── spec.md
├── plan.md                      # este archivo
├── research.md                  # fase 0
├── data-model.md                # fase 1
├── quickstart.md                # fase 1
├── contracts/                   # fase 1
│   ├── rutas.md
│   ├── auditoria.md
│   └── correos-y-comando.md
├── checklists/requirements.md
└── tasks.md                     # fase 2 (/speckit-tasks)
```

### Código fuente (raíz del repositorio)

Solo se listan los archivos que la 002 crea (＋), cambia (～) o elimina (－).

```text
composer.json / composer.lock               ～ laravel/fortify
.env.example                                ～ SESSION_LIFETIME=60, SESSION_SECURE_COOKIE=true
config/
├── fortify.php                             ＋ guard web, lowercase_usernames, limiters (login), features
├── auth.php                                ～ verification.expire = 1440
├── session.php                             ～ lifetime 60 por defecto, secure true por defecto
├── demo.php                                ～ + DemoAccesoSeeder al final
└── menu.php                                ～ opción "Mi cuenta" (padre)
bootstrap/
├── app.php                                 ～ redirectGuestsTo(login) con aviso de sesión vencida
└── providers.php                           ～ + FortifyServiceProvider
lang/es/
├── auth.php                                ＋ failed, throttle
├── passwords.php                           ＋ estados del broker
└── validation.php                          ＋ solo las reglas y los atributos que usa la 002

app/
├── Acciones/
│   ├── IniciarSesion.php                   ＋
│   ├── CerrarSesion.php                    ＋ (reemplaza a CerrarSesionDemo)
│   ├── CerrarSesionDemo.php                －
│   ├── CrearCuentaDePadre.php              ＋
│   ├── CrearCuentaDeAdministradora.php     ＋
│   ├── VerificarCorreo.php                 ＋
│   ├── RestablecerContrasena.php           ＋
│   ├── CambiarContrasena.php               ＋
│   ├── ActualizarDatosDeContacto.php       ＋
│   ├── CambiarAvisos.php                   ＋
│   └── CerrarOtrasSesiones.php             ＋
├── Console/Commands/CrearAdministradora.php  ＋ administradora:crear
├── Excepciones/AdministradoraYaExiste.php  ＋
├── Http/
│   ├── Controllers/
│   │   ├── EntradaController.php           －
│   │   ├── InicioController.php            ～ raiz → login
│   │   ├── CerrarSesionController.php      ～ usa CerrarSesion, redirige a login
│   │   ├── Acceso/
│   │   │   ├── RegistroController.php          ＋
│   │   │   ├── VerificarCorreoController.php   ＋
│   │   │   ├── ComprobarVerificacionController.php ＋
│   │   │   ├── CorregirCorreoController.php        ＋
│   │   │   └── NuevaContrasenaController.php   ＋
│   │   └── Familias/MiCuentaController.php     ＋
│   ├── Requests/
│   │   ├── Acceso/CrearCuentaRequest.php           ＋
│   │   ├── Acceso/CrearNuevaContrasenaRequest.php  ＋
│   │   ├── Acceso/CorregirCorreoRequest.php        ＋
│   │   ├── Familias/ActualizarDatosDeContactoRequest.php ＋
│   │   ├── Familias/CambiarContrasenaRequest.php   ＋
│   │   └── Familias/CambiarAvisosRequest.php       ＋
│   └── Respuestas/
│       ├── RespuestaInicioDeSesion.php             ＋ LoginResponse de Fortify
│       └── RespuestaEnlaceDeRecuperacion.php       ＋ éxito y fallo de PasswordResetLink (misma respuesta)
├── Listeners/MarcarSesionPrevia.php        ＋ cookie sesion_previa con Login y Logout
├── Models/User.php                         ～ MustVerifyEmail, telefono, recibe_avisos, tieneContrasena()
└── Providers/
    ├── AppServiceProvider.php              ～ VerifyEmail/ResetPassword (correos y URL), limitadores, Gate verificar-correo-propio
    └── FortifyServiceProvider.php          ＋ ignoreRoutes, vistas, authenticateUsing, respuestas, limitador login

database/
├── migrations/2026_12_17_000000_agregar_contacto_y_avisos_a_users_table.php ＋
├── factories/UserFactory.php               ～ telefono, recibe_avisos, sinContrasena(), sinAvisos()
└── seeders/Demo/DemoAccesoSeeder.php       ＋ un padre sin verificar

resources/views/
├── components/
│   ├── layouts/acceso.blade.php            ＋ panel verde partido (escritorio) y franja verde (celular)
│   ├── campo.blade.php                     ～ autocompletar y slot junto_a_etiqueta (y app/View/Components/Campo.php)
│   └── iconos/flecha-izquierda.blade.php   ＋
├── entrada/provisional.blade.php           －
├── acceso/
│   ├── iniciar-sesion.blade.php            ＋
│   ├── crear-cuenta.blade.php              ＋
│   ├── recuperar-contrasena.blade.php      ＋ (con el estado "enlace enviado")
│   ├── nueva-contrasena.blade.php          ＋
│   ├── enlace-no-valido.blade.php          ＋
│   ├── corregir-correo.blade.php           ＋
│   └── verificar-correo.blade.php          ＋
├── familias/mi-cuenta.blade.php            ＋
├── correos/
│   ├── layout.blade.php                    ＋ reutilizable para los correos 3 a 12
│   ├── boton.blade.php                     ＋
│   ├── verificacion.blade.php              ＋ correo 1
│   └── recuperacion.blade.php              ＋ correo 2
└── errors/{403,404,419}.blade.php          ～ enlaces a login

routes/web.php                              ～ rutas de acceso y Mi cuenta; sin entrada; verified en familias.inicio

tests/
├── Feature/Acceso/                         ＋ los archivos listados en quickstart; ～ EntradaYCerrarSesionTest
├── Feature/Interfaz/ComponentesTest.php    ～
└── Unit/UserTest.php                       ～

docs/
├── manual-usuario/{comunes,padres,administradora}.md   ～
├── manual-tecnico/{instalacion,arquitectura,auditoria,interfaz,dependencias}.md ～
└── permisos.md                             ～ nota: administradora y staff sin "Mi cuenta" en la 002 (pendiente de asignar)
CLAUDE.md                                   ～ "Piezas ya disponibles"
```

**Decisión de estructura**: se mantiene el monolito de Laravel de la 001. Las únicas carpetas nuevas cuelgan de carpetas que ya existen o son convenciones de Laravel:
- `app/Http/Controllers/Acceso` y `app/Http/Controllers/Familias`;
- `app/Http/Requests/Acceso` y `app/Http/Requests/Familias`;
- `app/Http/Respuestas`;
- `app/Listeners` y `app/Console/Commands`;
- `lang/es`;
- `resources/views/acceso`, `resources/views/familias` y `resources/views/correos`.

No se crea ninguna carpeta base nueva.

## Seguimiento de la complejidad

No hay violaciones de la constitución. Dos decisiones parecen agregar piezas y se dejan anotadas:

| Decisión | Por qué se necesita | Alternativa más simple descartada porque… |
|---|---|---|
| Correo cifrado en el enlace de recuperación (research §4) | La constitución prohíbe datos personales en direcciones, y el enlace estándar de Laravel lleva `?email=`. | Pedir el correo en el formulario contradice FR-036; un repositorio de tokens propio exige cambiar una tabla de Laravel. |
| Controladores propios para los flujos que cambian datos, en lugar de los de Fortify (research §1) | Auditoría en la misma transacción, Form Request y acciones con `ejecutar` (constitución y `ArquitecturaTest`). | Los contratos de Fortify validan dentro de `create()` y `reset()` y solo avisan con eventos después de guardar, sin transacción con la auditoría. |
