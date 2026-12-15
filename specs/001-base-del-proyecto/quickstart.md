# Guía de validación: Base del proyecto

**Funcionalidad**: `001-base-del-proyecto` · Detalles en [research.md](research.md), [data-model.md](data-model.md) y [contracts/](contracts/).

Esta guía sirve para comprobar, de principio a fin, que la 001 cumple la especificación. Los pasos de instalación definitivos viven en `docs/manual-tecnico/instalacion.md`; aquí solo se resumen.

## Requisitos previos

- Windows con WSL2 (red en modo *mirrored*) y Docker Desktop con la integración de WSL activa.
- mkcert instalado en **Windows**, con el certificado raíz instalado (`mkcert -install`).
- Git. No hace falta PHP ni Composer en la máquina.

## Puesta en marcha (máquina nueva)

```bash
git clone <repo> && cd SSP
cp .env.example .env                    # APP_ENV=local, DEMO_ACTIVO=true, TRUSTED_PROXIES=*
# Instalar las dependencias de Composer sin PHP local (una sola vez):
docker run --rm -u "$(id -u):$(id -g)" -v "$(pwd)":/var/www/html -w /var/www/html \
  laravelsail/php84-composer:latest composer install --ignore-platform-reqs
# Certificados: en Windows, mkcert localhost 127.0.0.1 <IP-local>, y copiar a docker/certs/
./vendor/bin/sail up -d
./vendor/bin/sail composer install      # vuelve a verificar las dependencias con PHP 8.5
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate
./vendor/bin/sail npm ci && ./vendor/bin/sail npm run build
```

## Escenarios de validación

| # | Qué se valida | Cómo | Resultado esperado | Requisitos |
|---|---|---|---|---|
| 1 | Entorno y HTTPS | Abrir `https://localhost` en Chrome de Windows. | Carga sin advertencia de certificado y redirige a la entrada. | FR-001, FR-002, SC-001 |
| 2 | Correo local | `sail artisan tinker` → `Mail::raw('prueba', fn($m) => $m->to('a@example.com'));` y abrir `http://localhost:8025`. | El correo aparece en Mailpit. | FR-003 |
| 3 | Calidad | `sail pest`, `sail pint --test` y `sail php vendor/bin/phpstan analyse`. | Las tres sin errores. | FR-004, FR-006, SC-003 |
| 4 | Integración continua | Abrir un pull request hacia `main`. | El flujo `calidad` corre las tres verificaciones. Con un error de formato introducido a propósito, falla. | FR-005, SC-002 |
| 5 | Boost | En Claude Code, `/mcp` muestra `laravel-boost` conectado. Pedirle que busque en la documentación "Laravel 13 Sail runtimes". | Responde con documentación de las versiones instaladas. | FR-007 |
| 6 | Componentes y accesibilidad | Abrir `https://localhost/desarrollo/componentes` en escritorio y en 360 px (herramientas de Chrome). Navegar con Tab, Enter y Escape. Revisar el contraste con las herramientas de Chrome. | Coincide con `admin/14_*.png` y `M14_*.png`. Foco visible, confirmaciones que se abren y cierran con el teclado, contraste AA y áreas táctiles de 44 px o más. | FR-022 a FR-030, FR-054 a FR-057, SC-004, SC-010 |
| 7 | Escenario demo | `sail artisan demo:preparar --force`, con cronómetro desde aquí hasta terminar el escenario 8. | Tabla con 1 administradora, 4 staff y 20 padres, todos con correos `example.*`. Escenarios 7 y 8 juntos en menos de 2 minutos. | FR-038, FR-039, SC-005 |
| 8 | Entrar como y layout por rol | Abrir `/demo/entrar-como`, entrar como cada rol, y comparar el menú y el encabezado con `M00`, `M03b`, `MP04b` y `MS01b` en 360 px y en escritorio. | Página provisional con estado vacío; subtítulo y descripción del rol correctos; aviso "Modo demo" visible. | FR-013 a FR-018, FR-040, FR-041 |
| 9 | Celular real | Con el puerto 443 permitido en el firewall de Windows (ver `docs/manual-tecnico/instalacion.md`, "Probar desde un celular"), desde Android y iPhone en la misma red: `https://<IP-local-de-Windows>/demo/entrar-como`. Si no conecta, aplicar el modo *mirrored* de WSL y repetir. | Funciona sin advertencias (con el certificado raíz de mkcert instalado en el teléfono). El menú se desliza y se cierra. Se anota en el manual qué opción funcionó. | FR-020, FR-040 |
| 10 | Autorización | Con sesión de staff, abrir `/administracion` y `/familias`. | Página 403 con el menú de staff y un enlace a su inicio. | FR-019, FR-050 |
| 11 | Cerrar sesión y auditoría | "Cerrar sesión" y después `sail artisan tinker` → `App\Models\RegistroAuditoria::latest('id')->take(2)->get(['accion','campos','rol_efectivo'])`. | Vuelve a la entrada (selector). Hay registros `sesion.iniciada` y `sesion.cerrada` con `origen: modo_demo`. | FR-021, FR-042, FR-053 |
| 12 | Páginas de error | Abrir `/no-existe` con y sin sesión. Las pruebas automáticas cubren la 419 y la 500 con `APP_DEBUG=false`. | 404 en español (con menú solo si hay sesión). La 419 y la 500 sin menú y sin detalles internos. | FR-049 a FR-052, SC-009 |
| 13 | Modo demo apagado | Poner `DEMO_ACTIVO=false`, `sail artisan config:clear`, `sail artisan demo:preparar` y abrir `/demo/entrar-como` y `/acceso`. | "Command not defined", 404 y la página "El acceso aún no está disponible". | FR-037, FR-043, SC-006 |
| 14 | Documentación | Revisar `docs/manual-tecnico/indice.md`, `docs/manual-usuario/indice.md` y la tabla "Piezas ya disponibles" de `CLAUDE.md`. | Están todas las secciones de FR-044 a FR-047. | FR-044 a FR-047 |
| 15 | Archivos protegidos | `git log -p --follow CLAUDE.md` y `git diff main -- .claude .specify specs docs` después de instalar. | Solo cambió el bloque de Boost en `CLAUDE.md`, más los manuales y los archivos nuevos esperados. | Indicación del equipo |

