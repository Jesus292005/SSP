---
description: "Lista de tareas de la funcionalidad 001 · Base del proyecto"
---

# Tareas: Base del proyecto

**Entrada**: documentos de diseño de `specs/001-base-del-proyecto/` ([plan.md](plan.md), [spec.md](spec.md), [research.md](research.md), [data-model.md](data-model.md), [contracts/](contracts/) y [quickstart.md](quickstart.md)).

**Pruebas**: son obligatorias. La constitución (principio VI) exige al menos una prueba automática por criterio de aceptación, y pruebas de acceso denegado por rol para cada permiso.

**Organización**: por historia de usuario de la especificación (US1 a US7), en orden de prioridad. Las fases 1 y 2 bloquean a todas las historias.

## Formato: `[ID] [P?] [Historia] Descripción`

- **[P]**: se puede hacer en paralelo (archivos distintos, sin depender de tareas pendientes).
- **[USn]**: historia de usuario a la que pertenece la tarea.
- Todos los comandos se ejecutan con `./vendor/bin/sail` (abreviado `sail`), salvo los de la fase 1 anteriores a T007, que usan un contenedor de un solo uso.
- **Archivos protegidos**: `CLAUDE.md`, `.claude/`, `.specify/`, `specs/` y `docs/` nunca se sobrescriben. Solo se editan donde una tarea lo indica de forma explícita.

---

## Fase 1: Preparación (infraestructura compartida)

**Propósito**: crear el proyecto Laravel 13 dentro del repositorio sin pisar archivos y dejar listas las herramientas (research §1 a §6).

- [X] T001 Verificar las condiciones previas: rama `001-base-del-proyecto` con el árbol limpio, `docker info --format '{{.OperatingSystem}}'` igual a `Docker Desktop`, y crear una carpeta temporal fuera del repositorio con `mktemp -d` (anotar su ruta en la terminal; no se sube a git).
- [X] T002 Crear el esqueleto en la carpeta temporal con un contenedor de un solo uso: `docker run --rm -u "$(id -u):$(id -g)" -e COMPOSER_HOME=/tmp/composer -v "<tmp>":/opt -w /opt laravelsail/php84-composer:latest composer create-project laravel/laravel:^13.0 app` (research §1).
- [X] T003 En la misma carpeta temporal y con el mismo contenedor de un solo uso (montando `<tmp>/app` en `/var/www/html`): `composer require laravel/sail --dev` y después `php artisan sail:install --with=mysql,mailpit`.
- [X] T004 Copiar el esqueleto a la raíz del repositorio con `rsync -a --ignore-existing --exclude=CLAUDE.md --exclude=.claude/ --exclude=.specify/ --exclude=specs/ --exclude=docs/ --exclude=.git/ --exclude=.gitignore "<tmp>/app/" ./`. Comprobar con `git status` y `git diff --stat` que no hay cambios en las rutas protegidas, y que siguen intactos `public/fonts/LICENSE-Inter.txt` y `resources/views/components/iconos/LICENSE-Lucide.txt`. No borrar todavía la carpeta temporal (la usa T005).
- [X] T005 Combinar `.gitignore`: tomar el de Laravel desde `<tmp>/app/.gitignore`, agregarle `*:Zone.Identifier` y `docker/certs/`, y dejar el resultado en `.gitignore`. Verificar con `grep -x '\*:Zone.Identifier' .gitignore`. Después, borrar la carpeta temporal.
- [X] T006 Ajustar `compose.yaml`: `laravel.test` con `context: ./vendor/laravel/sail/runtimes/8.5` e `image: sail-8.5/app`, y el servicio `mysql` con la imagen `mysql:8.4` (research §2).
- [X] T007 Preparar `.env.example` con `APP_NAME="Explorando, creando e innovando"`, `APP_ENV=local`, `APP_DEBUG=true`, `APP_URL=https://localhost`, `APP_LOCALE=es`, `APP_FALLBACK_LOCALE=es`, `APP_FAKER_LOCALE=es_ES` (FakerPHP no trae `es_MX`), MySQL de Sail, Mailpit (`MAIL_MAILER=smtp`, `MAIL_HOST=mailpit`, `MAIL_PORT=1025`), `DEMO_ACTIVO=true`, `TRUSTED_PROXIES=*`, y `APP_PORT` y `FORWARD_DB_PORT` comentados con su explicación. Copiarlo a `.env` (no se sube) y ejecutar `sail up -d`, `sail composer install`, `sail artisan key:generate` y `sail artisan migrate`. Verificar que `sail php -v` muestra 8.5 y que `sail composer validate` no da errores.
- [X] T008 Instalar Pest: `sail composer require pestphp/pest pestphp/pest-plugin-laravel --dev --with-all-dependencies` y `sail php vendor/bin/pest --init`. Convertir `tests/` a Pest (con `tests/Pest.php` usando `RefreshDatabase` en `Feature`) y quitar las pruebas de ejemplo de PHPUnit.
- [X] T009 Configurar `phpunit.xml` para MySQL: `DB_CONNECTION=mysql`, `DB_DATABASE=testing`, sin SQLite en memoria (FR-006). Verificar que `sail pest` queda en verde.
- [X] T010 [P] Instalar Larastan (`sail composer require larastan/larastan --dev`) y crear `phpstan.neon` en el nivel 6, con las rutas `app`, `config`, `database` y `routes` y sin *baseline*. Verificar con `sail php vendor/bin/phpstan analyse`.
- [X] T011 [P] Crear `pint.json` con el preset `laravel`, ejecutar `sail pint` y verificar con `sail pint --test`.
- [X] T012 [P] Crear `.github/workflows/calidad.yml`: se ejecuta en `pull_request` y `push` a `main`, con un servicio `mysql:8.4` (base `testing`), PHP 8.5 con `shivammathur/setup-php`, `composer install`, `npm ci && npm run build`, y después `vendor/bin/pest`, `vendor/bin/pint --test` y `vendor/bin/phpstan analyse` (research §5, FR-005).
- [X] T013 Instalar Boost: `sail composer require laravel/boost --dev` y `sail artisan boost:install` (interactivo; elegir Claude Code). Revisar con `git diff CLAUDE.md` que solo cambió el bloque `<laravel-boost-guidelines>`, y con `git status .claude` que no se modificó ni se borró ningún archivo existente (se revierte lo que no cumpla). Dejar `.mcp.json` con `"laravel-boost": {"command": "./vendor/bin/sail", "args": ["artisan", "boost:mcp"]}` y conservar `boost.json` en git (research §3, FR-007).
- [X] T014 [P] Instalar Alpine: `sail npm install alpinejs`, iniciarlo en `resources/js/app.js` y verificar que `sail npm run build` compila.
- [X] T015 HTTPS local:
  - Crear `docker/nginx/https.conf` (TLS en 443 con `docker/certs/cert.pem` y `docker/certs/key.pem`; `proxy_pass http://laravel.test:80` con las cabeceras `Host` y `X-Forwarded-*`).
  - Agregar el servicio `https` con la imagen `nginx:alpine` a `compose.yaml` (puerto `443:443` y volúmenes de configuración y certificados).
  - Configurar los proxies de confianza leyendo `TRUSTED_PROXIES` (clave `app.proxies_de_confianza`, aplicada con `TrustProxies::at()` en `AppServiceProvider::boot()`, porque en `bootstrap/app.php` el `.env` todavía no está cargado).
  - Hacer que `vite.config.js` use los certificados si existen (`server.https`, `host` y `hmr.host`).
  - Generar el certificado con mkcert en Windows para `localhost`, `127.0.0.1` y la IP local, y copiarlo a `docker/certs/` (research §4, FR-002).

