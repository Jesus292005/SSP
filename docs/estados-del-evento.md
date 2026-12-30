# Estados

**Actualizado:** 2026-12-29 · Fuente: "Decisiones funcionales".

Cada estado se implementa como un `enum` de PHP. Toda transición se hace con una clase de acción, que verifica que la transición está permitida y la registra en la auditoría.

## 1. Evento (`EstadoEvento`)

| Estado | Valor en código | Qué significa |
|---|---|---|
| Borrador | `borrador` | Los padres no lo ven. Se puede editar todo o eliminar. |
| Inscripciones abiertas | `inscripciones_abiertas` | Los padres lo ven y confirman. Si el cupo se llena, las nuevas confirmaciones entran a la lista de espera. |
| En curso | `en_curso` | El staff asignado ve los datos de los menores. Se validan consentimientos y se registran llegadas y salidas. |
| Finalizado | `finalizado` | Solo lectura, salvo correcciones de la administradora o la suplente. |
| Cancelado | `cancelado` | Estado final. Nadie puede inscribirse. |

"Lleno" no es un estado: es una etiqueta que se muestra cuando los confirmados igualan el cupo.

### Transiciones

| Desde | Hacia | Acción | Quién | Condiciones | Efectos |
|---|---|---|---|---|---|
| — | Borrador | Crear evento | Administradora, suplente | — | — |
| Borrador | (se elimina) | Eliminar | Administradora, suplente | — | — |
| Borrador | Inscripciones abiertas | Abrir inscripciones | Administradora, suplente | El evento tiene fecha, horario, lugar y cupo | Correo "Nuevo evento" a los padres con correo verificado y avisos activados |
| Inscripciones abiertas | En curso | Comenzar evento | Administradora, suplente | Es el día del evento | El staff asignado empieza a ver los datos de los menores; se bloquean confirmaciones y desconfirmaciones |
| Inscripciones abiertas | Cancelado | Cancelar evento | Administradora, suplente | Se pide confirmación; mensaje opcional para los padres | Correo "Evento cancelado" a confirmados, lista de espera y staff asignado, con el mensaje |
| En curso | Finalizado | Finalizar evento | Administradora, suplente | Ningún menor queda sin salida registrada; si hay, el sistema los lista para registrar su salida antes de cerrar | El staff deja de ver los datos; los confirmados que nunca llegaron quedan como "No asistió" |

### Reglas de edición

- **Borrador:** se edita todo.
- **Inscripciones abiertas:** se edita todo, pero el cupo no puede quedar por debajo del número de confirmados. Si se sube el cupo, nadie se promueve automáticamente.
- **En curso:** solo se puede editar la asignación de staff.
- **Finalizado y Cancelado:** no se edita el evento.

Si cambian la fecha, el horario o el lugar de un evento con inscripciones abiertas, se envía el correo "Cambio en el evento" a los padres de confirmados y lista de espera, y al staff asignado.

## 2. Inscripción de un menor en un evento (`EstadoInscripcion`)

| Estado | Valor en código | Qué significa |
|---|---|---|
| Confirmado | `confirmado` | Tiene lugar en el evento. |
| En lista de espera | `lista_espera` | El cupo estaba lleno; espera a que lo promuevan. Su posición es el orden en que entró. |
| Desconfirmado | `desconfirmado` | El padre o la administradora canceló su asistencia. |

### Transiciones

