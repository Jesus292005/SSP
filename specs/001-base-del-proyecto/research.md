# Investigación (fase 0): Base del proyecto

**Funcionalidad**: `001-base-del-proyecto` · **Fecha**: 2026-12-14 · **Plan**: [plan.md](plan.md)

El stack y sus versiones los fija la constitución (v1.4.0); aquí no se comparan alternativas a esas piezas. Solo se deciden cómo se instalan, cómo se combinan y los detalles que la especificación deja al plan.

Fuentes: documentación oficial de Laravel 13 ([Sail](https://laravel.com/docs/13.x/sail), [Boost](https://laravel.com/docs/13.x/boost), [Instalación](https://laravel.com/docs/13.x/installation) y [Errores](https://laravel.com/docs/13.x/errors)), y pruebas hechas en esta máquina el 2026-12-14: Docker 29.10.1 instalado; sin PHP, Composer ni mkcert en WSL; en Docker Hub existen `laravelsail/php84-composer:latest` y `composer:2`, y **no** existe `laravelsail/php85-composer`.

---

## 1. Crear el proyecto sin PHP local y sin pisar archivos existentes

- **Decisión**:
  1. Crear el proyecto en una carpeta temporal fuera del repositorio (`mktemp -d`) con un contenedor de un solo uso, `laravelsail/php84-composer:latest`, ejecutado con el usuario y el grupo del desarrollador (`-u "$(id -u):$(id -g)"`) para que los archivos no queden a nombre de `root`:
     `composer create-project laravel/laravel:^13.0 app`.
  2. Dentro del mismo contenedor de un solo uso: `composer require laravel/sail --dev` y `php artisan sail:install --with=mysql,mailpit`.
  3. Copiar a la raíz del repositorio con `rsync -a --ignore-existing`, excluyendo de forma explícita `CLAUDE.md`, `.claude/`, `.specify/`, `specs/`, `docs/` y `.git/`. Después, `git status` y `git diff` deben mostrar que esas rutas no cambiaron.
  4. Combinar `.gitignore`: se toma el de Laravel y se le agrega la línea `*:Zone.Identifier` (y las de los certificados locales, punto 4). Antes de hacer commit se comprueba que la línea `*:Zone.Identifier` sigue ahí.
  5. A partir de aquí, todo se ejecuta con `./vendor/bin/sail` (Composer, Artisan, npm, Pest, Pint y Larastan).
- **Justificación**: no existe la imagen `php85-composer`. La de PHP 8.4 basta para resolver dependencias y generar el esqueleto. El runtime real es PHP 8.5 (el predeterminado de Sail 13). Con `--ignore-existing` y las exclusiones, ninguna versión de Laravel puede sobrescribir los archivos del proyecto.
- **Verificación obligatoria**: con Sail levantado, `sail php -v` debe mostrar 8.5, y `sail composer install` y `sail composer validate` deben terminar sin errores. Si algún paquete exige otra versión, se corrige con `sail composer update` dentro del runtime 8.5, nunca con la imagen de 8.4.
- **Alternativas consideradas**: el script de `laravel.build` (crea el proyecto en una carpeta nueva y no permite controlar la copia a un repositorio existente) y la imagen `composer:2` (su versión de PHP no está fijada y puede cambiar).

## 2. Servicios de Sail y versiones

- **Decisión**: `compose.yaml` con `laravel.test` sobre el runtime `vendor/laravel/sail/runtimes/8.5`, `mysql` con la imagen `mysql:8.4` y `mailpit`. Si `sail:install` publica otra etiqueta de MySQL, se fija a `mysql:8.4` a mano.
- **Justificación**: son las versiones de la constitución. Sail crea además una base `testing` en el mismo servidor MySQL, que usan las pruebas (FR-006).
- **Detalles**: `APP_PORT` y `FORWARD_DB_PORT` se documentan en `.env.example` por si el puerto 80 o el 3306 están ocupados en Windows. Mailpit queda en `http://localhost:8025` y SMTP `mailpit:1025` (FR-003: ningún correo sale a internet).

## 3. Laravel Boost a través de Sail

- **Decisión**:
  1. `sail composer require laravel/boost --dev`.
  2. `sail artisan boost:install` (es interactivo; lo ejecuta un desarrollador y elige Claude Code).
  3. Registro del servidor MCP en `.mcp.json`, en la raíz, con el comando `./vendor/bin/sail` y los argumentos `["artisan", "boost:mcp"]`, bajo la clave `laravel-boost`. Si `boost:install` lo registra con `php`, se corrige a mano. El archivo se sube al repositorio para que los dos desarrolladores lo tengan.
  4. `boost.json` también se sube al repositorio.
- **Justificación**: la documentación de Boost solo muestra `php artisan boost:mcp`, que no funciona en esta máquina sin PHP. `vendor/bin/sail` detecta que no hay una terminal y ejecuta `docker compose exec -T`, como necesita un servidor MCP por stdio. La documentación indica que Boost solo reescribe el bloque `<laravel-boost-guidelines>` de un `CLAUDE.md` existente y conserva el resto.
- **Controles**: después de `boost:install`, se revisa con `git diff` que en `CLAUDE.md` solo cambió el bloque de Boost y que en `.claude/` no se modificó ni se borró ningún archivo existente (pueden aparecer archivos nuevos de Boost). Requisito: Sail debe estar levantado para que el servidor responda.
- **Alternativas consideradas**: `claude mcp add -s local …` (queda solo en la máquina de quien lo ejecuta; no sirve para el equipo).

## 4. HTTPS local con mkcert

- **Decisión**:
  - mkcert se instala **en Windows** (no en WSL), porque los navegadores de escritorio que se usan están en Windows y confían en el almacén de Windows. Ahí se genera un certificado para `localhost`, `127.0.0.1` y la IP de la red local de la máquina. Los archivos se copian a `docker/certs/` (ignorado por git).
  - Se agrega a `compose.yaml` un servicio `https` con la imagen oficial `nginx:alpine`. Termina TLS en el puerto 443 y reenvía a `laravel.test:80` con las cabeceras `X-Forwarded-*`. Su configuración vive en `docker/nginx/https.conf`.
  - Laravel confía en el proxy mediante `trustProxies`, controlado por la variable `TRUSTED_PROXIES`: vacía por defecto y `*` solo en el `.env.example` de local.
  - Celulares: se instala el certificado raíz de mkcert en Android y en iPhone (pasos en el manual técnico), y se entra por `https://<IP-local-de-Windows>`. Para los celulares se usan los assets compilados (`sail npm run build`).
  - **Acceso desde la red local (WSL2)**: un celular no llega directamente a un servicio que corre *dentro* de WSL2, porque WSL2 tiene su propia red virtual (NAT). En esta máquina Sail corre en **Docker Desktop** (`docker info` → `Docker Desktop`), y Docker Desktop publica los puertos de los contenedores en Windows. Por eso la opción recomendada es:
    1. **Recomendada: abrir el puerto 443 en el firewall de Windows**, solo para redes privadas. No hace falta cambiar la red de WSL.
    2. **Si el celular no conecta** (por ejemplo, porque Docker corre como motor nativo dentro de WSL y no con Docker Desktop): activar el modo de red *mirrored* de WSL en `%UserProfile%\.wslconfig` y permitir el puerto en el firewall de Hyper-V.
    3. **Último recurso**: redirigir el puerto desde Windows con `netsh interface portproxy` hacia la IP de WSL. No se recomienda, porque esa IP cambia en cada reinicio.

    Los pasos de las tres opciones quedan en `docs/manual-tecnico/instalacion.md` ("Probar desde un celular"), y el escenario 9 de quickstart confirma cuál funcionó.
  - Vite en desarrollo: si existen los certificados, `vite.config.js` los usa para servir HMR por HTTPS y evitar el bloqueo por contenido mixto.
- **Justificación**: la constitución exige HTTPS con mkcert para probar la cámara y los celulares, y la documentación de Sail no trae HTTPS. El servidor de PHP del runtime no termina TLS, así que hace falta un proxy delante. Nginx es una imagen de Docker solo para desarrollo, no un paquete de Composer o npm ni una pieza del stack de la aplicación. Queda registrado en el manual técnico y en "Complejidad".
- **Alternativas consideradas**: `sail share` (expone el sistema a internet por un túnel público: inaceptable con datos de menores, aunque sean simulados) y Caddy (equivalente, pero nginx es más conocido para el mantenimiento).

## 5. Calidad: Pest, Pint, Larastan y GitHub Actions

- **Decisión**:
  - **Pest**: `pestphp/pest` y `pestphp/pest-plugin-laravel` (dev), en lugar de PHPUnit directo. `phpunit.xml` apunta a MySQL, base `testing` (FR-006). Se agregan pruebas de arquitectura con `arch()` de Pest (sin dependencias extra): sin `dd`/`dump`/`ray`, una sola acción pública en `app/Acciones` y enums en `app/Enums`.
  - **Pint**: viene con Laravel. Preset `laravel` en `pint.json`.
  - **Larastan**: `larastan/larastan` (dev), con `phpstan.neon` en el nivel 6, sin *baseline* y analizando `app/`, `config/`, `database/` y `routes/`.
  - **GitHub Actions**: `.github/workflows/calidad.yml` en `pull_request` hacia `main` (y `push` a `main`). Un servicio `mysql:8.4`, PHP 8.5 con `shivammathur/setup-php` (es una acción de GitHub, no una dependencia de la aplicación), `composer install`, `npm ci && npm run build` (las vistas usan `@vite`), y luego `pest`, `pint --test` y `phpstan analyse`. El paso que falle deja el pull request en rojo (FR-005).
- **Justificación**: son las piezas de la constitución. El nivel 6 exige tipos en las firmas sin obligar a genéricos completos, adecuado para un equipo de dos.

## 6. Interfaz: Tailwind, Alpine, tipografía e íconos

- **Decisión**:
  - **Tailwind**: el que trae el esqueleto de Laravel 13 (plugin de Vite). La paleta de los diseños se declara una sola vez en `resources/css/app.css` (`@theme`) con nombres en español (`verde-fiad`, `verde-fiad-oscuro`, etc.). Los tonos se toman con cuentagotas de los PNG de `docs/disenos/`.
  - **Alpine**: paquete npm `alpinejs` (está en el stack). Se usa para el menú móvil, los avisos breves y las confirmaciones.
  - **Tipografía**: los diseños usan Inter. Se guardan los archivos `woff2` de Inter (licencia OFL) en `public/fonts/` y se declaran con `@font-face`. No se usa un CDN externo ni un paquete npm.
  - **Íconos**: SVG copiados del conjunto Lucide (licencia ISC; los derivados de Feather, con MIT), que coincide con el trazo de los diseños. Cada ícono es una vista en `resources/views/components/iconos/<nombre>.blade.php`, que el componente `<x-icono>` incluye. No es una dependencia.
  - **Licencias junto a los archivos**: `public/fonts/LICENSE-Inter.txt` (SIL OFL 1.1) y `resources/views/components/iconos/LICENSE-Lucide.txt` (ISC + MIT), copiadas sin cambios de los repositorios oficiales (`rsms/inter` y `lucide-icons/lucide`) el 2026-12-14. El manual técnico (`dependencias.md`) las menciona.
  - **Logotipos**: `docs/disenos/logos/uabc.png` y `fiad.png` se copian a `public/images/logos/`. Son públicos, no sensibles, y así se sirven sin pasar por Vite.
- **Justificación**: cumple el principio V (sin dependencias nuevas) y el VII (fidelidad a los diseños), y evita que el navegador pida recursos a terceros.
- **Alternativas consideradas**: fuentes de sistema (se alejan del diseño) y Google Fonts o Bunny Fonts (piden recursos a un tercero en cada visita).

## 7. Menú lateral declarado en un solo lugar

- **Decisión**: `config/menu.php` con una lista de opciones. Cada una tiene `texto`, `icono`, `ruta` (nombre de ruta), `roles` (valores del enum `Rol` como texto) e `indicador` opcional (clave de un proveedor de indicadores, para el punto verde de la 009). El componente de clase `MenuLateral` filtra por el rol del usuario y marca la opción actual con `request()->routeIs()`.
- **Justificación**: FR-017 y SC-008: una funcionalidad agrega su opción tocando solo ese archivo. Los roles van como texto para que `config:cache` funcione sin serializar enums.
- **Seguridad**: filtrar el menú es solo presentación. Cada ruta lleva su propia autorización (punto 9).

## 8. Registro de auditoría

- **Decisión**:
  - Tabla `registros_auditoria`, según `docs/modelo-de-datos.md`; modelo `RegistroAuditoria`, sin `updated_at`.
  - Escritura con la clase de acción `App\Acciones\RegistrarEnAuditoria` (es "el servicio de auditoría" de la especificación), con un único método público `ejecutar(...)`.
  - **Campos cifrados**: la acción lee los *casts* del modelo afectado. Si un campo tiene el cast `encrypted` (o `encrypted:*`), guarda solo su nombre (FR-034). Así no depende de una lista que haya que mantener a mano.
  - **Rol efectivo**: se obtiene con `User::rolEfectivo()`, que en la 001 devuelve el valor de `rol`. La 003 cambia solo ese método para devolver `suplente` cuando haya suplencia vigente, y las llamadas a la acción no cambian (FR-033).
  - **Solo inserciones** (FR-035): el modelo lanza `RegistroAuditoriaInmutable` en los eventos `updating` y `deleting`. No existe ninguna ruta, controlador ni acción que edite o borre. Una prueba verifica las dos cosas.
  - **Atomicidad** (aclaración 2026-12-14, FR-032): toda acción auditada llama a `RegistrarEnAuditoria` dentro de la misma transacción (`DB::transaction`). Si la inserción falla, la acción lanza `AuditoriaNoRegistrada`, la transacción se revierte y el manejador de excepciones responde con `back()` y un aviso breve de error genérico, sin detalles ni datos personales. Esta convención se documenta en el manual técnico para las funcionalidades siguientes.
  - **Nombres de acción**: `entidad.accion` en español. La 001 registra `sesion.iniciada` y `sesion.cerrada` con `campos = {"origen": "modo_demo"}`.
  - **`origen` como texto**: `origen` es un dato de contexto dentro de `campos` (JSON libre de cada acción), no un estado ni un catálogo del dominio. Por eso se guarda como texto (`modo_demo`) y no como enum. Si una funcionalidad necesita filtrar o validar orígenes, se propone convertirlo en enum en su especificación.
- **Justificación**: la constitución pide reglas de negocio en `app/Acciones` y prohíbe abstracciones innecesarias. Una acción con transacción cubre la atomicidad sin colas ni eventos.
- **Alternativas consideradas**: *triggers* de MySQL que bloqueen `UPDATE` y `DELETE`. Se descartan en la 001 porque con el registro binario activo exigen privilegios especiales al usuario de la base, lo que complica Sail y la integración continua. Además, la constitución pide el bloqueo "desde la aplicación".

## 9. Autorización de rutas y páginas provisionales

- **Decisión**: un Gate `acceder-como-rol` (en `AppServiceProvider`) que recibe un valor de `Rol` y compara con `User::rol`. Cada página provisional fija el parámetro `rol` con `->defaults('rol', '<rol>')` y usa el middleware `can:acceder-como-rol,rol` (el middleware `can` interpreta sus argumentos como parámetros de la ruta, no como texto; comprobado al implementar):
  - `GET /administracion` → `administracion.inicio`
  - `GET /staff` → `staff.inicio`
  - `GET /familias` → `familias.inicio`

  `GET /` redirige a la página del rol con sesión, o a la entrada (FR-053) sin ella.
- **Justificación**: la constitución pide una Policy o un Gate por ruta protegida. No hay un modelo de negocio al que colgar una Policy, así que el Gate es lo más simple. Cada ruta tiene pruebas de acceso denegado para los otros dos roles (FR-019).

## 10. Entrada sin sesión y cierre de sesión en la 001

- **Decisión**:
  - `GET /acceso` → `entrada`: con el modo demo activo redirige al selector; sin él, muestra la página provisional "El acceso aún no está disponible" con el layout público.
  - El middleware `auth` manda a los invitados a `entrada` (`redirectGuestsTo` en `bootstrap/app.php`).
  - `POST /cerrar-sesion` → `cerrar-sesion`: el controlador solo llama a la acción `App\Acciones\CerrarSesionDemo`, que registra `sesion.cerrada` en la auditoría con el mismo servicio (`origen: modo_demo`) y cierra la sesión (`Auth::logout`, `invalidate`, `regenerateToken`). Después, el controlador redirige a `entrada`. Ver la indicación del 2026-12-14 en la sección "Indicaciones del equipo" del plan.
  - La 002 reemplaza las dos rutas: `entrada` por la pantalla de iniciar sesión, y `cerrar-sesion` por el cierre real de Fortify (`logout`), que cambia el enlace del menú.

## 11. Páginas de error

- **Decisión**:
  - Vistas `resources/views/errors/403.blade.php`, `404`, `419` y `500`. La documentación indica que los genéricos `4xx` y `5xx` no cubren estos códigos, así que cada uno tiene su archivo.
  - La 403 y la 404 usan el layout con menú si hay usuario y el público si no. La 419 y la 500 usan siempre el público (FR-050), y la 500 no consulta la base de datos.
  - Se agrega `Route::fallback()` en `routes/web.php` para que las direcciones inexistentes pasen por el grupo `web` (sesión iniciada) y la 404 pueda mostrar el menú a quien tiene sesión.
  - Ajuste al implementar: `Route::fallback()` solo registra GET, y un POST a una dirección inexistente daba 405. Se usa `Route::any('{fallbackPlaceholder}')->fallback()` sin la verificación CSRF (`PreventRequestForgery`): la ruta solo responde 404 y no cambia datos, y con la verificación un POST sin token daba 419 en lugar de 404. Las demás rutas conservan la protección.
  - Las vistas nunca imprimen `$exception->getMessage()`, para que fuera de local no se cuele ningún detalle (FR-052).
  - `APP_DEBUG=true` solo en el `.env.example` de local; las pruebas de la 500 fuerzan `app.debug=false`.
- **Justificación**: es el mecanismo estándar de Laravel; el *fallback* resuelve el caso "404 con sesión" sin código adicional.

## 12. Modo demo

- **Decisión**:
  - `config/demo.php`: `activo => env('DEMO_ACTIVO', false)` y `seeders => [DemoUsuariosSeeder::class]`. Las funcionalidades siguientes agregan su seeder al final de esa lista (FR-038).
  - `App\Demo\ModoDemo::estaActivo()` devuelve `app()->environment('local') && config('demo.activo')`.
  - `App\Providers\DemoServiceProvider`, solo si está activo, carga `routes/demo.php` y registra el comando `demo:preparar`. El comando vive en `app/Demo/Comandos/` (fuera de `app/Console/Commands`, que Laravel descubre solo), así que fuera de local o con el modo demo apagado no existe (FR-037).
  - `demo:preparar` ejecuta `migrate:fresh --force` y después cada seeder de `config('demo.seeders')` en orden, e imprime una tabla con los usuarios creados.
  - `DemoUsuariosSeeder` crea 1 administradora, 4 staff y 20 padres (aclaración 2026-12-14) con *factories*, `APP_FAKER_LOCALE=es_ES` (FakerPHP no trae `es_MX`) y correos de dominios de ejemplo (`example.com`, `example.org` y `example.net`).
  - **Selector** `GET /demo/entrar-como`: usuarios agrupados por rol, sin datos de menores. La elección se envía con `POST /demo/entrar-como`, con `user_id` en el cuerpo y no en la URL. El Form Request valida que el usuario exista y el controlador solo llama a la acción `App\Acciones\IniciarSesionDemo`: dentro de una transacción ejecuta `Auth::login` y registra `sesion.iniciada` (`origen: modo_demo`), y después ejecuta `session()->regenerate()`. El controlador redirige a la página del rol (FR-042).
  - **Aviso "Modo demo"**: componente `<x-aviso-modo-demo />`. Se pinta solo si `ModoDemo::estaActivo()`; lo incluyen los dos layouts y la 002 lo pondrá en iniciar sesión.
  - **Página de componentes** (FR-030): `GET /desarrollo/componentes`, registrada solo en el entorno local, con o sin modo demo.
- **Justificación**: cumple la constitución ("sus rutas y comandos no existen") de forma comprobable con pruebas que cambian el entorno y la configuración.

## 13. Avisos breves y confirmaciones

- **Decisión**:
  - **Avisos**: el servidor deja `session()->flash('aviso', ['tipo' => TipoAviso::Exito->value, 'titulo' => …, 'texto' => …])`. Los tipos son el enum `App\Enums\TipoAviso` (`exito`, `error`, `advertencia` e `informativo`), como pide la constitución para los catálogos. En la sesión se guarda el valor de texto, y el componente lo convierte con `TipoAviso::from()`. El componente acepta además una lista opcional `avisos`, para pintar varios a la vez. El layout los pinta en un contenedor de Alpine con `aria-live="polite"` que los apila y los quita a los 5 segundos (aclaración confirmada). También aceptan un evento de navegador `aviso`, para uso futuro desde Alpine.
  - **Confirmaciones**: componente `<x-confirmacion>` que envuelve un formulario con CSRF. Abre un diálogo (`role="dialog"`, `aria-modal`), centrado en escritorio y desde abajo en el celular. Escape, "Cancelar" o un toque fuera lo cierran sin enviar, y el foco vuelve al botón que lo abrió (FR-027 y FR-055).
- **Justificación**: no requiere bibliotecas extra y funciona aunque la acción la resuelva el servidor con una redirección.

## 14. Accesibilidad (aclaración 2026-12-14)

- **Decisión**: los colores de `@theme` se eligen y se verifican con una calculadora de contraste (4.5:1 para texto normal y 3:1 para grande). Si un tono del diseño no alcanza, se oscurece lo mínimo y se anota en `docs/manual-tecnico/interfaz.md`. Foco visible con `focus-visible:` en todos los controles. Área táctil de al menos 44 × 44 px (`min-h-11 min-w-11`). Campos con `<label for>`, `aria-describedby` hacia el error y `aria-invalid`.
- **Verificación** (constitución v1.4.0, "Pruebas y calidad"): pruebas automáticas del HTML y los atributos de los componentes (ARIA, directivas de Alpine para Escape y clic fuera, `data-duracion` de los avisos), más la lista de pasos manual de quickstart ("Verificación manual de comportamientos con JavaScript"). No se usan pruebas con navegador.

## 15. Documentación

- **Decisión**:
  - `docs/manual-tecnico/`: `indice.md`, `instalacion.md`, `arquitectura.md`, `interfaz.md` (componentes, paleta y desviaciones), `auditoria.md` (convención y catálogo de acciones), `modo-demo.md`, `calidad.md` y `dependencias.md`.
  - `docs/manual-usuario/`: `indice.md`, `comunes.md` (menú, avisos y confirmaciones), `administradora.md`, `staff.md` y `padres.md`.
  - Al final se actualiza la tabla "Piezas ya disponibles" de `CLAUDE.md` (FR-047).
- **Justificación**: es la estructura que pide la constitución, con una sección por rol.

---

Todas las incógnitas del contexto técnico quedan resueltas. No hay `NEEDS CLARIFICATION` pendientes.
