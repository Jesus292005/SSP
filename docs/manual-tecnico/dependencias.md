# Dependencias

La constitución prohíbe agregar dependencias o cambiar el stack sin una enmienda. Esta es la lista completa y el motivo de cada una.

## Composer (PHP)

| Paquete | Tipo | Motivo |
|---|---|---|
| `laravel/framework` 13 | producción | El framework. |
| `laravel/tinker` | producción | Consola para revisar datos en desarrollo (viene con Laravel). |
| `laravel/fortify` 1.45 | producción | 002: inicio de sesión con límite de intentos, solicitud del enlace de recuperación y "Revisa tu correo". Se usa solo en parte y sin sus rutas (ver [arquitectura](arquitectura.md#fortify-solo-en-parte)). Figura en la tabla del stack de la constitución. Trae como dependencias `pragmarx/google2fa`, `bacon/bacon-qr-code` y las bibliotecas de WebAuthn (`web-auth/*`, `spomky-labs/*`), que solo usan funciones de Fortify que el sistema no activa (doble factor y llaves de acceso). |
| `laravel/socialite` 5.33 | producción | 004: "Continuar con Google". Figura en la tabla del stack de la constitución. Trae como dependencias `firebase/php-jwt`, `phpseclib/phpseclib` y `league/oauth1-client`; el sistema solo usa el proveedor de Google con OAuth 2. |
| `fakerphp/faker` | desarrollo | Datos simulados en *factories* y en el modo demo (`es_ES`). |
| `larastan/larastan` | desarrollo | Análisis estático (nivel 6). |
| `laravel/boost` | desarrollo | Servidor MCP para Claude Code: documentación de las versiones instaladas, esquema de la base y registros. |
| `laravel/pail` | desarrollo | Ver los registros desde la terminal (viene con Laravel). |
| `laravel/pao` | desarrollo | Salida de las herramientas de pruebas pensada para agentes (la instala Boost). |
| `laravel/pint` | desarrollo | Formato del código (preset `laravel`). |
| `laravel/sail` | desarrollo | Entorno de Docker. |
| `mockery/mockery` | desarrollo | Dobles de prueba (viene con Laravel). |
| `nunomaduro/collision` | desarrollo | Errores legibles en consola (viene con Laravel). |
| `pestphp/pest` y `pestphp/pest-plugin-laravel` | desarrollo | Pruebas. |
| `phpunit/phpunit` | desarrollo | Base de Pest. |

## npm (frontend)

| Paquete | Tipo | Motivo |
|---|---|---|
| `alpinejs` | producción | Interacción en el navegador: menú móvil, avisos y confirmaciones. Sin plugins. |
| `tailwindcss` y `@tailwindcss/vite` | desarrollo | Estilos. |
| `vite` y `laravel-vite-plugin` | desarrollo | Compilación de CSS y JS. |
| `concurrently` | desarrollo | `composer run dev` (viene con Laravel). |

## Docker (solo desarrollo)

| Imagen | Motivo |
|---|---|
| `sail-8.5/app` | PHP 8.5 de Sail (`compose.yaml`, runtime 8.5). |
| `mysql:8.4` | Base de datos. |
| `axllent/mailpit` | Correo local (`http://localhost:8025`). |
| `nginx:alpine` | **Excepción justificada**: termina el HTTPS local con los certificados de mkcert (`docker/nginx/https.conf`), para probar en `https://localhost` y desde un celular. No forma parte de producción. |

## Integración continua

`.github/workflows/calidad.yml` usa `actions/checkout`, `shivammathur/setup-php` (PHP 8.5 con las extensiones necesarias) y un servicio `mysql:8.4` para las pruebas.

## Recursos de terceros incluidos en el repositorio

| Recurso | Licencia | Archivo de licencia |
|---|---|---|
| Fuente Inter 4.1 (`public/fonts/Inter-*.woff2`) | SIL Open Font License 1.1 | `public/fonts/LICENSE-Inter.txt` |
| Íconos de Lucide (`resources/views/components/iconos/*.blade.php`) | ISC (y MIT en los derivados de Feather) | `resources/views/components/iconos/LICENSE-Lucide.txt` |
| Logotipos de la UABC y la FIAD (`public/images/logos/`) | Uso institucional del programa | — |

Todo se sirve desde el propio sistema: ninguna página carga fuentes, íconos ni scripts de otros dominios.