**Punto de control**: `https://localhost` responde sin advertencias, y Pest, Pint y Larastan pasan sobre el esqueleto.

---

## Fase 2: Base común (prerrequisitos que bloquean)

**Propósito**: datos, autorización, auditoría y modo demo que usan varias historias.

**⚠️ CRÍTICO**: ninguna historia empieza antes de terminar esta fase.

- [X] T016 [P] Crear `app/Enums/Rol.php` con los casos y valores de `data-model.md` (`Rol`: `Administradora`, `Staff`, `Padre`) y los métodos `subtituloMenu()`, `descripcion()` y `rutaInicio()` con los textos y rutas de esa tabla. Crear también `app/Enums/TipoAviso.php` con los casos y valores de `data-model.md` (`TipoAviso`: `Exito`, `Error`, `Advertencia`, `Informativo`) y los métodos `icono()` y `clases()`.
- [X] T017 Ajustar `database/migrations/0001_01_01_000000_create_users_table.php` según `data-model.md`: quitar `User.name` y agregar `User.nombre`, `User.apellido_paterno`, `User.apellido_materno` y `User.rol` (con su índice). No agregar ninguna otra columna (FR-012).
- [X] T018 Actualizar `app/Models/User.php` según `data-model.md` (`User`): `$table`, `$fillable` explícito, los *casts* (`User.rol` → `Rol`) y los métodos `nombreCompleto()`, `iniciales()` y `rolEfectivo()`.
- [X] T019 Actualizar `database/factories/UserFactory.php` según `data-model.md` (`UserFactory`): faker `es_ES` (FakerPHP no trae `es_MX`), `safeEmail()`, valores para `User.nombre`, `User.apellido_paterno` y `User.apellido_materno`, y los estados `administradora()`, `staff()` y `padre()` para `User.rol`.
- [X] T020 [P] Escribir `tests/Unit/RolTest.php` (exactamente tres casos, sus valores, textos y rutas iniciales), `tests/Unit/TipoAvisoTest.php` (exactamente cuatro casos, sus valores, ícono y clases) y `tests/Unit/UserTest.php` (`iniciales()` con y sin apellido materno y con acentos, `nombreCompleto()` sin dobles espacios, `rolEfectivo()` igual al valor del rol).
- [X] T021 Crear `database/migrations/2026_12_15_000000_crear_registros_auditoria_table.php` con las columnas, tipos, nulos e índices de `data-model.md`: `RegistroAuditoria.user_id` (`nullOnDelete`), `RegistroAuditoria.rol_efectivo`, `RegistroAuditoria.accion`, `RegistroAuditoria.entidad_tipo`, `RegistroAuditoria.entidad_id`, `RegistroAuditoria.campos`, `RegistroAuditoria.ip` y `RegistroAuditoria.created_at`, sin `updated_at`.
- [X] T022 [P] Crear `app/Excepciones/RegistroAuditoriaInmutable.php` y `app/Excepciones/AuditoriaNoRegistrada.php`, con mensajes genéricos y sin datos personales.
- [X] T023 Crear `app/Models/RegistroAuditoria.php` según `data-model.md` (`RegistroAuditoria`): `$table`, `UPDATED_AT = null`, `$fillable`, el cast de `RegistroAuditoria.campos`, la relación `usuario()`, y en `booted()` que `updating` y `deleting` lancen `RegistroAuditoriaInmutable` (FR-035).
- [X] T024 Crear `app/Acciones/RegistrarEnAuditoria.php` según `contracts/auditoria.md`: firma `ejecutar()`, validación del formato de `RegistroAuditoria.accion`, campos con cast `encrypted`/`encrypted:*` guardados como nulos en `RegistroAuditoria.campos` (FR-034), `RegistroAuditoria.rol_efectivo` desde `rolEfectivo()`, `RegistroAuditoria.ip` desde la petición, y cualquier falla de inserción relanzada como `AuditoriaNoRegistrada` (FR-032). Con PHPDoc en español.
- [X] T025 Registrar en `bootstrap/app.php` el *render* de `AuditoriaNoRegistrada` según `contracts/rutas.md` (sección "Excepción de auditoría"): `back()` con el aviso flash de error genérico (tipo `TipoAviso::Error`), o 500 con JSON.
- [X] T026 [P] Definir el Gate `acceder-como-rol` en `app/Providers/AppServiceProvider.php`: recibe el valor de `Rol` como texto y lo compara con `User.rol` (research §9).
- [X] T027 [P] Crear `config/demo.php` (`activo` desde `DEMO_ACTIVO` y `seeders`, que queda vacío hasta que T060 cree y agregue `DemoUsuariosSeeder`) y `app/Demo/ModoDemo.php` con `estaActivo()` = entorno local y `config('demo.activo')` (research §12).
- [X] T028 [P] Escribir `tests/ArquitecturaTest.php` con `arch()` de Pest: sin `dd`, `dump` ni `ray`; las clases de `app/Acciones` tienen un solo método público (`ejecutar`); `app/Enums` solo contiene enums; ningún archivo de `app/` usa la fachada `Log` con datos de usuario (FR-048).

