# Plan de implementación: Base del proyecto

**Rama**: `001-base-del-proyecto` | **Fecha**: 2026-12-14 | **Especificación**: [spec.md](spec.md)

**Entrada**: especificación de `specs/001-base-del-proyecto/spec.md` (con las aclaraciones del 2026-12-14).

## Resumen

Crear el proyecto Laravel 13 dentro del repositorio existente sin tocar `CLAUDE.md`, `.claude/`, `.specify/`, `specs/` ni `docs/`. Todo corre con Sail (PHP 8.5, MySQL 8.4 y Mailpit), con HTTPS local (mkcert y un proxy nginx de desarrollo), Pest, Pint, Larastan, GitHub Actions y Laravel Boost con su servidor MCP a través de Sail.

Sobre esa base se construyen:
- el layout común con el menú lateral declarado en `config/menu.php`;
- los componentes Blade de los diseños;
- el enum `Rol` y las columnas de `users` que tocan a la 001;
- el registro de auditoría (tabla inmutable y la acción `RegistrarEnAuditoria`, atómica con la operación que audita);
- el modo demo (`demo:preparar`, selector "Entrar como…" y aviso "Modo demo"), que solo existe en local con la bandera activa;
- las páginas provisionales por rol, la entrada provisional, las páginas de error 403, 404, 419 y 500;
- los manuales y la tabla "Piezas ya disponibles".

## Indicaciones del equipo (2026-12-14)

1. **No sobrescribir** `CLAUDE.md`, `.claude/`, `.specify/`, `specs/` ni `docs/`. El proyecto se crea en una carpeta temporal y se copia con `rsync --ignore-existing` y exclusiones explícitas. El `.gitignore` de Laravel se combina con el nuestro y conserva `*:Zone.Identifier` (research §1).
2. **Sin PHP ni Composer locales**: la creación usa un contenedor de un solo uso (`laravelsail/php84-composer`, porque no existe la imagen de 8.5). Después, todo se ejecuta con `./vendor/bin/sail` sobre el runtime 8.5 (research §1 y §2).
3. **Boost**: se instala y se registra en `.mcp.json` con `./vendor/bin/sail artisan boost:mcp` (research §3).
4. **Stack**: el de la constitución, sin alternativas.
5. **Cierre de sesión en modo demo**: la 001 registra `sesion.cerrada` con el mismo servicio de auditoría. La 002 lo reemplaza con el cierre de sesión real (research §10, contracts/auditoria.md).

## Contexto técnico

**Lenguaje/versión**: PHP 8.5 (runtime de Sail `8.5`); JavaScript con Vite.

**Dependencias principales**: Laravel 13, Tailwind CSS (la versión del esqueleto de Laravel 13) y Alpine.js.
- Desarrollo: `laravel/sail`, `laravel/boost`, `pestphp/pest`, `pestphp/pest-plugin-laravel`, `larastan/larastan` y `laravel/pint`.
- Todas están en la constitución. Fortify, Socialite y las demás llegan con sus funcionalidades.

**Almacenamiento**: MySQL 8.4 (base `laravel` y base `testing` en el mismo contenedor). Sesiones en la base de datos, que es lo predeterminado del esqueleto; su configuración fina es de la 002.

**Pruebas**: Pest (*feature* y unitarias, más pruebas de arquitectura con `arch()`) contra MySQL; Pint (preset `laravel`); Larastan nivel 6.

**Plataforma objetivo**: navegadores Chrome (Android y escritorio) y Safari en iOS. Desarrollo en Windows con WSL2 y Docker Desktop.

**Tipo de proyecto**: aplicación web monolítica (Laravel con Blade); no hay API separada.

**Objetivos de rendimiento**: los de una aplicación interna pequeña. Las páginas de la 001 cargan en menos de 1 segundo en local, y `demo:preparar` termina en menos de 1 minuto (SC-005: menos de 2 minutos en total).

**Restricciones**:
- HTTPS en local para cámara y celulares.
- Sin procesos permanentes adicionales (sin Redis ni *workers*).
- Sin dependencias nuevas fuera de la constitución.
- Sin recursos de terceros en el navegador (fuentes e íconos locales).
- Ningún dato de menores en logs, URLs ni errores.

**Escala/alcance**: 25 usuarios de demostración en 3 roles. Unas 10 vistas y unos 12 componentes Blade.

## Revisión de la constitución (v1.4.0)

*Compuerta: se revisa antes de la fase 0 y otra vez después del diseño de la fase 1.*

