# Matriz de permisos

**Actualizado:** 2026-12-06 · Fuente: constitución v1.2.0 y "Decisiones funcionales".

Toda regla de esta tabla se verifica en el servidor (Policies y Gates). Cada fila "No" necesita una prueba automática que demuestre que el acceso se niega.

## Roles

| Rol | Cómo se obtiene |
|---|---|
| **Administradora** | Cuenta única del proyecto, creada al instalar el sistema. |
| **Suplente** | Una persona de staff con un periodo de suplencia vigente. Fuera del periodo vuelve a tener solo permisos de staff. |
| **Staff** | Invitación de la administradora por correo. |
| **Padre** | Registro propio, con correo verificado. |

"Padre" es el Tutor 1: la madre, el padre o el tutor dueño de la cuenta a la que está vinculado el menor. Cada menor está vinculado a una sola cuenta.

## Cuentas y acceso

| Acción | Administradora | Suplente | Staff | Padre |
|---|---|---|---|---|
| Iniciar sesión con correo y contraseña o con Google | Sí | Sí | Sí | Sí |
| Recuperar contraseña por correo | Sí | Sí | Sí | Sí |
| Registrarse por su cuenta | No | No | No | Sí |
| Editar sus datos de contacto y contraseña | Sí | Sí | Sí | Sí |
| Desactivar los avisos de nuevos eventos | — | — | — | Sí |
| Eliminar su propia cuenta | No | No | No | Sí |

**Nota (002, aclaración del 2026-12-17):** en la 002, "Mi cuenta" es solo para padres. La administradora y el staff todavía no tienen pantalla para editar sus datos ni su contraseña: para cambiar la contraseña usan "¿Olvidaste tu contraseña?". Falta asignar la funcionalidad que incluya esa pantalla.

## Staff y suplencias

| Acción | Administradora | Suplente | Staff | Padre |
|---|---|---|---|---|
| Invitar staff y reenviar invitaciones | Sí | No | No | No |
| Editar, desactivar y reactivar cuentas de staff | Sí | No | No | No |
| Enviar correo para restablecer la contraseña de un staff | Sí | No | No | No |
| Ver la lista de staff | Sí | Sí | No | No |
| Nombrar o quitar suplentes | Sí | No | No | No |
| Asignar o quitar staff de un evento | Sí | Sí | No | No |

## Eventos

| Acción | Administradora | Suplente | Staff | Padre |
|---|---|---|---|---|
| Crear, editar y eliminar eventos en borrador | Sí | Sí | No | No |
| Abrir inscripciones (envía el correo de nuevo evento) | Sí | Sí | No | No |
| Editar un evento con inscripciones abiertas | Sí | Sí | No | No |
| Cancelar un evento (con mensaje opcional para los padres) | Sí | Sí | No | No |
| Comenzar el evento (solo el día del evento) | Sí | Sí | No | No |
| Finalizar el evento | Sí | Sí | No | No |
| Ver la lista de eventos | Todos | Todos | Solo los asignados | Con inscripciones abiertas y en curso (como en los diseños) |
| Ver el detalle completo del evento | Sí | Sí | No | No |
| Mostrar el QR de salida | Sí | Sí | Solo en eventos asignados y en curso | No |
| Descargar el QR de entrada para imprimir | Sí | Sí | No | No |

## Menores

| Acción | Administradora | Suplente | Staff | Padre |
|---|---|---|---|---|
| Ver el directorio de menores | Sí | Sí | No | No |
| Ver datos de un menor (salud, contactos, autorizados y fotos) | Todos | Todos | Solo de su evento asignado y mientras está en curso | Solo sus hijos |
| Ver el expediente completo (historial de eventos y consentimientos) | Sí | Sí | No | Solo sus hijos |
| Crear el perfil de un menor | Sí | Sí | Solo "Registrar en la puerta", en su evento en curso | Solo sus hijos |
| Buscar un menor ya registrado para agregarlo al evento (solo ve nombre completo y fecha de nacimiento) | Sí | Sí | Sí, en su evento en curso | No |
| Editar el perfil de un menor | Sí | Sí | No | Solo sus hijos |
| Subir fotos (la suya, la del Tutor 2 y las de las personas autorizadas) | No | No | No | Solo de sus hijos |
| Eliminar el perfil de un menor | No | No | No | Solo sus hijos |
| Descargar el formato de consentimiento prellenado | Sí | Sí | No | Solo sus hijos, con el perfil completo |
| Pedir el vínculo con un menor registrado sin cuenta | No | No | No | Sí |
| Aprobar o rechazar un vínculo | Sí | Sí | No | No |
| Vincular directamente un menor a una cuenta (al registrarlo desde el directorio) | Sí | Sí | No | No |

## Inscripciones y asistencia

| Acción | Administradora | Suplente | Staff | Padre |
|---|---|---|---|---|
| Confirmar asistencia o entrar a lista de espera | Sí | Sí | No | Sus hijos, con inscripciones abiertas |
| Desconfirmar | Sí | Sí | No | Sus hijos, antes de "Comenzar evento" |
| Promover desde la lista de espera antes de comenzar el evento (envía correo) | Sí | Sí | No | No |
| Agregar al evento en curso a un menor de la lista de espera ("Llegó") o ya registrado, aunque no haya cupo | Sí | Sí | Sí, en su evento en curso | No |
| Validar el consentimiento entregado | Sí | Sí | Sí, en su evento en curso | No |
| Registrar llegada manualmente | Sí | Sí | Sí, en su evento en curso | No |
| Registrar llegada con el QR de entrada | No | No | No | Sus hijos, con el consentimiento validado |
| Registrar salida manualmente | Sí | Sí | Sí, en su evento en curso | No |
| Registrar salida con el QR de salida | No | No | No | Sus hijos (solo el Tutor 1) |
| Corregir llegadas, salidas o consentimientos de un evento finalizado | Sí | Sí | No | No |

## Listas, reportes y auditoría

| Acción | Administradora | Suplente | Staff | Padre |
|---|---|---|---|---|
| Ver, imprimir y descargar la lista de asistencia de un evento | Sí, desde antes de comenzar | Sí, desde antes de comenzar | Solo verla en pantalla (nombre y si está o no), en su evento en curso | No |
| Descargar reportes en Excel | Sí | Sí | No | No |
| Consultar el registro de auditoría | Sí | No | No | No |