**Punto de control**: `sail artisan migrate:fresh` funciona, y las pruebas unitarias y de arquitectura pasan.

---

## Fase 3: Historia de usuario 1 - Entorno de trabajo y reglas de calidad (Prioridad: P1) 🎯 MVP

**Objetivo**: cualquier desarrollador levanta el sistema por HTTPS siguiendo el manual, y las tres verificaciones corren en local y en cada pull request.

**Prueba independiente**: quickstart, escenarios 1 a 5.

### Pruebas de la historia 1

- [X] T029 [P] [US1] Escribir `tests/Feature/Entorno/ConfiguracionDelRepositorioTest.php`. Verifica que:
  - `.claude/settings.json` tiene `attribution.commit` y `attribution.pr` vacíos (FR-008);
  - `.gitignore` contiene `*:Zone.Identifier` y `docker/certs/`;
  - `.mcp.json` registra `laravel-boost` con `./vendor/bin/sail` y `artisan boost:mcp`;
  - `.env.example` tiene `MAIL_HOST=mailpit` y `DEMO_ACTIVO`, y `APP_DEBUG=true` solo con `APP_ENV=local`;
  - `compose.yaml` usa el runtime 8.5 y `mysql:8.4`.

### Implementación de la historia 1

- [X] T030 [US1] Completar `docs/manual-tecnico/instalacion.md`, conservando la sección "Probar desde un celular": requisitos previos (WSL2, Docker Desktop, mkcert en Windows), instalación sin PHP local (quickstart, "Puesta en marcha"), HTTPS local, Mailpit, `APP_PORT` y `FORWARD_DB_PORT`, y uso de Boost con Sail (FR-045).
- [X] T031 [P] [US1] Escribir `docs/manual-tecnico/calidad.md`: cómo ejecutar Pest, Pint y Larastan, qué hace `calidad.yml` y qué hacer si falla un pull request.
- [X] T032 [US1] Ejecutar los escenarios 1 a 5 de `quickstart.md`. Para el escenario 4, abrir un pull request de prueba con un error de formato introducido a propósito, confirmar que la integración continua falla, y después corregirlo o cerrar el pull request.
  - [X] Escenario 1 (2026-12-14): `https://localhost` abre en Chrome de Windows sin advertencia y muestra "El acceso aún no está disponible".
  - [X] Escenario 2 (2026-12-14): el correo de prueba llega a Mailpit.
  - [X] Escenario 3 (2026-12-14): Pest, Pint y Larastan sin errores.
  - [X] Escenario 4 (2026-12-14): PR #6 desde la rama desechable `prueba-ci-falla` con espacios de más en `app/Enums/TipoAviso.php`. El job `calidad` falló en el paso Pint (Pest pasó; Larastan se omitió al fallar el paso anterior). PR cerrado sin unir y rama borrada.
  - [X] Escenario 5 (2026-12-14): `/mcp` muestra `laravel-boost` conectado y `search-docs` responde con la documentación de Laravel 13.

**Punto de control**: la historia 1 se puede demostrar sola (SC-001, SC-002 y SC-003).

---

## Fase 4: Historia de usuario 2 - Layout común con menú lateral por rol (Prioridad: P1)

**Objetivo**: los tres roles ven el mismo layout, con su menú y su página provisional, y cada ruta niega el acceso a los otros roles.

**Prueba independiente**: entrar con cada rol (con `actingAs` en las pruebas o el selector de la historia 4 en el navegador) y comparar con `M00`, `M03b`, `MP04b` y `MS01b` en 360 px y en escritorio.

### Pruebas de la historia 2

- [X] T033 [P] [US2] Escribir `tests/Feature/Acceso/PaginasProvisionalesTest.php`, según la tabla de accesos denegados de `contracts/rutas.md`:
  - cada inicio da 200 a su rol y 403 a los otros dos (FR-019);
  - sin sesión, cada inicio redirige a `entrada`;
  - `/` redirige al inicio del rol o a `entrada`.
- [X] T034 [P] [US2] Escribir `tests/Feature/Interfaz/LayoutYMenuTest.php`. Para cada rol verifica:
  - subtítulo y descripción en el menú, iniciales en el avatar y logotipos;
  - con una opción de prueba inyectada en `config('menu.opciones')`, solo la ve el rol indicado y la opción actual lleva `aria-current="page"`;
  - el botón de menú móvil tiene `aria-controls` y `aria-expanded` (enlazado al estado de Alpine), y las opciones tienen las clases de 44 px mínimos (FR-056);
  - pruebas del HTML del menú móvil (constitución v1.4.0, "Pruebas y calidad"): el panel tiene `id` igual al `aria-controls` del botón y las directivas de Alpine para cerrar con Escape (`x-on:keydown.escape`) y con un clic en el fondo; el botón "X" tiene `aria-label="Cerrar menú"`; existe la referencia (`x-ref`) del botón de menú a la que vuelve el foco; y el panel tiene las clases de transición de entrada y salida desde la izquierda (US2, escenario 3; FR-014, FR-055).
