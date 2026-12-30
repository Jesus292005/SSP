# Guía de verificación: Acceso y cuentas

Cómo comprobar de principio a fin que la 002 funciona. Los detalles están en [contracts/rutas.md](contracts/rutas.md), [contracts/auditoria.md](contracts/auditoria.md), [contracts/correos-y-comando.md](contracts/correos-y-comando.md) y [data-model.md](data-model.md).

## Requisitos previos

- El entorno de la 001 levantado (`./vendor/bin/sail up -d`), con HTTPS local y Mailpit en `http://localhost:8025`.
- Dependencias instaladas: `./vendor/bin/sail composer install`. La 002 agrega `laravel/fortify`.
- `.env` actualizado desde `.env.example`: `SESSION_LIFETIME=60` y `SESSION_SECURE_COOKIE=true`.

```bash
./vendor/bin/sail artisan migrate
./vendor/bin/sail artisan demo:preparar --force     # opcional: escenario demo con un padre sin verificar
```

## Verificación automática

```bash
./vendor/bin/sail pest                              # todas las pruebas
./vendor/bin/sail pest tests/Feature/Acceso         # solo las de la 002
./vendor/bin/sail pint --test
./vendor/bin/sail php vendor/bin/phpstan analyse
```

Las tres deben terminar sin errores (constitución, "Pruebas y calidad").

| Historia | Archivo de pruebas (`tests/Feature/Acceso/`) | Qué cubre |
|---|---|---|
| 1 | `IniciarSesionTest.php` | Entrar por rol; mensaje genérico; correo conservado; límite de 5 por minuto; regreso a la página intentada; página de otro rol → inicio propio; pantallas de invitado con sesión; franja "Modo demo" con y sin modo demo; auditoría de `sesion.iniciada` y `sesion.fallida`, sin el correo escrito; regeneración del identificador de sesión. |
| 1 | `CerrarSesionTest.php` | Invalida la sesión y el token; lleva a `login`; `sesion.cerrada`; solo por POST; encabezado `no-store` en las páginas con sesión. |
| 1 | `VencimientoDeSesionTest.php` | Configuración (60 minutos, `database`, `Secure`, `HttpOnly`, `Lax`); con la cookie `sesion_previa` y sin sesión aparece el aviso de sesión vencida; formulario con la sesión vencida → 419. |
| 2 | `CrearCuentaTest.php` | Cuenta de padre con avisos activados y sin verificar; validaciones (campos, correo, teléfono de 10 dígitos con espacios y guiones, contraseña de 8 o más y confirmación); correo duplicado; correo en minúsculas; correo 1 enviado; `cuenta.creada`; no se pueden crear administradoras ni staff por este medio (aunque se envíe `rol`); regeneración del identificador de sesión. |
| 2 | `VerificarCorreoTest.php` | Páginas de padres → "Revisa tu correo" sin verificar; enlace válido, vencido (24 horas y 1 minuto), alterado y de otra cuenta; ya verificada; sin sesión → `login` y regreso; "Reenviar correo" y su límite; "Ya verifiqué mi correo"; "Corregir mi correo"; 403 para administradora y staff en las rutas de verificación; `correo.verificado`. |
| 3 | `RecuperarContrasenaTest.php` | La misma respuesta para un correo registrado y uno no registrado; solo se envía el correo 2 al registrado; límite de 1 por minuto por correo y de 6 por hora por IP; la dirección del enlace no contiene el correo; enlace vencido (61 minutos), usado, alterado y el anterior a uno nuevo; contraseña nueva; se cierran todas las sesiones; `contrasena.restablecida`. |
| 4 | `MiCuentaTest.php` | Ver, editar los datos y registrar `cuenta.editada` solo con nombres de campos; cambiar el correo con contraseña (correcta e incorrecta) → pendiente, correo 1 a la nueva dirección y `correo.cambio_solicitado`; reenviar y cancelar; cambiar la contraseña (actual incorrecta, corta, no coincide), conservando la sesión actual y cerrando las demás; avisos encendidos y apagados; **403 para administradora y staff**; padre sin verificar → "Revisa tu correo"; sin sesión → `login`. |
| 5 | `CrearAdministradoraTest.php` | El comando crea una sola administradora verificada y sin contraseña, envía el correo 2 y registra `cuenta.creada`; se niega con una existente; valida los datos; la administradora crea su contraseña con el enlace e inicia sesión. |
| — | `tests/Unit/UserTest.php` (se amplía) | `tieneContrasena()`, `recibe_avisos` por defecto. |
| — | `tests/Feature/Interfaz/ComponentesTest.php` (se amplía) | `<x-campo>` con `autocompletar` y el *slot* `junto_a_etiqueta`; ícono `flecha-izquierda`. |
| — | `tests/Feature/Acceso/EntradaYCerrarSesionTest.php` (001, se actualiza) | `raiz` y las rutas protegidas sin sesión llevan a `login`; `entrada` ya no existe. |

