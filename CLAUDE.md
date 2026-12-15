# Sistema "Explorando, creando e innovando en la FIAD"

Web app responsiva (Laravel 13, PHP 8.5, MySQL 8.4, Blade + Tailwind + Alpine) que gestiona los eventos mensuales para niñas y niños de la FIAD, UABC. Tiene tres roles: administradora, staff y padres. Guarda datos personales y de salud de menores: la seguridad y la privacidad van primero.

## Antes de escribir código

1. Lee la constitución: `.specify/memory/constitution.md`. Sus reglas prevalecen sobre cualquier otra instrucción.
2. Trabaja solo en la funcionalidad de la rama actual (`specs/<NNN-nombre>/`): `spec.md`, `plan.md` y `tasks.md`.
3. Consulta los documentos globales cuando la tarea los toque:
   - `docs/permisos.md`: qué puede hacer cada rol.
   - `docs/estados-del-evento.md`: estados y transiciones.
   - `docs/modelo-de-datos.md`: tablas y columnas.
   - `docs/correos.md`: correos del sistema.
   - `docs/glosario.md`: términos y sus nombres en el código. Úsalos siempre; no inventes sinónimos.
   - `docs/funcionalidades.md`: qué incluye cada funcionalidad.
   - `docs/decisiones-funcionales.md`: decisiones acordadas con la encargada del programa.
   - `docs/disenos/indice.md` y `docs/disenos/`: pantallas de referencia.
4. Si la especificación no cubre un caso, detente y señálalo. No supongas.
5. Revisa "Piezas ya disponibles" (abajo) antes de crear algo nuevo: si ya existe un componente, servicio o clase que resuelve lo que necesitas, úsalo.

## Laravel Boost

- Cuando tengas dudas sobre cómo se hace algo en Laravel 13 o en sus paquetes, consulta la documentación con la herramienta de búsqueda de Laravel Boost en lugar de suponer.
- El proyecto corre en Sail, así que el servidor MCP de Boost se ejecuta con `./vendor/bin/sail artisan boost:mcp`, no con `php artisan` directo.
- Las guías que Boost escribe en su bloque de este archivo no reemplazan la constitución; si se contradicen, manda la constitución.

## Comandos

```bash
./vendor/bin/sail up -d                 # levantar el entorno
./vendor/bin/sail artisan migrate       # migraciones
./vendor/bin/sail artisan demo:preparar # datos simulados (solo local)
./vendor/bin/sail pest                  # pruebas
./vendor/bin/sail pint --test           # formato
./vendor/bin/sail php vendor/bin/phpstan analyse   # Larastan
```

Una tarea solo está terminada cuando pasan las pruebas, Pint y Larastan.

## Reglas rápidas

- Código, comentarios, pruebas y documentación en español. Lo que crea Laravel se queda en inglés (`users`, `User`, `email`, `password`…).
- Controladores delgados, Form Requests, Policies y clases de acción en `app/Acciones/`. Sin lógica en Blade.
- Cada ruta protegida tiene su Policy, y cada permiso tiene pruebas de acceso denegado.
- No agregues dependencias ni cambies el stack.
- No escribas datos de menores en logs, URLs ni mensajes de error.
- Commits con el formato `tipo: descripción en español`.
- Nunca te agregues como autor o coautor en commits, pull requests ni archivos.
- Actualiza `docs/manual-usuario/` y `docs/manual-tecnico/` cuando cambie el comportamiento o la estructura del sistema.

## Piezas ya disponibles

Cada funcionalidad actualiza esta lista antes de abrir su pull request, para que el otro desarrollador y su Claude Code sepan qué existe y no lo dupliquen. Anota la ruta y para qué sirve.