- [X] T035 [P] [US2] Escribir `tests/Feature/Acceso/EntradaYCerrarSesionTest.php`:
  - con el modo demo apagado, `/acceso` muestra la página "El acceso aún no está disponible" sin menú;
  - con sesión, `/acceso` redirige al inicio del rol;
  - `POST /cerrar-sesion` registra `sesion.cerrada` con `{"origen":"modo_demo"}` y el rol efectivo, invalida la sesión y redirige a `entrada` (FR-021, FR-053);
  - sin sesión, `POST /cerrar-sesion` redirige a `entrada`.

### Implementación de la historia 2

- [X] T036 [P] [US2] Descargar los archivos `woff2` de Inter (regular, medium, semibold y bold) del repositorio oficial `rsms/inter` a `public/fonts/`, junto a `LICENSE-Inter.txt`. Declararlos con `@font-face` y definir la paleta de los diseños con nombres en español en el `@theme` de `resources/css/app.css` (research §6 y §14). Verificar el contraste AA de cada par texto y fondo (FR-054).
- [X] T037 [P] [US2] Copiar `docs/disenos/logos/uabc.png` y `docs/disenos/logos/fiad.png` a `public/images/logos/`.
- [X] T038 [P] [US2] Crear los íconos de Lucide como vistas en `resources/views/components/iconos/` (`inicio`, `calendario`, `personas`, `insignia`, `grafica`, `documento`, `usuario`, `salir`, `menu`, `cerrar`, `palomita`, `alerta`, `info` y `correo`), junto a `LICENSE-Lucide.txt`, y el componente `resources/views/components/icono.blade.php` según `contracts/componentes.md`.
- [X] T039 [P] [US2] Crear `resources/views/components/avatar.blade.php` según `contracts/componentes.md`: usa `User::iniciales()` y lleva `aria-hidden`.
- [X] T040 [P] [US2] Crear `resources/views/components/boton.blade.php` (variantes `principal`, `secundario` y `destructivo`, enlace o botón, deshabilitado, ancho completo, mínimo 44 px y foco visible) y `resources/views/components/estado-vacio.blade.php`, según `contracts/componentes.md` (FR-022, FR-028).
- [X] T041 [US2] Crear `config/menu.php` con la clave `opciones` vacía y un ejemplo comentado del formato (`texto`, `icono`, `ruta`, `roles` e `indicador`), y el componente de clase `app/View/Components/MenuLateral.php` con su vista `resources/views/components/menu-lateral.blade.php`. El componente filtra por rol, resalta la opción actual, muestra el indicador si existe, y en el pie pone el avatar, el nombre, la descripción del rol y el formulario "Cerrar sesión" (FR-016, FR-017).
- [X] T042 [US2] Crear `resources/views/components/layouts/app.blade.php`:
  - en escritorio, menú fijo a la izquierda;
  - en el celular, el encabezado de `M00` (botón de menú, logotipos, nombre y avatar) y el menú deslizable con Alpine, con fondo oscurecido, "X" y Escape; al abrir, el foco pasa a la primera opción del menú, y al cerrar vuelve al botón de menú (FR-014, FR-015, FR-055). No se usa ningún plugin de Alpine para el foco (sería una dependencia nueva).
- [X] T043 [P] [US2] Crear `resources/views/components/layouts/publico.blade.php`: logotipos, nombre del programa y contenido centrado, sin menú (FR-050, FR-053).
- [X] T044 [US2] Crear `app/Http/Controllers/InicioController.php` (raíz y página provisional por rol) y `resources/views/inicio/provisional.blade.php`, con el layout `app` y `<x-estado-vacio>` (FR-018).
- [X] T045 [P] [US2] Crear `app/Http/Controllers/EntradaController.php` y `resources/views/entrada/provisional.blade.php` ("El acceso aún no está disponible", con el layout público). La redirección al selector con el modo demo activo se agrega en T068.
- [X] T046 [US2] Crear la acción `app/Acciones/CerrarSesionDemo.php`, según `contracts/auditoria.md` ("Acciones de sesión del modo demo"): `ejecutar(User $usuario, Session $sesion)` registra `sesion.cerrada` con `RegistrarEnAuditoria` dentro de una transacción y después hace `Auth::logout()`, `invalidate()` y `regenerateToken()`. Con PHPDoc en español. Crear `app/Http/Controllers/CerrarSesionController.php`, que solo llama a esa acción y redirige a `entrada` (`contracts/rutas.md`; controlador delgado según la constitución).
- [X] T047 [US2] Definir en `routes/web.php` las rutas `raiz`, `entrada` (con `guest`), `administracion.inicio`, `staff.inicio` y `familias.inicio` (con `auth`, `->defaults('rol', '<rol>')` y `can:acceder-como-rol,rol`, porque `can` interpreta sus argumentos como parámetros de la ruta) y `cerrar-sesion` (con `auth`), según `contracts/rutas.md`. En `bootstrap/app.php`, configurar `redirectGuestsTo` hacia `entrada` y `redirectUsersTo` hacia el inicio del rol.
- [X] T048 [US2] Revisar en Chrome (escritorio y vista de 360 px) y en Safari de iOS que el layout de los tres roles coincide con `admin/M00_Encabezado-movil.png`, `admin/M03b_Menu-abierto.png`, `padres/MP04b_Menu-abierto.png`, `staff/MS01b_Menu-abierto.png` y `staff/S10_Mis-eventos-primera-vez.png`, incluidos los casos límite de nombre largo y sin apellido materno (FR-020, SC-004).
  - Resultado (2026-12-14): en Chrome, escritorio y 360 px, el layout y el menú de los tres roles coinciden con los diseños. Safari de iOS se revisa junto con la parte pendiente de T056.

**Punto de control**: las historias 1 y 2 funcionan; cada rol ve su layout y se niegan los accesos ajenos.

---

## Fase 5: Historia de usuario 3 - Componentes comunes de la interfaz (Prioridad: P2)

**Objetivo**: el resto de los componentes de `admin/14_*.png` y `M14_*.png`, listos para las funcionalidades siguientes.

