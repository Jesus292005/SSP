# Contrato: auditoría

Con `RegistrarEnAuditoria`, en la misma transacción que el cambio. La entidad es el `Evento`.

| Acción | Cuándo | `campos` |
|---|---|---|
| `evento.creado` | Se crea | Valores iniciales |
| `evento.editado` | Cambia al menos un dato | `{campo: {antes, despues}}`, solo de los que cambiaron |
| `evento.eliminado` | Se borra un borrador | `nombre` y `fecha` |
| `evento.inscripciones_abiertas` | Se abren las inscripciones | — |
| `evento.cancelado` | Se cancela | `mensaje` |
| `evento.staff_asignado` | Por cada alta | `user_id` |
| `evento.staff_quitado` | Por cada baja | `user_id`; `motivo: cuenta_desactivada` si aplica |

Guardar sin cambios no deja registro. `token_entrada` y `secreto_salida` nunca se registran. Al cancelar una invitación, las asignaciones se borran con la cuenta y solo queda `invitacion.cancelada`.
