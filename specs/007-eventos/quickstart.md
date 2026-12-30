# Guía de verificación: Eventos

## Preparar

```bash
./vendor/bin/sail artisan migrate
npm run build                                       # componentes nuevos
./vendor/bin/sail artisan demo:preparar --force     # eventos en los cinco estados
```

No hay variables nuevas obligatorias. Los correos de eventos salen solos, en segundo plano, y llegan a Mailpit.

## Verificación automática

```bash
./vendor/bin/sail pest
./vendor/bin/sail pint --test
./vendor/bin/sail php vendor/bin/phpstan analyse
```

| Historia | Archivo en `tests/Feature/Eventos/` | Qué cubre |
|---|---|---|
| 1 | `CrearYEditarEventoTest` | Borrador incompleto, nombre automático y que sigue a la fecha, validaciones, reglas por estado, auditoría, 403 por rol. |
| 1 | `EliminarEventoTest` | Solo borradores; asignaciones borradas; auditoría; 403. |
| 1 | `ListaDeEventosTest` | Filtros con números, orden, acciones por estado, estado vacío, detalle, sin códigos QR en el HTML, menú, 403. |
| 2 | `AbrirInscripcionesTest` | Destinatarios exactos del correo 4, datos que faltan, abrir al guardar, segunda petición rechazada, correo 9 a los asignados. |
| 2 | `EventosParaPadresTest` | Qué eventos ve, "Hoy" y "Próximos", lugares y "Lleno", estado vacío, `verified`, 403. |
| 3 | `AsignarStaffTest` | Altas, bajas, correo 9 solo a las altas activas, borrador sin correo, cuentas no válidas, límite de envíos, 403. |
| 3 | `MisEventosTest` | Solo asignados, sin borradores, orden y textos, suplente, estado vacío, 403. |
| 3 | `StaffYEventosTest` | Invitar con eventos, "Te asignaron a", "Eventos asignados", desactivar y cancelar invitación. |
| 4 | `CambiosEnUnEventoAbiertoTest` | Correo 8 con antes y después, sin correo si cambia otra cosa, un correo por padre, cupo y confirmados, campos obligatorios, límite de envíos. |
| 5 | `CancelarEventoTest` | Mensaje, destinatarios del correo 6, estados, auditoría, 403. |
| — | `EnviarCorreoACuentasTest` | Un correo por cuenta, una falla no detiene a las demás, nada si la transacción se revierte. |
| — | `tests/Unit/EstadoEventoTest` y `EventoTest` | Etiquetas, textos, lugares y "Lleno". |

## Verificación a mano

En 360 px y en escritorio, con el escenario demo:

1. **Administradora**: crea un evento solo con fecha y cupo; en la lista dice "Horario por definir". Abre su menú "···" con el teclado y con el dedo; Escape lo cierra. "Abrir inscripciones" lleva a editar y marca lo que falta.
2. Completa los datos, asigna a dos personas, marca "Abrir inscripciones al guardar" y guarda. La página responde de inmediato y en Mailpit aparecen los correos 4 y 9.
3. Cambia el lugar: el staff recibe el correo 8 con el dato anterior y el nuevo. Cancela con un mensaje de dos líneas: llega el correo 6 con el mensaje.
4. **Staff**: "Mis eventos" muestra sus eventos y ningún borrador. **Suplente**: tiene "Eventos" y "Mis eventos".
5. **Padre**: ve los eventos abiertos y en curso, y el lleno no aparece hasta la 008.
6. Invita a una persona con un evento marcado, actívala desde Mailpit y revisa "Te asignaron a".

## Resultado de la revisión en el navegador (T041)

2026-12-30, Chromium con el escenario demo, en 360, 1024, 1280 y 1440 px. No se probó en un celular físico.

| Punto | Resultado |
|---|---|
| 1 | Correcto. "Evento del 8 de febrero" y "Horario por definir"; el menú "···" se abre con el teclado, Escape lo cierra y devuelve el foco; abrir un borrador incompleto lleva a editar con los campos marcados. |
| 2 | Correcto. La página respondió en 0.15 s; llegaron 20 correos "Nuevo evento" (uno por padre verificado) y 2 "Te asignaron a", cada uno con un solo destinatario. |
| 3 | Correcto. 2 correos "Cambio en" con el dato anterior y el nuevo, y 2 "Se canceló" con el mensaje en dos líneas. |
| 4 | Correcto. |
| 5 | Correcto. "Lleno" se comprueba en las pruebas automáticas con inscripciones simuladas. |
| 6 | Correcto. |

Sin errores en la consola ni desplazamiento horizontal. Se corrigió que, a 1024 px, la etiqueta "Inscripciones abiertas" quedara encima del cupo: las listas de "Eventos" y "Staff" son tarjetas hasta 1280 px.
