# Arquitectura

Cómo está organizado el código después de la 001 (base del proyecto). Las siguientes funcionalidades construyen sobre estas piezas; la tabla "Piezas ya disponibles" de `CLAUDE.md` las lista con su ruta.

## Stack

Laravel 13 con PHP 8.5, MySQL 8.4, Blade + Tailwind CSS 4 + Alpine.js, y Laravel Sail en Docker para desarrollo. Pruebas con Pest 4, formato con Pint y análisis estático con Larastan (nivel 6). Detalles en [dependencias](dependencias.md).

## Organización

| Carpeta | Qué va ahí |
|---|---|
| `app/Acciones/` | Clases de acción con un único método público `ejecutar()`: la lógica de negocio. |
| `app/Http/Controllers/` | Controladores delgados: validan (Form Request), autorizan, llaman a una acción y responden. Sin `DB` (prueba de arquitectura). |
| `app/Http/Requests/` | Form Requests. |
| `app/Enums/` | `Rol` y `TipoAviso`. |
| `app/Models/` | `User` y `RegistroAuditoria`. |
| `app/View/Components/` | Componentes Blade que necesitan calcular algo (`MenuLateral`, `Campo`, `AvisosBreves` y `PaginaError`). |
| `app/Demo/` | `ModoDemo` y el comando `demo:preparar`. |
| `app/Excepciones/` | Excepciones propias de la auditoría. |
| `resources/views/components/` | Layouts y componentes Blade. |
| `routes/web.php`, `routes/demo.php` y `routes/desarrollo.php` | Rutas comunes, del modo demo y de desarrollo. |

Reglas de la constitución que comprueban las pruebas de arquitectura (`tests/ArquitecturaTest.php`): sin `dd` ni `dump`, acciones con solo `ejecutar`, sin `Log` en `app/` y controladores sin `DB`.

## Roles y autorización

- **Enum `Rol`** (`app/Enums/Rol.php`): `administradora`, `staff` y `padre`. Es el único catálogo de roles. Da el subtítulo del menú, la descripción del rol y la ruta de su página inicial (`rutaInicio()`).
- **`User::rolEfectivo()`**: el rol con el que actúa la persona. En la 001 es el de su cuenta; la 003 (suplencias) lo cambia.
- **Gate `acceder-como-rol`** (`app/Providers/AppServiceProvider.php`): autoriza las páginas por rol con el rol efectivo. En una ruta:

  ```php
  Route::get('/administracion', …)
      ->defaults('rol', 'administradora')
      ->middleware('can:acceder-como-rol,rol');
  ```

  El middleware `can` interpreta sus argumentos como nombres de parámetros de la ruta; por eso el rol se fija con `defaults()`.
- Desde la 002, cada ruta con datos tiene su **Policy** y pruebas de acceso denegado. Ocultar una opción del menú nunca basta (FR-019).
- Sin sesión, `auth` manda a **iniciar sesión** (`/iniciar-sesion`, ruta `login`); con sesión, `guest` manda a la página inicial del rol (`bootstrap/app.php`).
- Las páginas de padres llevan además `verified`: un padre sin verificar va a "Revisa tu correo". La administradora y el staff no lo llevan.
- Las rutas de verificación y "Corregir mi correo" usan el Gate `verificar-correo-propio` (solo padres). `cerrar-sesion` usa solo `auth`: es la única acción que cualquier persona hace sobre su propia sesión.

## Layout y menú

- `<x-layouts.app>`: pantallas con sesión. Menú lateral fijo en escritorio y deslizable en el celular, encabezado móvil, aviso "Modo demo" y avisos breves.
- `<x-layouts.publico>`: sin sesión. Logotipos, nombre del programa y contenido centrado.
- El menú se arma con `config/menu.php` (texto, ícono, ruta, roles e indicador opcional) y lo filtra `MenuLateral` por el rol efectivo. Cada funcionalidad agrega ahí su opción.

