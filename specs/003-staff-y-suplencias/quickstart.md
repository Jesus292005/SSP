# Guía de verificación: Staff y suplencias

Cómo comprobar de principio a fin que la 003 funciona. Los detalles están en [contracts/rutas.md](contracts/rutas.md), [contracts/auditoria.md](contracts/auditoria.md), [contracts/correos.md](contracts/correos.md), [contracts/rol-efectivo.md](contracts/rol-efectivo.md) y [data-model.md](data-model.md).

## Requisitos previos

- El entorno de la 002 levantado (`./vendor/bin/sail up -d`), con HTTPS local y Mailpit en `http://localhost:8025`.
- `.env` actualizado desde `.env.example`: `APP_TIMEZONE=America/Tijuana`.
- Base local regenerada: los datos anteriores están en UTC y no se migran (research §8).

```bash
./vendor/bin/sail artisan migrate:fresh
./vendor/bin/sail artisan demo:preparar --force     # con DEMO_ACTIVO=true: suplente vigente, invitación sin aceptar y staff desactivada
```

## Verificación automática

```bash
./vendor/bin/sail pest                              # todas, incluidas las de la 001 y la 002 (no regresión)
./vendor/bin/sail pest tests/Feature/Staff          # solo las de la 003
./vendor/bin/sail pint --test
./vendor/bin/sail php vendor/bin/phpstan analyse
```

Las tres deben terminar sin errores.

| Historia | Archivo de pruebas | Qué cubre |
|---|---|---|
| 1 | `tests/Feature/Staff/InvitarStaffTest.php` | Ventana y validaciones (bolsa `invitar`); correo repetido de cualquier rol; correo en minúsculas; cuenta staff `invitacion_enviada` sin contraseña; correo 3 con enlace firmado de 7 días; **no** se envía `VerifyEmail`; `cuenta.creada` e `invitacion.enviada`; una falla de envío no deja filas y vuelve a abrir la ventana con lo escrito; 403 para suplente, staff y padre. |
| 1 | `tests/Feature/Staff/ActivarCuentaTest.php` | Pantalla con el correo fijo; contraseña corta o que no coincide; activación (estado, `activada_en`, método, correo verificado, `usada_en`, sesión regenerada) → "Tu cuenta está lista" → `staff.inicio`; enlace vencido (7 días y 1 minuto), usado, reemplazado, cancelado, con la firma alterada o con el token alterado → "Este enlace ya no es válido" (200); con sesión iniciada → inicio con aviso, sin consumir el enlace; `cuenta.activada` y `sesion.iniciada`; inicio de sesión de una invitación sin aceptar → mensaje genérico y `sesion.fallida`; "¿Olvidaste tu contraseña?" no le envía el correo 2; "Tu cuenta está lista": 403 para padre, `login` sin sesión y la suplente entra. |
| 2 | `tests/Feature/Staff/ListaDeStaffTest.php` | Filas por estado con su etiqueta, fecha, método y botones; orden (estado y apellido paterno); invitación vencida indicada; estado vacío; la suplente ve la lista sin acciones ni "Quitar"; 403 para staff y padre; opción "Staff" en el menú solo para la administradora y la suplente vigente. |
| 3 | `tests/Feature/Staff/ReenviarYCancelarInvitacionTest.php` | Reenviar (correo 3 nuevo, el enlace anterior deja de servir, fecha actualizada, `invitacion.reenviada`); cancelar (cuenta e invitaciones borradas, el enlace lleva a no válido, el correo se puede invitar de nuevo, `invitacion.cancelada`, filas de `password_reset_tokens` de su correo borradas); límite de 30 envíos por hora compartido con el correo 2 y el cambio de correo (el envío 31 da el aviso de advertencia y no envía nada; un correo que falla no cuenta); 403 por estado (cuentas activas o desactivadas) y por rol. |
| 4 | `tests/Feature/Staff/EditarCuentaDeStaffTest.php` | Nombre y apellidos (`cuenta.editada` solo con nombres de campos); correo de una invitación (correo 3 al correo nuevo, enlace anterior anulado, `correo.cambiado` e `invitacion.reenviada`, correo repetido rechazado); el correo de una cuenta activa o desactivada no cambia; enviar el correo 2 (sin límite de 60 s, `contrasena.restablecimiento_enviado`, solo cuentas activas, y el límite de 30 envíos por hora compartido con "Reenviar invitación"); cambiar el correo de una invitación cuenta dentro del límite (al superarlo no se guarda nada, ni el nombre) y un cambio solo de nombre no cuenta; 403 por rol; 404 con `{cuenta}` de administradora o padre. |
| 4 | `tests/Feature/Staff/DesactivarYReactivarTest.php` | Desactivar (estado, `desactivada_en`, sesiones cerradas, tokens de recuperación borrados, suplencias programadas y vigentes revocadas con `suplencia.revocada` motivo `cuenta_desactivada`, `cuenta.desactivada`); iniciar sesión desactivada con contraseña correcta → mensaje propio y `sesion.fallida` con motivo, y con contraseña incorrecta → mensaje genérico; "¿Olvidaste tu contraseña?" no envía el correo 2 a desactivadas; reactivar (vuelve a entrar con su contraseña, conserva la activación, `desactivada_en` nulo, las suplencias no vuelven, `cuenta.reactivada`); 403 por estado y por rol. |
| 5 | `tests/Feature/Staff/SuplenciasTest.php` | Apartado con programadas y vigentes (sin vencidas ni revocadas); "Dar permisos de administradora" (correo 10, `suplencia.otorgada`); validaciones (fin no posterior, inicio pasado, inicio en el minuto actual aceptado, cuenta no activa, cruce con otra suplencia de la misma persona); varias suplentes a la vez; quitar (`revocada_en`, `revocada_por`, `suplencia.revocada` motivo `quitada`, sin correo); 403 para quitar vencidas o revocadas; 403 para suplente, staff y padre. |
| — (fase 2) | `tests/Feature/Staff/RolEfectivoTest.php` | Casos de [contracts/rol-efectivo.md](contracts/rol-efectivo.md): páginas por rol efectivo, inicio de sesión, menú y pie "Suplente", vencimiento con `travel()` en la misma sesión, `rol_efectivo` en la auditoría. |
| — | `tests/Feature/Entorno/ZonaHorariaTest.php` | `config('app.timezone')` y `date_default_timezone_get()` valen `America/Tijuana`; con `travelTo()`, un registro de auditoría guarda la hora local exacta; ninguna migración nueva usa `useCurrent()`. |
| — | `tests/Unit/EstadoSuplenciaTest.php`, `tests/Unit/RolEfectivoTest.php` y `tests/Unit/EstadoCuentaStaffTest.php` | Cálculo del estado (límites exactos de `inicio` y `fin`), etiquetas, colores, orden y rutas de inicio. |
| — | `tests/Unit/UserTest.php` (se amplía) | `rolEfectivo()` devuelve el enum; `esStaffActiva()`; `fechaDeEstadoParaMostrar()`. |
| — | `tests/Feature/Demo/PrepararDemoTest.php` y `EntrarComoTest.php` (se amplían) | `DemoStaffSeeder` crea la suplente vigente, la invitación y la desactivada; el selector solo lista staff activa y rechaza las demás. |
| — | Pruebas de la 001 y la 002 | Se ejecutan sin cambios como prueba de no regresión del Gate y del rol efectivo (contracts/rol-efectivo.md). |