**Prueba independiente**: la página `/desarrollo/componentes` en escritorio y en 360 px (quickstart, escenario 6).

### Pruebas de la historia 3

- [X] T049 [P] [US3] Escribir `tests/Feature/Interfaz/ComponentesTest.php`, renderizando los componentes con `Blade::render`. Verifica:
  - texto con `<script>` impreso escapado en todos los componentes (FR-029);
  - `<x-campo>` con error: `aria-invalid`, `aria-describedby` y el valor anterior conservado (FR-023, FR-057);
  - `<x-confirmacion>`: `role="dialog"`, `aria-modal`, `aria-labelledby`, token CSRF y `@method`, y botón rojo si es destructiva (FR-026);
  - `<x-etiqueta-estado>`: las cinco familias de color (FR-024);
  - `<x-avisos-breves>`: pinta el flash `aviso` con `aria-live="polite"` y el tipo correcto según `TipoAviso` (FR-025);
  - dos avisos en la misma página (prop `avisos` con dos elementos): se pintan los dos, cada uno como su propio elemento `role="status"` dentro del mismo contenedor de columna, sin superponerse (caso límite "Varios avisos breves seguidos");
  - pruebas del HTML de los comportamientos de JavaScript (constitución v1.4.0, "Pruebas y calidad"): cada aviso tiene `data-duracion="5000"` y la directiva de Alpine que lo quita al vencer, y el contenedor tiene las clases de posición arriba en el celular (US3, escenario 2); `<x-confirmacion>` tiene las directivas para cerrar con Escape y con un clic fuera, el botón "Cancelar" es `type="button"` y no envía el formulario, y tiene las clases de centrado en escritorio y desde abajo en el celular (US3, escenarios 3, 4 y 9; FR-027);
  - `/desarrollo/componentes`: 200 en local y 404 fuera de local (FR-030).

### Implementación de la historia 3

- [X] T050 [P] [US3] Crear `resources/views/components/campo.blade.php` según `contracts/componentes.md`: etiqueta asociada, `old()`, error junto al campo, `aria-invalid` y `aria-describedby`.
- [X] T051 [P] [US3] Crear `resources/views/components/etiqueta-estado.blade.php` con las cinco familias de color (`verde`, `ambar`, `rojo`, `azul` y `gris`) de la paleta.
- [X] T052 [P] [US3] Crear `resources/views/components/confirmacion.blade.php` con Alpine:
  - se abre con el evento `abrir-confirmacion`;
  - centrada en escritorio y desde abajo en el celular, con la acción arriba y "Cancelar" debajo;
  - Escape, "Cancelar" o un toque fuera la cierran sin enviar, y el foco vuelve al botón que la abrió;
  - el formulario lleva CSRF y `@method` (FR-026, FR-027, FR-055).
- [X] T053 [US3] Crear `resources/views/components/avisos-breves.blade.php` con Alpine: pinta el flash `aviso` (tipo según `TipoAviso`) y la lista opcional `avisos`, y escucha el evento `aviso`; cada aviso lleva `role="status"` y `data-duracion="5000"`; los avisos se apilan arriba en el celular y se quitan a los 5 segundos, con `aria-live="polite"` y sin tomar el foco (FR-025, FR-055). Incluirlo en `components/layouts/app.blade.php` y en `components/layouts/publico.blade.php`.
- [X] T054 [US3] Crear `routes/desarrollo.php` (cargado en `bootstrap/app.php` solo si `app()->environment('local')`), `app/Http/Controllers/Desarrollo/ComponentesController.php` y `resources/views/desarrollo/componentes.blade.php`, con todas las variantes de cada componente, incluidos avisos de los cuatro tipos que se disparan con botones y confirmaciones normal y destructiva (FR-030).
- [X] T055 [US3] Escribir `docs/manual-tecnico/interfaz.md`: la paleta con sus contrastes, las desviaciones justificadas de los diseños (contraste y pantallas sin diseño), cómo usar cada componente (con enlace a `contracts/componentes.md`) y cómo dejar un aviso breve desde el servidor.
- [ ] T056 [US3] Ejecutar el escenario 6 de `quickstart.md`: comparar con `admin/14_Avisos-y-confirmaciones.png` y `admin/M14_Avisos-y-confirmaciones.png`, y revisar el contraste y las áreas táctiles. Seguir la lista de "Verificación manual de comportamientos con JavaScript" de `quickstart.md` y anotar el resultado de cada paso (SC-004, SC-010).
  - [X] Chrome, escritorio y 360 px (2026-12-14): escenario 6 y pasos J1 a J8 correctos en `/desarrollo/componentes`.
  - [ ] Safari de iOS y lector de pantalla (J9, TalkBack o VoiceOver).

**Punto de control**: componentes completos y verificados.

---

## Fase 6: Historia de usuario 4 - Modo demo base (Prioridad: P2)

**Objetivo**: `demo:preparar`, el selector "Entrar como…" y el aviso "Modo demo", disponibles solo en local con la bandera activa.

**Prueba independiente**: quickstart, escenarios 7, 8, 9 y 13.

### Pruebas de la historia 4

- [X] T057 [P] [US4] Escribir `tests/Feature/Demo/ModoDemoDisponibilidadTest.php`. Para las combinaciones `production`+`true`, `local`+`false` y `testing`+`true` verifica lo siguiente. Mecanismo: en cada caso, antes de llamar a `$this->refreshApplication()`, fijar `APP_ENV` y `DEMO_ACTIVO` con `putenv()` y en `$_ENV` y `$_SERVER`, para que `DemoServiceProvider` decida al arrancar con esos valores; en `afterEach`, restaurar los valores de `phpunit.xml` y volver a arrancar la aplicación:
  - `/demo/entrar-como` da 404;
  - `demo:preparar` no aparece en `Artisan::all()`;
  - `<x-aviso-modo-demo>` no se pinta.

  Con `local`+`true` verifica lo contrario (FR-037, FR-043, SC-006).