Detalles, paleta y componentes en [interfaz](interfaz.md).

## Auditoría

`RegistrarEnAuditoria` es la única forma de escribir en `registros_auditoria`, siempre dentro de la misma transacción que el cambio. Los registros son inmutables y los campos cifrados se guardan sin su valor. Ver [auditoría](auditoria.md).

## Modo demo

Solo existe con `APP_ENV=local` y `DEMO_ACTIVO=true` (`ModoDemo::estaActivo()`). `DemoServiceProvider` registra sus rutas y su comando únicamente en ese caso. Ver [modo demo](modo-demo.md).

## Páginas de error

`resources/views/errors/403`, `404`, `419` y `500`, con el componente `<x-pagina-error>`:

- La 403 y la 404 usan el layout con menú si hay sesión (con un enlace a la página inicial del rol) y el público si no (con un enlace a iniciar sesión).
- La 419 y la 500 usan siempre el público; la 500 no consulta la sesión ni la base de datos.
- Ninguna muestra el mensaje de la excepción. Fuera de local, `APP_DEBUG=false`.
- La ruta *fallback* de `routes/web.php` acepta cualquier método y pasa por el grupo `web`, para que la 404 pueda mostrar el menú. No lleva verificación CSRF porque solo responde 404 y no cambia datos.

## Acceso y cuentas (002)

La 002 reemplazó la entrada provisional (`/acceso`) y `CerrarSesionDemo` de la 001. `/` (ruta `raiz`) manda a la página inicial del rol o a iniciar sesión. Las páginas iniciales de los roles (`/administracion`, `/staff` y `/familias`) siguen siendo provisionales.

### Fortify, solo en parte

`laravel/fortify` atiende tres cosas: iniciar sesión, pedir el enlace de recuperación y la pantalla "Revisa tu correo" con su reenvío. `FortifyServiceProvider` llama a `Fortify::ignoreRoutes()`: las rutas se declaran en `routes/web.php` con direcciones en español y los nombres que espera el framework (`login`, `login.store`, `password.*`, `verification.*`). Crear cuenta, verificar el enlace, crear la nueva contraseña, cerrar sesión, "Corregir mi correo" y "Mi cuenta" son controladores y acciones propios.

| Pieza | Qué hace |
|---|---|
| `Fortify::authenticateUsing()` → `IniciarSesion` | Revisa la contraseña y registra `sesion.iniciada` o `sesion.fallida` **antes** de que Fortify inicie la sesión. Una cuenta sin contraseña nunca entra. Sin cuenta o sin contraseña compara contra un hash de relleno (en la caché), para que el tiempo de respuesta no delate qué correos existen. |
| `afterResolving(LoginRequest)` en `FortifyServiceProvider` | Fija `remember` en `false`: sin "Recordarme" aunque alguien envíe `remember=1` (FR-005). `CambiarContrasena` y `RestablecerContrasena` cambian el `remember_token`. |
| *Listener* `AuditarBloqueoDeInicioDeSesion` (evento `Lockout`) | Registra `sesion.bloqueada` una vez por bloqueo con la acción `RegistrarBloqueoDeInicioDeSesion`. |
| `RespuestaInicioDeSesion` (`LoginResponse`) | Regresa a la página intentada si su ruta no fija `rol` o si el Gate `acceder-como-rol` lo permite a la cuenta; si no, a `Rol::rutaInicio()`. |
| `RespuestaEnlaceDeRecuperacion` | Misma respuesta para el éxito y el fallo de "Recupera tu contraseña": no revela qué correos existen. Si falla el envío del correo, `bootstrap/app.php` responde lo mismo. |
| `RespuestaCorreoDeVerificacionReenviado` | Aviso de éxito al reenviar el correo 1. Si falla el envío, `bootstrap/app.php` regresa con un aviso de error. |
| `config/fortify.php` | `lowercase_usernames`, `limiters.login` en `null` (ver abajo) y `redirects.email-verification` a `/familias`. |