## Verificación manual de comportamientos con JavaScript

Constitución v1.4.0, "Pruebas y calidad": estos comportamientos tienen pruebas automáticas de su HTML y atributos (T034 y T049) y además se verifican a mano con estos pasos, en Chrome (escritorio y vista de 360 px) y en Safari de iOS. Se anota el resultado de cada paso al ejecutar T056.

| # | Paso | Resultado esperado | Requisitos |
|---|---|---|---|
| J1 | En 360 px, tocar el botón de menú. | El menú entra deslizándose desde la izquierda y el fondo se oscurece. El foco pasa a la primera opción. | US2-3, FR-014, FR-055 |
| J2 | Con el menú abierto, presionar Escape. Volver a abrirlo y tocar el fondo oscurecido. Volver a abrirlo y tocar la "X". | En los tres casos el menú se cierra y el foco vuelve al botón de menú. | US2-3, FR-055 |
| J3 | Navegar todo el menú solo con Tab y Shift+Tab. | Cada opción y "Cerrar sesión" muestran un foco visible. | FR-055 |
| J4 | En `/desarrollo/componentes`, disparar un aviso de cada tipo. | Cada aviso aparece arriba en el celular, con su color e ícono, y desaparece solo a los 5 segundos (cronómetro). El foco no se mueve. | US3-1, US3-2, FR-025 |
| J5 | Disparar tres avisos seguidos rápidamente. | Se apilan sin taparse y cada uno desaparece por su cuenta. | Caso límite de avisos |
| J6 | Abrir una confirmación en escritorio y otra en 360 px. | En escritorio aparece centrada con "Cancelar" a la izquierda; en el celular sube desde abajo con la acción arriba y "Cancelar" debajo. | US3-3, US3-4, FR-026 |
| J7 | En una confirmación: "Cancelar", luego Escape, luego un clic fuera. | Se cierra sin enviar nada (sin petición en la pestaña Red) y el foco vuelve al botón que la abrió. | US3-9, FR-027, FR-055 |
| J8 | Abrir una confirmación y confirmarla solo con el teclado (Tab y Enter). | Se envía el formulario. | FR-055, SC-010 |
| J9 | Con un lector de pantalla (TalkBack o VoiceOver), disparar un aviso. | El lector lo anuncia sin mover el foco. | FR-055 |

## Pruebas automáticas que deben existir (resumen)

- **Acceso**: cada página provisional da 200 a su rol, 403 a los otros dos y redirige a `entrada` sin sesión.
- **Modo demo**: tres combinaciones de entorno y bandera sin rutas ni comando; el selector inicia sesión, regenera la sesión y audita; un usuario inexistente da error.
- **Auditoría**: guarda todos los campos; los cifrados sin valor; la actualización y el borrado se rechazan; una falla de inserción revierte la operación que la envolvía y muestra el aviso genérico.
- **Errores**: 403, 404 (con y sin sesión), 419 y 500 en español y sin detalles con `app.debug=false`.
- **Componentes**: atributos ARIA de `<x-campo>`, `<x-confirmacion>` y `<x-avisos-breves>`, texto escapado, dos avisos en la misma página, y el HTML de los comportamientos de JavaScript (directivas de Escape y clic fuera, `data-duracion` y clases de posición y transición).
- **Arquitectura**: sin funciones de depuración, una acción pública por clase en `app/Acciones` y enums en `app/Enums`.