- [X] T058 [P] [US4] Escribir `tests/Feature/Demo/EntrarComoTest.php` (con el modo demo activo):
  - el selector agrupa por rol y muestra un estado vacío sin usuarios;
  - `POST /demo/entrar-como` con un `user_id` válido inicia sesión, regenera el identificador de sesión, registra `sesion.iniciada` con `{"origen":"modo_demo"}` y redirige al inicio del rol (FR-040, FR-042);
  - un `user_id` inexistente vuelve con un aviso de error;
  - `/acceso` redirige al selector (FR-053);
  - el aviso "Modo demo" aparece en las pantallas con sesión (FR-041).
- [X] T059 [P] [US4] Escribir `tests/Feature/Demo/PrepararDemoTest.php`: `demo:preparar --force` deja exactamente 1 administradora, 4 staff y 20 padres, todos con correos de los dominios `example.com`, `example.org` o `example.net`; ejecuta los seeders de `config('demo.seeders')` en orden (con un seeder de prueba agregado al final); y sin `--force` pide confirmación (FR-038, FR-039).

### Implementación de la historia 4

- [X] T060 [P] [US4] Crear `database/seeders/Demo/DemoUsuariosSeeder.php` y agregarlo a `seeders` en `config/demo.php`: con `UserFactory` crea 1 administradora, 4 staff y 20 padres, con los datos de `User.nombre`, `User.apellido_paterno`, `User.apellido_materno` y `User.rol` de `data-model.md` y una contraseña aleatoria (FR-039).
- [X] T061 [US4] Crear `app/Demo/Comandos/PrepararDemo.php` (`demo:preparar`), según `contracts/modo-demo-y-comandos.md`: confirmación o `--force`, `migrate:fresh --force`, los seeders de `config('demo.seeders')` en orden, la tabla de usuarios creados y el código de salida.
- [X] T062 [P] [US4] Crear `app/Http/Requests/Demo/EntrarComoRequest.php`: `user_id` obligatorio, entero y existente en `users`.
- [X] T063 [US4] Crear la acción `app/Acciones/IniciarSesionDemo.php`, según `contracts/auditoria.md` ("Acciones de sesión del modo demo"): `ejecutar(User $usuario, Session $sesion)` hace `Auth::login` y `RegistrarEnAuditoria('sesion.iniciada', …)` en una sola transacción, seguida de `$sesion->regenerate()`. Con PHPDoc en español. Crear `app/Http/Controllers/Demo/EntrarComoController.php` (`mostrar` y `entrar`), según `contracts/rutas.md`: `entrar` recibe `EntrarComoRequest`, solo llama a la acción y redirige al inicio del rol (controlador delgado según la constitución).
- [X] T064 [P] [US4] Crear `resources/views/demo/entrar-como.blade.php` con el layout público: usuarios agrupados por rol, cada uno con un formulario con CSRF y `user_id` oculto, y un estado vacío que indica ejecutar `demo:preparar`. Sin datos de menores.
- [X] T065 [US4] Crear `routes/demo.php` (`demo.selector` y `demo.entrar`) y `app/Providers/DemoServiceProvider.php`, registrado en `bootstrap/providers.php`. Solo si `ModoDemo::estaActivo()`, el proveedor carga las rutas y registra el comando (research §12).
- [X] T066 [P] [US4] Crear `resources/views/components/aviso-modo-demo.blade.php` (franja "Modo demo" con un enlace "Entrar como…" a `demo.selector`; no pinta nada si el modo demo está inactivo) e incluirlo en `components/layouts/app.blade.php` y en `components/layouts/publico.blade.php` (FR-041).
- [X] T067 [US4] Escribir `docs/manual-tecnico/modo-demo.md`: cómo activarlo, `demo:preparar`, cómo agregar un seeder a `config/demo.php`, el selector, el aviso para la 002 y las garantías fuera de local.
- [X] T068 [US4] Actualizar `app/Http/Controllers/EntradaController.php` para que redirija a `demo.selector` cuando `ModoDemo::estaActivo()` (FR-053).
- [X] T069 [US4] Ejecutar los escenarios 7, 8, 9 y 13 de `quickstart.md`. En los escenarios 7 y 8, medir con cronómetro el tiempo desde ejecutar `demo:preparar` hasta haber entrado con un usuario de cada rol, y anotarlo en `docs/manual-tecnico/modo-demo.md` (debe ser menos de 2 minutos, SC-005). El escenario 9 se hace con celulares reales, y se anota en la sección "Resultado de la prueba en celulares reales" de `docs/manual-tecnico/instalacion.md` qué opción de red funcionó.
  - [X] Escenario 7 (2026-12-14): `demo:preparar --force` deja 1 administradora, 4 staff y 20 padres con correos `example.*`; el comando tarda 6.1 s.
  - [X] Escenario 8 (2026-12-14): "Entrar" lleva a cada rol a su inicio, con el menú y el aviso "Modo demo"; la comparación visual en Chrome coincide con los diseños. Cronómetro de SC-005: `demo:preparar` y la entrada con los tres roles en menos de 2 minutos.
  - [ ] Escenario 9: celulares reales (sigue pendiente; se registra en T083).
  - [X] Escenario 13 (2026-12-14): con `DEMO_ACTIVO=false` el comando no existe, el selector da 404 y `/acceso` muestra "El acceso aún no está disponible".

**Punto de control**: el modo demo funciona en local y no existe fuera de él.

---

## Fase 7: Historia de usuario 5 - Registro de auditoría para todas las funcionalidades (Prioridad: P2)

**Objetivo**: comprobar y documentar el servicio de auditoría creado en la fase 2 (T021 a T025) para que lo usen las funcionalidades 002 a 016.

**Prueba independiente**: las pruebas automáticas de esta fase (SC-007).

### Pruebas de la historia 5