| Principio o regla | Cómo lo cumple el plan | Estado |
|---|---|---|
| I. Protección de datos de menores | La 001 no guarda datos de menores. La auditoría omite los valores cifrados. Las URLs no llevan datos personales (`user_id` del selector va en el cuerpo). Las páginas de error y el aviso de auditoría no muestran detalles. El escenario demo es simulado, con correos `example.*`. | ✅ |
| II. Seguridad por defecto | Formularios con CSRF. Gate `acceder-como-rol` en cada ruta protegida, con pruebas de acceso denegado. Selector validado en el servidor. Modo demo solo en local y con bandera, con prueba automática. | ✅ |
| III. Especificación antes que código | `spec.md` aclarada; este plan; después `tasks.md`. | ✅ |
| IV. Código en español y simple | Nombres en español (`RegistrarEnAuditoria`, `ModoDemo`, `MenuLateral` y rutas `/administracion`, `/cerrar-sesion`). Lo de Laravel se queda en inglés. Sin capas extra. | ✅ |
| V. Laravel primero, dependencias mínimas | Solo paquetes de la constitución. Fuentes e íconos como archivos propios, sin paquetes. Nginx es una imagen de Docker solo de desarrollo (ver Complejidad). | ✅ (justificado) |
| VI. Pruebas obligatorias | Cada escenario de aceptación tiene una prueba (ver el resumen en quickstart). Los comportamientos de JavaScript se prueban por su HTML y atributos y se verifican a mano con la lista de quickstart (regla de "Pruebas y calidad", v1.4.0). Pest, Pint y Larastan en local y en integración continua. | ✅ |
| VII. Fiel a los diseños, primero el celular | Componentes y layout basados en `M00`, `M03b`, `MP04b`, `MS01b` y `14`/`M14`. Revisión en 360 px. Desviaciones (contraste y pantallas sin diseño) justificadas en la especificación y en `interfaz.md`. | ✅ |
| VIII. Documentación continua | Manual técnico y manual de usuario con índice; tabla "Piezas ya disponibles". | ✅ |
| Stack tecnológico | Las piezas y versiones de la tabla de la constitución. | ✅ |
| Convenciones | Tablas en plural español (`registros_auditoria`); `$table` y `$fillable` explícitos; enums `Rol` y `TipoAviso`; acciones en `app/Acciones` con un solo método público; controladores delgados (`EntrarComoController` y `CerrarSesionController` solo llaman a `IniciarSesionDemo` y `CerrarSesionDemo`). | ✅ |
| Seguridad: datos y transporte | HTTPS local con mkcert. `APP_DEBUG` solo en local. Escape `{{ }}` en todos los componentes. `.env` y certificados fuera de git. | ✅ |
| Modo demo | Comando y selector solo con `APP_ENV=local` y la bandera activa, con prueba automática. | ✅ |
| Auditoría | Los campos que pide la constitución; solo inserciones; campos cifrados sin valor. | ✅ |
| Git | Rama `001-base-del-proyecto`; commits a mano con `tipo: descripción`; sin coautoría de Claude (`.claude/settings.json`). | ✅ |

**Resultado antes de la fase 0**: pasa. **Resultado después de la fase 1**: pasa. El diseño no agregó dependencias ni capas; la única justificación es el proxy HTTPS de desarrollo.

## Estructura del proyecto

### Documentación (esta funcionalidad)

```text
specs/001-base-del-proyecto/
├── spec.md
├── plan.md               # este archivo
├── research.md           # fase 0
├── data-model.md         # fase 1
├── quickstart.md         # fase 1
├── contracts/            # fase 1
│   ├── rutas.md
│   ├── componentes.md
│   ├── auditoria.md
│   └── modo-demo-y-comandos.md
├── checklists/requirements.md
└── tasks.md              # fase 2 (/speckit-tasks)
```

### Código fuente (raíz del repositorio)

Solo se listan los archivos que la 001 crea o cambia; el resto es el esqueleto de Laravel 13.

