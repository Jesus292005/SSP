# Guía de verificación: Inicio con Google

Detalles en [contracts/rutas.md](contracts/rutas.md), [contracts/auditoria.md](contracts/auditoria.md) y [data-model.md](data-model.md).

## Requisitos previos

- El issue #11 en `main` y la rama `004-inicio-con-google` actualizada con `main`.
- `./vendor/bin/sail composer install`, `artisan migrate`, `artisan demo:preparar` (borra la base local) y `npm run build`.

**Para la verificación a mano con Google real** (las pruebas automáticas no lo necesitan):

1. En el proyecto de Google Cloud del equipo, crea un cliente OAuth de tipo "Aplicación web" con la dirección de regreso `https://localhost/google/regreso`.
2. Escribe `GOOGLE_CLIENT_ID` y `GOOGLE_CLIENT_SECRET` en `.env`. No los subas al repositorio.
3. Revisa que `APP_URL` sea `https://localhost`.

## Verificación automática

```bash
./vendor/bin/sail pest
./vendor/bin/sail pest tests/Feature/Google
./vendor/bin/sail pint --test
./vendor/bin/sail php vendor/bin/phpstan analyse
```

| Historia | Archivo en `tests/Feature/Google/` | Qué cubre |
|---|---|---|
| 1 | `EntrarConGoogleTest.php` | Botón y separador; los tres roles y la suplente; página intentada; vincular sin contraseña; seguir entrando con contraseña; correo en mayúsculas; `google_id` antes que correo; correo cambiado después de vincular; administradora sin contraseña; sin cookie de "Recordarme"; sesión regenerada |
| 1 | `CuentaSinVerificarTest.php` | Nunca verificada: contraseña, sesiones y enlace de recuperación anulados; el correo pendiente de otra cuenta se trata como correo sin cuenta |
| 1 | `RechazosConGoogleTest.php` | Los cuatro motivos auditados con su mensaje, sin cambios en la cuenta; correo no confirmado por Google; con sesión iniciada |
| 1 | `RegresoDeGoogleTest.php` | `state` alterado, repetido o ausente; cancelar y fallar desde cada origen; nada sensible en el registro técnico; `prompt`, PKCE, alcances y `Referrer-Policy` en la redirección |
| 2 | `RegistroConGoogleTest.php` | Botón arriba del formulario; "Completa tus datos" sin crear la cuenta; validaciones; cuenta creada sin correo 1; `google_id`, correo y rol enviados en la petición se ignoran; abandono; envío doble; correo registrado mientras tanto |
| 3 | `ActivarConGoogleTest.php` | Pantalla y leyenda; activación completa; correo distinto y cuenta en uso sin consumir el enlace; invitación vencida, reenviada, cancelada o usada durante el proceso; el token no va a Google; lista "con Google"; textos de "Tu cuenta está lista" y del enlace no válido; correo 3; aviso de "Invitar staff" |
| 4 | `CuentaSinContrasenaTest.php` | "Crear contraseña" en lugar de "Cambiar contraseña"; correo no editable; peticiones directas rechazadas; envío, límites y falla del correo 2; 403 por rol |
| 4 | `EnlaceDeContrasenaConSesionTest.php` | Con sesión propia, con sesión de otra cuenta al abrir y al guardar (aviso, sin cambios y el enlace sigue sirviendo), enlace no válido con sesión y abrir sin guardar |
| — | `PuedeEntrarTest.php` | Staff activa, invitada y desactivada: contraseña, enlace del correo 2 pedido antes de desactivar y páginas por rol; padres y administradora sin cambios; `no_store` en la activación y el enlace del correo 2 (FR-034 y FR-035) |
| — | `LimitesDeGoogleTest.php` | Intento 31 por minuto; "Crea tu cuenta" y "Completa tus datos" contados juntos |
| — | `GoogleSinConfigurarTest.php` | Sin botón ni textos en las tres pantallas, el correo 3 y el aviso; rutas 404; lo demás funciona |
| — | `AuditoriaDeGoogleTest.php` | Un registro por acción, sin datos sensibles; si la auditoría falla, no hay cambio ni sesión |
| — | Pruebas de la 002 y la 003 | Sin cambios, salvo las que afirman que el botón no existe o que el enlace de recuperación exige no tener sesión |

## Verificación a mano

**Dónde se prueba**: los pasos con Google, solo en la computadora con `https://localhost`. Google no acepta la IP local como dirección de regreso y no se configurará un dominio.

1. **Entrar**: con una cuenta cuyo correo sea de Google, entra por primera vez y otra vez después. Cada vez aparece el selector de cuentas.
2. **Sin cuenta**: desde "Iniciar sesión", usa un correo sin cuenta → el mensaje se queda en pantalla y su enlace lleva a "Crea tu cuenta".
3. **Registro**: desde "Crea tu cuenta", completa tus datos → página inicial de padres, sin correo en Mailpit.
4. **Cancelar**: cancela en Google desde cada pantalla → regresas a la misma.
5. **Staff**: invita a un correo de Google, elige primero otra cuenta (no activa) y después la correcta → "Tu cuenta está lista".
6. **Sin contraseña**: en "Mi cuenta", "Crear contraseña" → abre el enlace de Mailpit sin cerrar sesión → guarda → "Iniciar sesión" → entra con la contraseña.
7. **Otra cuenta abierta**: repite el paso 6 abriendo el enlace con la sesión de otra persona → vuelve a su inicio con el aviso "Cierra sesión para crear la contraseña de otra cuenta"; después de cerrar sesión, el enlace todavía sirve.
8. **Sin configurar**: vacía las credenciales → no aparece el botón y todo lo demás funciona.

**Revisión visual**: 360 px y escritorio contra `01`, `M01`, `S07`, `MS07`, `S08`, `MS08`, `S09` y `MS09`, con las diferencias de FR-032. El botón se usa con teclado y su foco es visible.

## Resultado (2026-12-30)

Con Google simulado, en 360, 1024 y 1440 px, sin desbordes ni errores de JavaScript: entrar, cancelar, sin cuenta, registro, crear contraseña desde "Mi cuenta", enlace con la sesión de otra cuenta, activar con otra cuenta de Google y con la correcta, y enlace ya usado. Con Google real en `https://localhost`, Jesus creó una cuenta y volvió a entrar sin problemas. De T030 quedan pendientes activar una cuenta de staff y entrar con una cuenta personal y una UABC.

## Pendientes externos

- **Cuenta UABC real**: pasos 1 y 5.
- **Android y iPhone**: con los pendientes de la 001 y la 003. Se prueba todo lo demás con correo y contraseña: iniciar sesión, "Crea tu cuenta", "Activa tu cuenta", "Mi cuenta" y el enlace del correo 2, además de cómo se ve el botón de Google. No se prueba "Continuar con Google" ni "Completa tus datos", a la que solo se llega desde Google; su vista de celular se revisa a 360 px en la computadora.