- [X] T070 [P] [US5] Escribir `tests/Feature/Auditoria/RegistrarEnAuditoriaTest.php`:
  - guarda usuario, rol efectivo, acción, entidad e identificador, campos, IP y fecha (FR-031);
  - sin usuario guarda `user_id` y `rol_efectivo` nulos;
  - un modelo de prueba con un cast `encrypted` (en `tests/Fixtures/ModeloConCifrado.php`, con una tabla creada en la prueba) guarda solo el nombre del campo cifrado (FR-034);
  - `update` y `delete` sobre un registro lanzan `RegistroAuditoriaInmutable` (FR-035);
  - una acción con un formato inválido lanza `InvalidArgumentException`.
- [X] T071 [P] [US5] Escribir `tests/Feature/Auditoria/AtomicidadTest.php`:
  - forzar una falla al guardar el registro (con un listener `RegistroAuditoria::creating` que lanza una excepción);
  - una operación de prueba dentro de `DB::transaction` que modifica un `User` y audita: se revierte el cambio al `User` y se lanza `AuditoriaNoRegistrada`;
  - con una ruta de prueba registrada en el test, la respuesta es `back()` con el aviso de error genérico de `contracts/rutas.md`, sin detalles (FR-032).

### Implementación de la historia 5

- [X] T072 [US5] Escribir `docs/manual-tecnico/auditoria.md`: cómo llamar a `RegistrarEnAuditoria` dentro de la misma transacción (con un ejemplo), el formato de las acciones, el manejo de los campos cifrados, el rol efectivo y la extensión de la 003, y el catálogo de acciones con `sesion.iniciada` y `sesion.cerrada`, que reemplazará la 002 (FR-036).
- [X] T073 [US5] Revisar que ninguna parte de `app/` escribe datos personales en `storage/logs` (buscar `Log::` y `logger(`) y que `AuditoriaNoRegistrada` no expone detalles (FR-048).

**Punto de control**: la auditoría queda probada y documentada para las demás funcionalidades.

---

## Fase 8: Historia de usuario 6 - Páginas de error propias (Prioridad: P2)

**Objetivo**: páginas 403, 404, 419 y 500 en español, con el layout que corresponde y sin detalles internos.

**Prueba independiente**: quickstart, escenarios 10 y 12, y las pruebas automáticas de esta fase (SC-009).

### Pruebas de la historia 6

- [X] T074 [P] [US6] Escribir `tests/Feature/Errores/PaginasDeErrorTest.php`, con rutas de prueba registradas en el test que llaman a `abort(403)`, `abort(419)` y lanzan una `RuntimeException` con un mensaje secreto. Verifica:
  - la 403 con sesión: menú del rol y enlace a su inicio;
  - la 404 de una URL inexistente, con sesión (menú) y sin sesión (sin menú);
  - la 419: sin menú y con el enlace "Vuelve a entrar" a `entrada`;
  - la 500 con `app.debug=false`: sin menú, en español, y sin el mensaje secreto ni rutas de archivos (FR-049 a FR-052).

### Implementación de la historia 6

- [X] T075 [P] [US6] Crear `resources/views/errors/403.blade.php` y `resources/views/errors/404.blade.php`: layout `app` si hay usuario y `publico` si no; texto en español; `<x-estado-vacio>` con un enlace al inicio del rol o a `entrada`. Nunca imprimen `$exception->getMessage()`.
- [X] T076 [P] [US6] Crear `resources/views/errors/419.blade.php` y `resources/views/errors/500.blade.php` con el layout `publico` y textos en español. La 500 no llama a `auth()` ni consulta la base de datos (FR-050).
- [X] T077 [US6] Agregar `Route::fallback()` al final de `routes/web.php`, que responde con `abort(404)` dentro del grupo `web` (research §11).

**Punto de control**: todos los errores muestran su página propia.

---

## Fase 9: Historia de usuario 7 - Documentación y piezas disponibles (Prioridad: P3)

**Objetivo**: manuales con índice y la tabla "Piezas ya disponibles" para el otro desarrollador.

**Prueba independiente**: quickstart, escenario 14.

- [X] T078 [P] [US7] Escribir `docs/manual-tecnico/indice.md` (con enlaces a todas las secciones) y `docs/manual-tecnico/arquitectura.md` (layout, menú, roles y Gate, auditoría, modo demo, páginas de error, entrada provisional y lo que reemplazan la 002, la 005, la 007 y la 015) (FR-044, FR-045).
- [X] T079 [P] [US7] Escribir `docs/manual-tecnico/dependencias.md`: paquetes de Composer y npm con su motivo, la imagen `nginx:alpine` de desarrollo (excepción justificada), Inter (OFL, `public/fonts/LICENSE-Inter.txt`) y Lucide (ISC y MIT, `resources/views/components/iconos/LICENSE-Lucide.txt`), y `shivammathur/setup-php` en la integración continua.
- [X] T080 [P] [US7] Escribir `docs/manual-usuario/indice.md`, `docs/manual-usuario/comunes.md` (menú, avisos breves, confirmaciones y modo demo), `docs/manual-usuario/administradora.md`, `docs/manual-usuario/staff.md` y `docs/manual-usuario/padres.md` (por ahora, cómo entrar y la página provisional de cada rol) (FR-046).
- [X] T081 [US7] Actualizar la tabla "Piezas ya disponibles" de `CLAUDE.md` con cada pieza de la 001 y su ruta: enum `Rol`, Gate `acceder-como-rol`, `RegistrarEnAuditoria` y sus excepciones, `ModoDemo`, `config/menu.php`, `config/demo.php`, `demo:preparar`, los layouts y cada componente Blade, las páginas de error y las rutas provisionales. Tocar solo esa tabla y no el bloque de Boost (FR-047).

**Punto de control**: el otro desarrollador puede usar las piezas sin preguntar (SC-008).

---

## Fase 10: Cierre y verificaciones transversales