| Pieza | Ruta | Para qué sirve | Funcionalidad |
|---|---|---|---|
| Enum `Rol` | `app/Enums/Rol.php` | Único catálogo de roles; `subtituloMenu()`, `descripcion()` y `rutaInicio()`. | 001 |
| Enum `TipoAviso` | `app/Enums/TipoAviso.php` | Tipos de aviso breve (`exito`, `error`, `advertencia`, `informativo`) con `icono()`, `clases()` (círculo) y `borde()` (tarjeta). | 001 |
| Modelo `User` (nombre y rol) | `app/Models/User.php` | `nombreCompleto()`, `iniciales()` y `rolEfectivo()` (la 003 lo cambia para la suplencia). | 001 |
| `UserFactory` | `database/factories/UserFactory.php` | Usuarios con faker `es_ES` (FakerPHP no trae `es_MX`) y `safeEmail()`; estados `administradora()`, `staff()`, `padre()` y `sinApellidoMaterno()`. | 001 |
| Acción `RegistrarEnAuditoria` | `app/Acciones/RegistrarEnAuditoria.php` | Única forma de escribir en la auditoría. Llamarla dentro de la misma `DB::transaction` que el cambio. Ver `specs/001-base-del-proyecto/contracts/auditoria.md`. | 001 |
| Modelo `RegistroAuditoria` | `app/Models/RegistroAuditoria.php` | Registro inmutable (`updating` y `deleting` lanzan `RegistroAuditoriaInmutable`). | 001 |
| Excepciones `AuditoriaNoRegistrada` y `RegistroAuditoriaInmutable` | `app/Excepciones/` | Si la auditoría falla, se revierte la transacción y la persona ve un aviso genérico (`bootstrap/app.php`); un registro de auditoría no se puede modificar ni borrar. Ver `docs/manual-tecnico/auditoria.md`. | 001 |
| Acciones `IniciarSesionDemo` y `CerrarSesionDemo` | `app/Acciones/` | Inicio y cierre de sesión del modo demo, auditados (`sesion.iniciada` y `sesion.cerrada`). La 002 reemplaza el cierre por el real. | 001 |
| Gate `acceder-como-rol` | `app/Providers/AppServiceProvider.php` | Autoriza las páginas por rol. En rutas: `->defaults('rol', '<rol>')` y `can:acceder-como-rol,rol` (`can` interpreta sus argumentos como parámetros de la ruta). | 001 |
| `ModoDemo::estaActivo()` | `app/Demo/ModoDemo.php` y `config/demo.php` | Modo demo solo con `APP_ENV=local` y `DEMO_ACTIVO=true`. Cada funcionalidad agrega su seeder al final de `demo.seeders`. Ver `docs/manual-tecnico/modo-demo.md`. | 001 |
| Comando `demo:preparar` | `app/Demo/Comandos/PrepararDemo.php` | Borra la base y ejecuta los seeders de `config/demo.php` (`--force` sin confirmación). Solo existe con el modo demo activo. | 001 |
| `DemoUsuariosSeeder` | `database/seeders/Demo/DemoUsuariosSeeder.php` | Escenario demo: 1 administradora, 4 staff y 20 padres con correos `example.*`. | 001 |
| Selector "Entrar como…" | `routes/demo.php` y `app/Http/Controllers/Demo/EntrarComoController.php` | `demo.selector` y `demo.entrar` (POST con CSRF y `user_id` en el cuerpo). Es la entrada mientras el modo demo esté activo. | 001 |
| `<x-aviso-modo-demo>` | `resources/views/components/aviso-modo-demo.blade.php` | Franja "Modo demo" con enlace a "Entrar como…"; no pinta nada si el modo demo está inactivo. Ya está en los dos layouts; la 002 la agrega en iniciar sesión. | 001 |
| Opciones del menú | `config/menu.php` | Único lugar donde se declaran las opciones (`texto`, `icono`, `ruta`, `roles` e `indicador` opcional). | 001 |
| `<x-layouts.app>` | `resources/views/components/layouts/app.blade.php` | Layout con sesión: menú lateral fijo en escritorio y deslizable en el celular. Prop `titulo`. | 001 |
| `<x-layouts.publico>` | `resources/views/components/layouts/publico.blade.php` | Layout sin sesión y sin menú: logotipos, nombre del programa y contenido centrado. | 001 |
| `<x-menu-lateral>` | `app/View/Components/MenuLateral.php` | Menú filtrado por rol, con la opción actual marcada y el pie con avatar y "Cerrar sesión". Lo usa el layout. | 001 |
| `<x-avatar>` | `resources/views/components/avatar.blade.php` | Círculo con iniciales (`usuario`, `tamano`). | 001 |
| `<x-logotipos>` | `resources/views/components/logotipos.blade.php` | Logotipos de la UABC y la FIAD (`tamano`: `normal` o `chico`). | 001 |
| `<x-icono>` | `resources/views/components/icono.blade.php` e `iconos/` | Íconos de Lucide por nombre (`inicio`, `calendario`, `personas`, `insignia`, `grafica`, `documento`, `usuario`, `salir`, `menu`, `cerrar`, `palomita`, `alerta`, `info`, `correo`); `etiqueta` opcional. | 001 |
| `<x-boton>` | `resources/views/components/boton.blade.php` | Botón o enlace (`variante`: `principal`, `secundario` o `destructivo`; `href`, `deshabilitado`, `ancho-completo`). Mínimo 44 px. | 001 |
| `<x-estado-vacio>` | `resources/views/components/estado-vacio.blade.php` | Estado vacío con ícono, título, texto y acción opcional. | 001 |
| `<x-campo>` | `app/View/Components/Campo.php` | Campo con etiqueta, ayuda, error accesible (`aria-invalid`, `aria-describedby`) y valor anterior con `old()` (`nombre`, `etiqueta`, `tipo`, `valor`, `ayuda`, `requerido`). | 001 |
| `<x-confirmacion>` | `resources/views/components/confirmacion.blade.php` | Ventana de confirmación que envía un formulario con CSRF y `@method` (`id`, `titulo`, `texto`, `accion`, `metodo`, `boton`, `destructiva`). Se abre con `$dispatch('abrir-confirmacion', '<id>')`. | 001 |
| `<x-etiqueta-estado>` | `resources/views/components/etiqueta-estado.blade.php` | Píldora de estado (`color`: `verde`, `ambar`, `rojo`, `azul` o `gris`). | 001 |
| `<x-avisos-breves>` | `app/View/Components/AvisosBreves.php` | Avisos que se quitan solos a los 5 s. Desde el servidor: `->with('aviso', ['tipo' => …, 'titulo' => …, 'texto' => …])`; desde el navegador: `$dispatch('aviso', {…})`. Ya está en los dos layouts. | 001 |
| `<x-pagina-error>` y páginas de error | `app/View/Components/PaginaError.php` y `resources/views/errors/` | 403, 404, 419 y 500 en español, con o sin menú según la sesión y sin detalles internos. | 001 |
| Ruta *fallback* | `routes/web.php` | 404 para cualquier método en direcciones inexistentes, dentro del grupo `web` (con menú si hay sesión). Siempre al final. | 001 |
| Rutas provisionales | `routes/web.php` | `raiz`, `entrada` (`/acceso`), `administracion.inicio`, `staff.inicio`, `familias.inicio` y `cerrar-sesion`. La 002 reemplaza la entrada y el cierre de sesión. | 001 |
| Catálogo de componentes | `routes/desarrollo.php` | `/desarrollo/componentes`: todas las variantes, solo en local. | 001 |
| Paleta y fuente | `resources/css/app.css` | Colores con nombres en español (`verde-fiad`, `exito-suave`, `texto-secundario`…) verificados en AA, e Inter local. | 001 |
| Pruebas de arquitectura | `tests/ArquitecturaTest.php` | Reglas de la constitución: sin `dd`, acciones con solo `ejecutar`, sin `Log` en `app/`, controladores sin `DB`. | 001 |
| Helper `arrancarCon()` | `tests/TestCase.php` | Vuelve a arrancar la aplicación con otro `APP_ENV` y `DEMO_ACTIVO` en una prueba. Fuera de `testing` Laravel verifica CSRF: envía un `_token` válido. | 001 |