| Desde | Hacia | Acción | Quién | Condiciones |
|---|---|---|---|---|
| — | Confirmado | Confirmar asistencia | Padre, administradora, suplente | Inscripciones abiertas y hay cupo |
| — | En lista de espera | Confirmar asistencia | Padre, administradora, suplente | Inscripciones abiertas y el cupo está lleno |
| — | Confirmado | Registrar en la puerta (menor sin perfil) | Staff, administradora, suplente | Evento en curso; se permite aunque no haya cupo |
| — o Desconfirmado | Confirmado | Agregar menor registrado | Staff, administradora, suplente | Evento en curso; se permite aunque no haya cupo; abre el registro de llegada |
| En lista de espera | Confirmado | Promover | Administradora, suplente | Inscripciones abiertas y hay cupo. Envía el correo "Lugar disponible". |
| En lista de espera | Confirmado | "Llegó" | Staff, administradora, suplente | Evento en curso; se permite aunque no haya cupo; abre el registro de llegada; no envía correo |
| Confirmado o En lista de espera | Desconfirmado | Desconfirmar o salir de la lista | Padre, administradora, suplente | Antes de "Comenzar evento" |
| Desconfirmado | Confirmado o En lista de espera | Volver a confirmar | Padre, administradora, suplente | Inscripciones abiertas; entra al final de la lista si no hay cupo |

Desconfirmar a un menor confirmado libera su lugar, pero nadie se promueve automáticamente.

## 3. Asistencia de un menor confirmado (`EstadoAsistencia`)

| Estado | Valor en código | Qué significa |
|---|---|---|
| Sin llegar | `sin_llegar` | Todavía no se registra su llegada. |
| Presente | `presente` | Llegó y no ha salido. |
| Ya salió | `salio` | Se registró su salida. |
| No asistió | `no_asistio` | El evento finalizó y nunca se registró su llegada. |

| Desde | Hacia | Acción | Condiciones |
|---|---|---|---|
| Sin llegar | Presente | Registrar llegada (manual o con QR de entrada) | Evento en curso y consentimiento validado |
| Presente | Ya salió | Registrar salida (manual o con QR de salida) | Evento en curso; quien recoge es el Tutor 1, el Tutor 2 o una persona autorizada; con QR, solo el Tutor 1 |
| Sin llegar | No asistió | Finalizar evento | — |

## 4. Consentimiento de un menor en un evento

| Estado | Qué significa |
|---|---|
| Pendiente | No se ha entregado el formato firmado. |
| Entregado | El staff, la administradora o la suplente lo validó; se guarda quién y cuándo. |

Sin consentimiento entregado no se puede registrar la llegada.

## 5. Perfil de un menor

| Estado | Qué significa |
|---|---|
| Incompleto | Le falta algún dato obligatorio para el formato prellenado. Los perfiles registrados en la puerta empiezan así. |
| Completo | Tiene todos los datos obligatorios; el padre puede descargar el formato prellenado. |

Este estado se calcula a partir de los datos; no se guarda.

## 6. Cuenta de staff (`EstadoCuentaStaff`)

| Estado | Valor en código | Qué significa |
|---|---|---|
| Invitación enviada | `invitacion_enviada` | Aún no activa su cuenta. La invitación vence en 7 días y se puede reenviar. |
| Activa | `activa` | Puede iniciar sesión. Se guardan la fecha y el método de activación (contraseña o Google). |
| Desactivada | `desactivada` | No puede iniciar sesión. Se puede reactivar. |

## 7. Suplencia

| Estado | Qué significa |
|---|---|
| Programada | Su fecha de inicio todavía no llega. |
| Vigente | Está dentro de su periodo; la persona tiene permisos de suplente. |
| Vencida | Su fecha de fin ya pasó. |
| Revocada | La administradora la quitó antes de que terminara. |

Este estado se calcula a partir de las fechas y de si fue revocada; no se guarda.

## 8. Solicitud de vínculo (`EstadoSolicitudVinculo`)

| Estado | Valor en código | Qué significa |
|---|---|---|
| Pendiente | `pendiente` | El padre la envió; espera revisión. |
| Aprobada | `aprobada` | La administradora o la suplente eligió el perfil; el menor queda vinculado a la cuenta del padre y este recibe un correo. |
| Rechazada | `rechazada` | No se vinculó ningún perfil; el padre recibe un correo. |

Solo se pueden aprobar perfiles que todavía no tienen cuenta vinculada.
