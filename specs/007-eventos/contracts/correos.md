# Contrato: correos 4, 6, 8 y 9

Formato común (`correos.layout`). Se envían con `EnviarCorreoACuentas` después del `commit` (research §1), uno por cuenta, sin nombres de personas.

| # | *Mailable* | Destinatarios | Asunto | Botón |
|---|---|---|---|---|
| 4 | `NuevoEvento` | Padres con correo verificado y `recibe_avisos` | Nuevo evento: \<nombre\> | "Confirmar asistencia" → `familias.eventos` (hasta la 008). Pie: "Dejar de recibir avisos de nuevos eventos" → `familias.mi-cuenta` |
| 6 | `EventoCancelado` | `ObtenerPadresInscritos` y staff asignado activo | Se canceló el \<nombre\> | — |
| 8 | `CambioEnElEvento` | Igual que el 6; el staff, sin quienes se agregaron en la misma edición | Cambio en el \<nombre\> | Padres: "Ver evento" → `familias.eventos`. Staff: "Ver mis eventos" → `staff.inicio`, sin el texto de cómo desconfirmar |
| 9 | `AsignacionAUnEvento` | Al abrir inscripciones, todo el staff asignado activo; con el evento abierto o en curso, solo las altas activas | Te asignaron al \<nombre\> | "Ver mis eventos" → `staff.inicio` |

- **Correo 4**: fecha, horario, lugar, temática, qué llevar, lugares disponibles y el recordatorio del consentimiento. Temática y qué llevar se omiten si están vacíos.
- **Correo 8**: una línea por dato cambiado (fecha, horario, lugar) con el anterior y el nuevo. El asunto lleva el nombre nuevo.
- **Asuntos**: el texto de `docs/correos.md` tal cual, aunque el evento tenga un nombre escrito a mano.