- [X] T082 Ejecutar `sail pest`, `sail pint --test` y `sail php vendor/bin/phpstan analyse` y corregir todo lo que falle (SC-003).
- [ ] T083 Ejecutar todos los escenarios de `quickstart.md`, incluido el 15 (`git diff main -- CLAUDE.md .claude .specify specs docs`: solo cambios esperados).
  - [X] Automáticos o desde la terminal (2026-12-14): 3 (125 pruebas, Pint y Larastan), 7, 8 sin navegador, 10 (staff recibe 403 con su menú y enlace a `/staff`), 11 (`sesion.iniciada` y `sesion.cerrada` con `origen: modo_demo` y rol `staff`), 12 (404 con menú solo con sesión), 13, 14 y 15 (`.claude` y `.specify` sin cambios contra `main`; en `CLAUDE.md` solo la tabla; en `specs` y `docs`, solo los manuales y los ajustes anotados).
  - [X] Con navegador (2026-12-14): 6, 8 (comparación visual y cronómetro de SC-005) y J1 a J8 en Chrome.
  - [ ] Pendientes: 9 (celulares reales) y, de T056, Safari de iOS y J9 (lector de pantalla).
- [X] T084 Revisar la seguridad: ningún `{!! !!}` con datos de usuario (`grep -rn '{!!' resources/views`), `.env` y `docker/certs/` fuera de git (`git status --ignored`), y `APP_DEBUG` solo en local.
  - Resultado (2026-12-14): ningún `{!!` ni `x-html` en `resources/views`; `.env` y `docker/certs/` ignorados y fuera de git; `APP_DEBUG=true` solo en `.env.example` (local). El selector del demo envía `user_id` por POST con CSRF, nunca en la URL.
- [ ] T085 Medir SC-001: Rafael, el otro desarrollador, que no participó en la configuración, sigue solo `docs/manual-tecnico/instalacion.md` en su máquina hasta abrir `https://localhost` y ejecutar las tres verificaciones. Anota el tiempo total (debe ser menos de 60 minutos) y cada paso confuso o faltante; el manual se corrige con sus notas y el tiempo se anota en `docs/manual-tecnico/instalacion.md`.
- [X] T086 Actualizar la rama con `main`, volver a correr las tres verificaciones y abrir el pull request hacia `main` (con commits a mano, en formato `tipo: descripción`).
  - Resultado (2026-12-14): la parte 1 entró a `main` con el #4. La rama se actualizó con `main` sin cambios de contenido, las tres verificaciones pasan y el PR de la parte 2 es el #5 (flujo `calidad` en éxito). Sin integrar.

---

## Dependencias y orden de ejecución

### Dependencias entre fases

- **Fase 1 (Preparación)**: no depende de nada. T002 → T003 → T004 → T005 → T006 → T007 en secuencia. Después, T008 a T015 (T010, T011, T012 y T014 en paralelo después de T009).
- **Fase 2 (Base común)**: depende de la fase 1 y bloquea todas las historias.
- **US1 (fase 3)**: depende de las fases 1 y 2.
- **US2 (fase 4)**: depende de la fase 2. T046 (acción `CerrarSesionDemo`) usa la auditoría de la fase 2.
- **US3 (fase 5)**: depende de US2 (layouts, `<x-boton>` y `<x-estado-vacio>`).
- **US4 (fase 6)**: depende de US2 (layouts y página del rol) y de la fase 2 (`ModoDemo` y auditoría). T068 modifica el controlador de T045.
- **US5 (fase 7)**: depende de la fase 2. Puede ir en paralelo con US3 y US4.
- **US6 (fase 8)**: depende de US2 (layouts y `<x-estado-vacio>`).
- **US7 (fase 9)**: depende de que las piezas que documenta estén terminadas.
- **Fase 10**: al final.

### Dentro de cada historia

- Las pruebas de la historia se escriben primero y deben fallar antes de implementar.
- Primero los componentes y vistas base, después los controladores y al final las rutas.
- Cada historia se valida en su punto de control antes de pasar a la siguiente.

### Oportunidades de paralelismo

- Fase 1: T010, T011, T012 y T014.
- Fase 2: T016, T020, T022, T026, T027 y T028 (T017 → T018 → T019 y T021 → T023 → T024 → T025 en secuencia).
- US2: las pruebas T033, T034 y T035, y los recursos T036 a T040 y T043.
- US3: T049 a T052.
- US4: las pruebas T057, T058 y T059, y T060, T062, T064 y T066.
- US5 y US6 se pueden repartir en paralelo después de US2.

---

## Ejemplo de paralelismo: historia 2

```bash
# Pruebas de la historia 2, en paralelo:
Tarea: "PaginasProvisionalesTest en tests/Feature/Acceso/PaginasProvisionalesTest.php"
Tarea: "LayoutYMenuTest en tests/Feature/Interfaz/LayoutYMenuTest.php"
Tarea: "EntradaYCerrarSesionTest en tests/Feature/Acceso/EntradaYCerrarSesionTest.php"

# Recursos y componentes base, en paralelo:
Tarea: "Fuentes y paleta en resources/css/app.css"
Tarea: "Logotipos en public/images/logos/"
Tarea: "Íconos en resources/views/components/iconos/"
Tarea: "Avatar, botón y estado vacío en resources/views/components/"
```

---

## Estrategia de implementación

### Primero el MVP (historias 1 y 2)

1. Fases 1 y 2.
2. US1: entorno, calidad e integración continua. Esto **destraba a la 002** (otro desarrollador), que puede empezar sobre la rama ya integrada.
3. US2: layout y menú por rol.
4. **Parar y validar**: quickstart, escenarios 1 a 5, 8 y 10.

### Entrega incremental

1. Preparación y base común → fundamento listo.
2. US1 → se puede abrir un pull request temprano si la 002 necesita la base.
3. US2 → US3 → US4 → US5 → US6 → US7, validando cada punto de control.

### Notas

- [P] = archivos distintos y sin dependencias pendientes.
- Los commits los hace el desarrollador a mano, con el formato `tipo: descripción en español` y solo con los archivos de la tarea o del grupo de tareas. El hook de Spec Kit sigue desactivado.
- Si durante la implementación aparece un caso que la especificación no cubre, se detiene el trabajo y se actualiza la especificación (constitución, principio III).