## Verificación a mano (por historia)

### Historia 1: invitar y activar

1. Entra como administradora ("Entrar como…") y abre "Staff" desde el menú.
2. "Invitar staff" sin datos → errores junto a cada campo y la ventana sigue abierta. Invita a `nueva.staff@example.com` → aviso de éxito y la fila "Invitación enviada".
3. En Mailpit, abre "Te invitaron como staff del programa": logotipos, quién invita, botón y fecha de vencimiento. La dirección del botón no contiene el correo.
4. Con la sesión de la administradora abierta, abre el enlace → vuelves a tu inicio con el aviso "Cierra sesión para activar otra cuenta".
5. Cierra sesión y abre el enlace → "Activa tu cuenta" con el correo fijo y sin "Continuar con Google". Crea la contraseña → "Tu cuenta está lista" → "Ir a mis eventos" → inicio del staff.
6. Abre el mismo enlace otra vez → "Este enlace ya no es válido".

### Historia 2: lista

1. Con el escenario demo, "Staff" muestra las tres etiquetas, con sus fechas, métodos y botones, en el orden activas, invitaciones y desactivadas.
2. Entra como la suplente del escenario: ve "Staff" en el menú, la lista y el apartado de suplencias sin botones, y "Suplente" en el pie del menú.

### Historia 3: reenviar y cancelar

1. "Reenviar invitación" → llega un correo nuevo; el enlace del correo anterior lleva a "Este enlace ya no es válido".
2. "Cancelar invitación" → confirmación → la fila desaparece; su enlace ya no sirve; invita de nuevo al mismo correo sin error.

### Historia 4: editar, desactivar y reactivar

1. "Editar" una invitación y cambia el correo → llega un correo 3 a la dirección nueva.
2. "Editar" una cuenta activa: el correo no se puede cambiar. "Enviar correo para restablecer la contraseña" dos veces seguidas → llegan dos correos 2.
3. Con la cuenta de staff abierta en otro navegador, desactívala → en el otro navegador, la siguiente página pide iniciar sesión. Al entrar con la contraseña correcta aparece "Tu cuenta está desactivada…".
4. "Reactivar" → la persona vuelve a entrar con su contraseña.

### Historia 5: suplencias

1. "Dar permisos de administradora" a una cuenta activa, con el inicio dentro de 2 minutos y el fin dentro de 5 → aparece como "Programada" y llega el correo 10.
2. Como esa persona, antes del inicio no tiene "Staff" en el menú. Después del inicio (recarga la página) lo tiene y el pie dice "Suplente". Al pasar el fin (recarga), vuelve a ser staff sin cerrar sesión.
3. Intenta nombrarla otra vez con un periodo que se cruce → error junto a las fechas.
4. "Quitar" una suplencia vigente → la persona pierde los permisos en su siguiente página.
5. Desactiva a una persona con una suplencia programada → la confirmación lo avisa y la suplencia desaparece del apartado.

## Revisión visual y de JavaScript

En 360 px (celular real, Android y iPhone) y en escritorio, compara con `11`, `M11`, `12`, `M12`, `S07`, `MS07`, `S08`, `MS08`, `S09` y `MS09`. Ten en cuenta las diferencias justificadas en FR-037 de la especificación.

- La ventana "Invitar staff" se abre como hoja inferior en el celular y centrada en escritorio. Se cierra con "Cancelar", la ×, Esc y clic fuera. Con errores de validación, se vuelve a abrir sola y el foco va al primer campo con error.
- Las confirmaciones de desactivar, reactivar, cancelar invitación y quitar suplencia se abren y cierran con el teclado, y el foco regresa al botón que las abrió.
- Los campos `datetime-local` de "Dar permisos de administradora" abren el selector nativo en Android y en iPhone.
- Los avisos breves de esta funcionalidad aparecen y desaparecen solos a los 5 segundos.