```text
.github/workflows/calidad.yml          # Pest, Pint y Larastan en cada pull request
.mcp.json                              # laravel-boost → ./vendor/bin/sail artisan boost:mcp
boost.json
compose.yaml                           # laravel.test (8.5), mysql:8.4, mailpit, https (nginx)
docker/
├── nginx/https.conf                   # proxy TLS → laravel.test:80
└── certs/                             # certificados de mkcert (ignorados por git)
phpstan.neon                           # Larastan nivel 6
pint.json
phpunit.xml                            # MySQL, base testing
.gitignore                             # el de Laravel + *:Zone.Identifier + docker/certs/
.env.example                           # APP_ENV=local, DEMO_ACTIVO, TRUSTED_PROXIES, APP_FAKER_LOCALE=es_MX

app/
├── Acciones/
│   ├── RegistrarEnAuditoria.php
│   ├── IniciarSesionDemo.php           # login + auditoría (lo usa EntrarComoController)
│   └── CerrarSesionDemo.php            # auditoría + logout (lo usa CerrarSesionController)
├── Demo/
│   ├── ModoDemo.php
│   └── Comandos/PrepararDemo.php      # demo:preparar
├── Enums/
│   ├── Rol.php
│   └── TipoAviso.php
├── Excepciones/
│   ├── AuditoriaNoRegistrada.php
│   └── RegistroAuditoriaInmutable.php
├── Http/Controllers/
│   ├── InicioController.php           # raíz y páginas provisionales por rol
│   ├── EntradaController.php          # entrada provisional (FR-053)
│   ├── CerrarSesionController.php     # provisional, solo llama a CerrarSesionDemo; lo reemplaza la 002
│   ├── Demo/EntrarComoController.php
│   └── Desarrollo/ComponentesController.php
├── Http/Requests/Demo/EntrarComoRequest.php
├── Models/
│   ├── User.php                       # nombre, apellidos, rol, iniciales(), rolEfectivo()
│   └── RegistroAuditoria.php
├── Providers/
│   ├── AppServiceProvider.php         # Gate acceder-como-rol
│   └── DemoServiceProvider.php
└── View/Components/MenuLateral.php

bootstrap/app.php                      # trustProxies, redirectGuestsTo(entrada), render de AuditoriaNoRegistrada
config/
├── menu.php
└── demo.php

database/
├── factories/UserFactory.php          # estados administradora/staff/padre
├── migrations/
│   ├── 0001_01_01_000000_create_users_table.php   # ajustada: sin name, con nombre/apellidos/rol
│   └── 2026_12_15_000000_crear_registros_auditoria_table.php
└── seeders/Demo/DemoUsuariosSeeder.php

public/
├── fonts/inter-*.woff2 + LICENSE-Inter.txt   # licencia SIL OFL 1.1 junto a la fuente
└── images/logos/{uabc,fiad}.png       # copiados de docs/disenos/logos/

resources/
├── css/app.css                        # @theme con la paleta, @font-face de Inter
├── js/app.js                          # Alpine
└── views/
    ├── components/
    │   ├── layouts/{app,publico}.blade.php
    │   ├── menu-lateral.blade.php, avatar, icono, boton, campo, confirmacion,
    │   ├── etiqueta-estado, estado-vacio, avisos-breves, aviso-modo-demo
    │   └── iconos/*.blade.php + LICENSE-Lucide.txt   # un SVG por ícono; licencia ISC/MIT junto a ellos
    ├── inicio/provisional.blade.php
    ├── entrada/provisional.blade.php
    ├── demo/entrar-como.blade.php
    ├── desarrollo/componentes.blade.php
    └── errors/{403,404,419,500}.blade.php

routes/
├── web.php                            # raíz, entrada, inicios por rol, cerrar-sesion, fallback
├── demo.php                           # solo con ModoDemo::estaActivo()
└── desarrollo.php                     # solo en local

tests/
├── Feature/
│   ├── Acceso/PaginasProvisionalesTest.php
│   ├── Acceso/EntradaYCerrarSesionTest.php
│   ├── Auditoria/RegistrarEnAuditoriaTest.php
│   ├── Auditoria/AtomicidadTest.php
│   ├── Entorno/ConfiguracionDelRepositorioTest.php
│   ├── Demo/ModoDemoDisponibilidadTest.php
│   ├── Demo/EntrarComoTest.php
│   ├── Demo/PrepararDemoTest.php
│   ├── Errores/PaginasDeErrorTest.php
│   ├── Interfaz/LayoutYMenuTest.php
│   └── Interfaz/ComponentesTest.php
├── Unit/
│   ├── RolTest.php
│   ├── TipoAvisoTest.php
│   └── UserTest.php                   # iniciales, nombreCompleto
├── Fixtures/ModeloConCifrado.php      # modelo de prueba con un cast encrypted
└── ArquitecturaTest.php

docs/manual-tecnico/{indice,instalacion,arquitectura,interfaz,auditoria,modo-demo,calidad,dependencias}.md
docs/manual-usuario/{indice,comunes,administradora,staff,padres}.md
CLAUDE.md                              # solo el bloque de Boost (lo escribe Boost) y la tabla "Piezas ya disponibles"
```

**Decisión de estructura**: monolito Laravel en la raíz del repositorio, con la estructura estándar del framework y las carpetas propias que pide la constitución (`app/Acciones`, `app/Enums`). Lo exclusivo del modo demo se agrupa en `app/Demo` y `database/seeders/Demo` para que no se cargue fuera de local.