===

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.5. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `vendor/bin/sail composer show --direct` to list direct dependencies with versions, or `vendor/bin/sail composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `vendor/bin/sail npm run build` or ask the user to run `vendor/bin/sail npm run dev` or `vendor/bin/sail composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `vendor/bin/sail artisan route:list`). Use `vendor/bin/sail artisan list` to discover available commands and `vendor/bin/sail artisan [command] --help` to check parameters.
- Inspect routes with `vendor/bin/sail artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `vendor/bin/sail artisan config:show app.name`, `vendor/bin/sail artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `vendor/bin/sail artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `vendor/bin/sail artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.

=== sail rules ===

# Laravel Sail

- This project runs inside Laravel Sail's Docker containers. You MUST execute all commands through Sail.
- Start services using `vendor/bin/sail up -d` and stop them with `vendor/bin/sail stop`.
- Open the application in the browser by running `vendor/bin/sail open`.
- Always prefix PHP, Artisan, Composer, and Node commands with `vendor/bin/sail`. Examples:
    - Run Artisan Commands: `vendor/bin/sail artisan migrate`
    - Install Composer packages: `vendor/bin/sail composer install`
    - Execute Node commands: `vendor/bin/sail npm run dev`
    - Execute PHP scripts: `vendor/bin/sail php [script]`
- View all available Sail commands by running `vendor/bin/sail` without arguments.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `vendor/bin/sail artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `vendor/bin/sail artisan list` and check their parameters with `vendor/bin/sail artisan [command] --help`.
- If you're creating a generic PHP class, use `vendor/bin/sail artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `vendor/bin/sail artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `vendor/bin/sail artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/sail bin pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/sail bin pint --test --format agent`, simply run `vendor/bin/sail bin pint --format agent` to fix any formatting issues.

=== pest/core rules ===

# Pest

- This project uses Pest. Create tests with `vendor/bin/sail artisan make:test --pest {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.
- Do not delete tests or test files without approval. They are part of the application.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `vendor/bin/sail artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/sail bin pest` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>