### Límites de intentos

| Límite | Valor |
|---|---|
| Iniciar sesión | `LoginRateLimiter` de Fortify: 5 intentos fallidos por minuto por correo e IP. Con `limiters.login` en `null`, Fortify mantiene `EnsureLoginIsNotThrottled` en su *pipeline* (con un limitador con nombre esperaría el middleware `throttle:login` en la ruta). |
| `recuperar-contrasena` | 6 por hora por IP, más 1 por minuto por correo del broker (`config/auth.php`). |
| `reenviar-verificacion` | 1 por minuto y 6 por hora por cuenta. |
| `crear-cuenta` | `registro.guardar`: 10 por hora por IP. |
| `corregir-correo` | `verification.corregir.guardar`: 6 por hora por cuenta. |
| `verification.verify` | `throttle:6,1`. |

Los limitadores propios están en `AppServiceProvider` y responden con un aviso de advertencia.

### Sesión

- `SESSION_LIFETIME=60`, `SESSION_SECURE_COOKIE=true`, `http_only` y `same_site=lax`; *driver* `database`.
- La cookie `sesion_previa` (valor `1`, sin datos personales) la pone y la quita el *listener* `MarcarSesionPrevia` en `Login` y `Logout`. Si quien llega sin sesión la trae, `redirectGuestsTo` agrega el aviso "Tu sesión venció por inactividad" y la borra.
- El grupo con sesión lleva `cache.headers:private;no_store`: "atrás" después de cerrar sesión no muestra páginas con datos.
- `CerrarOtrasSesiones` borra filas de `sessions`: todas al restablecer la contraseña y todas menos la actual al cambiarla en "Mi cuenta".

### Enlaces sin datos personales

- Correo 1: ruta firmada de 24 horas (`auth.verification.expire = 1440`) con el `id` y el `sha1` del correo. `VerificarCorreoController` revisa la firma, el `id` y el `hash` contra la cuenta con sesión y responde con un aviso en lugar de la 403.
- Correo 2: `/restablecer-contrasena/{token}?cuenta={correo cifrado con Crypt}` (`ResetPassword::createUrlUsing`). El correo viaja después en un campo oculto del formulario.

### Correos que no se pudieron enviar

Se envían de forma síncrona y **después** de la transacción. Si falla el envío, la cuenta o el cambio se conservan y la persona ve un aviso para reenviar. `bootstrap/app.php` registra la falla con un texto fijo y el tipo de la excepción, nunca su mensaje (puede traer la dirección).

### Cuenta de la administradora

`./vendor/bin/sail artisan administradora:crear` (ver [instalación](instalacion.md#8-cuenta-de-la-administradora)). Crea la única administradora, verificada y sin contraseña (`users.password` admite nulos), y le envía el correo 2.

## Qué reemplazan las siguientes funcionalidades

| Funcionalidad | Reemplaza o extiende |
|---|---|
| 002 Acceso y cuentas | **Hecho.** Ver "Acceso y cuentas (002)" arriba. El selector "Entrar como…" sigue existiendo solo en el modo demo. |
| 003 Staff y suplencias | `User::rolEfectivo()`, para la suplencia. El Gate y la auditoría ya usan el rol efectivo. |
| 005 Perfiles de menores | Agrega su seeder al final de `config/demo.php` y su opción en `config/menu.php`. Usa campos cifrados con la auditoría. |
| 007 Eventos | Agrega su seeder del demo y sus opciones de menú. Sus estados usan `<x-etiqueta-estado>` y sus confirmaciones, `<x-confirmacion>`. |
| 015 Panel de inicio | Reemplaza la página inicial provisional de la administradora (`/administracion`) con el panel de inicio. |

El alcance exacto de cada una está en `docs/funcionalidades.md`.