## Orden de trabajo sugerido (para `/speckit-tasks`)

1. **Arranque**: crear en la carpeta temporal, copiar con exclusiones, combinar `.gitignore`, ajustar `compose.yaml` (8.5, `mysql:8.4`), `sail up`, `sail composer install` y comprobar `php -v`. Primer commit `chore:`.
2. **Calidad**: Pest y su plugin, Larastan, `phpunit.xml` con MySQL, `pint.json`, `calidad.yml`. Prueba trivial en verde.
3. **Boost**: `boost:install`, `.mcp.json` con Sail, y revisión de `CLAUDE.md` y `.claude/` con `git diff`.
4. **HTTPS**: servicio nginx, certificados, `TRUSTED_PROXIES` y HTTPS en Vite.
5. **Datos**: enum `Rol`, ajuste de `users`, `UserFactory`, `registros_auditoria`, modelos y la acción de auditoría con sus pruebas.
6. **Interfaz**: paleta, fuentes, íconos, logotipos, componentes, layouts, menú y página de componentes.
7. **Rutas**: Gate, páginas provisionales, entrada, cerrar sesión y páginas de error, con sus pruebas.
8. **Modo demo**: `ModoDemo`, proveedor, comando, seeder, selector y aviso, con sus pruebas.
9. **Documentación**: manuales y tabla "Piezas ya disponibles". Validación completa con quickstart.

## Riesgos y cómo se controlan

| Riesgo | Control |
|---|---|
| Algún paso de instalación pisa archivos del proyecto. | `rsync --ignore-existing` con exclusiones, y `git diff` de las rutas protegidas antes de cada commit. |
| `boost:install` modifica `.claude/` o el resto de `CLAUDE.md`. | Revisión con `git diff` justo después. Se revierte todo lo que esté fuera del bloque de Boost o que no sea un archivo nuevo. |
| `composer.lock` resuelto con PHP 8.4 no sirve en 8.5. | `sail composer install` y, si hace falta, `sail composer update` dentro del runtime 8.5. |
| Los celulares no alcanzan los servicios. | Ver "Pruebas desde un celular (WSL2)" más abajo y `docs/manual-tecnico/instalacion.md`. |
| Choque con la 002 en `users`, el menú o el cierre de sesión. | Contratos publicados (`data-model.md` y `contracts/rutas.md`) y tabla "Piezas ya disponibles" antes del pull request. |

## Pruebas desde un celular (WSL2)

Un celular en la misma red no llega directamente a los servicios que corren **dentro** de WSL2: WSL2 usa una red virtual propia (NAT) que no se ve desde la red local. Las salidas son el modo de red *mirrored* de WSL (en `.wslconfig`) o redirigir el puerto desde Windows.

En esta máquina, Sail corre en **Docker Desktop** (verificado con `docker info`), que publica los puertos de los contenedores en Windows y no dentro de WSL. Por eso la opción recomendada es la más simple:

1. **Recomendada**: permitir el puerto 443 en el firewall de Windows solo para redes privadas, y entrar desde el celular a `https://<IP-local-de-Windows>`. No cambia la configuración de WSL.
2. **Si no conecta** (Docker como motor nativo dentro de WSL): modo *mirrored* en `%UserProfile%\.wslconfig` (`networkingMode=mirrored`), `wsl --shutdown` y una regla del firewall de Hyper-V para el puerto 443.
3. **Último recurso**: `netsh interface portproxy` hacia la IP de WSL (cambia en cada reinicio).

Los pasos exactos de las tres están en `docs/manual-tecnico/instalacion.md`, sección "Probar desde un celular". El escenario 9 de quickstart confirma en celulares reales cuál funcionó, y el manual se ajusta con el resultado.

## Seguimiento de la complejidad

| Elemento fuera de lo mínimo | Por qué hace falta | Alternativa más simple descartada porque… |
|---|---|---|
| Servicio `https` (imagen `nginx:alpine`) en `compose.yaml`, solo para desarrollo | La constitución exige HTTPS con mkcert para probar la cámara y los celulares, y el servidor de PHP de Sail no termina TLS. | `sail share` publica el sistema en internet por un túnel; servir solo por HTTP impide usar la cámara en los celulares. |
| Archivos de Inter (`woff2`) y SVG de Lucide copiados al repositorio | Fidelidad a los diseños sin pedir recursos a terceros ni agregar paquetes npm. | Las fuentes de sistema se alejan del diseño; un CDN filtra visitas a terceros; un paquete npm sería una dependencia nueva. |