## Verificación a mano (por historia)

### Historia 1: iniciar y cerrar sesión

1. Sin sesión, abre `https://localhost/familias` → aparece "Iniciar sesión".
2. Entra con un padre del escenario demo. Su contraseña es aleatoria: para esta prueba, crea un padre nuevo con la historia 2 o restablece una contraseña con la historia 3. Llegas a la página inicial de padres.
3. "Cerrar sesión" → "Iniciar sesión". El botón "atrás" no muestra la página anterior con datos.
4. Escribe 6 veces una contraseña incorrecta con el mismo correo → el sexto intento indica los segundos de espera.
5. Con `DEMO_ACTIVO=true`, "Iniciar sesión" muestra la franja "Modo demo". Con `DEMO_ACTIVO=false`, no aparece.

### Historia 2: crear cuenta y verificar

1. "Crea tu cuenta" con un teléfono escrito "646 123-4567" → "Revisa tu correo" con el correo escrito.
2. Abre `/familias` → vuelves a "Revisa tu correo". Prueba "¿Escribiste mal tu correo? Corrígelo" con tu contraseña: el correo 1 llega a la nueva dirección.
3. En Mailpit, abre "Confirma tu correo": tiene logotipos, saludo con el nombre, botón y "vence en 24 horas". Presiona el botón → página inicial de padres con un aviso de éxito.
4. Abre el mismo enlace otra vez → página inicial, sin errores.

### Historia 3: recuperar la contraseña

1. Pide el enlace con un correo registrado y luego con uno inventado: la pantalla es idéntica. En Mailpit solo llega un correo.
2. La dirección del botón no contiene el correo. Crea la contraseña nueva → "Iniciar sesión" con un aviso de éxito; entra con ella.
3. Abre el mismo enlace otra vez → "El enlace venció o ya se usó" con "Pedir un enlace nuevo".

### Historia 4: Mi cuenta

1. Como padre, abre "Mi cuenta" desde el menú. Revisa los datos, la etiqueta "Correo verificado", el control de avisos y "Privacidad".
2. Cambia el teléfono → aviso de éxito. Cambia el correo sin contraseña → error en el campo de la contraseña. Con la contraseña → sigues en "Mi cuenta", con el correo nuevo pendiente y el correo 1 en esa dirección. Cierra sesión: solo entras con el correo anterior. Abre el enlace → el correo nuevo queda verificado y reemplaza al anterior (issue #11).
3. Con dos navegadores abiertos con la misma cuenta, cambia la contraseña en uno: el otro pide iniciar sesión en su siguiente página.

### Historia 5: administradora

```bash
./vendor/bin/sail artisan migrate:fresh
./vendor/bin/sail artisan administradora:crear --nombre="Ana" --apellido-paterno="Prueba" --correo="ana@example.com" --no-interaction
./vendor/bin/sail artisan administradora:crear --nombre="Otra" --apellido-paterno="Prueba" --correo="otra@example.com" --no-interaction   # debe negarse
```

En Mailpit, abre "Crea una nueva contraseña", créala e inicia sesión → página inicial de la administradora.

## Revisión visual y de JavaScript (constitución v1.4.0)

En 360 px (herramientas de desarrollo o celular real, Android y iPhone) y en escritorio, compara con `01`, `M01`, `P01`, `MP00`, `MS00`, `02`, `02b`, `MP02`, `MP02b`, `P02`, `MP02_Crear-cuenta`, `P03`, `MP03`, `P11` y `MP11`. Ten en cuenta las diferencias justificadas en FR-036 de la especificación.

- Los avisos breves de éxito, error y advertencia de esta funcionalidad aparecen y desaparecen solos a los 5 segundos.
- Con teclado: el orden de foco de cada formulario sigue el orden visual, con el foco visible; "¿Olvidaste tu contraseña?" se alcanza con Tab.
- El celular ofrece el teclado de correo y el de teléfono (`type` y `autocomplete`), y el gestor de contraseñas sugiere una contraseña nueva en "Crea tu cuenta" y en "Cambiar contraseña".
