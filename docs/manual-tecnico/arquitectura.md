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
- Sin sesión, `auth` manda a la **entrada** (`/acceso`); con sesión, `guest` manda a la página inicial del rol (`bootstrap/app.php`).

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

- La 403 y la 404 usan el layout con menú si hay sesión (con un enlace a la página inicial del rol) y el público si no (con un enlace a la entrada).
- La 419 y la 500 usan siempre el público; la 500 no consulta la sesión ni la base de datos.
- Ninguna muestra el mensaje de la excepción. Fuera de local, `APP_DEBUG=false`.
- La ruta *fallback* de `routes/web.php` acepta cualquier método y pasa por el grupo `web`, para que la 404 pueda mostrar el menú. No lleva verificación CSRF porque solo responde 404 y no cambia datos.

## Entrada provisional

`/acceso` (ruta `entrada`):

- Con el modo demo activo, redirige a "Entrar como…".
- Si no, muestra "El acceso aún no está disponible".

`/` (ruta `raiz`) manda a la página inicial del rol o a la entrada. Las páginas iniciales de los roles (`/administracion`, `/staff` y `/familias`) son provisionales, con un estado vacío.

## Qué reemplazan las siguientes funcionalidades

| Funcionalidad | Reemplaza o extiende |
|---|---|
| 002 Acceso y cuentas | La entrada provisional, por la pantalla de iniciar sesión (con el aviso "Modo demo"). `CerrarSesionDemo`, por el cierre de sesión real. Agrega las acciones de sesión reales al catálogo de auditoría. El selector "Entrar como…" sigue existiendo solo en el modo demo. Agrega las Policies. |
| 003 Staff y suplencias | `User::rolEfectivo()`, para la suplencia. El Gate y la auditoría ya usan el rol efectivo. |
| 005 Perfiles de menores | Agrega su seeder al final de `config/demo.php` y su opción en `config/menu.php`. Usa campos cifrados con la auditoría. |
| 007 Eventos | Agrega su seeder del demo y sus opciones de menú. Sus estados usan `<x-etiqueta-estado>` y sus confirmaciones, `<x-confirmacion>`. |
| 015 Panel de inicio | Reemplaza la página inicial provisional de la administradora (`/administracion`) con el panel de inicio. |

El alcance exacto de cada una está en `docs/funcionalidades.md`.
