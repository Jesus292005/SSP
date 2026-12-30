# Decisiones funcionales del sistema

**Actualizado:** 2026-12-29

Registro de las decisiones acordadas después de la reunión con la encargada del programa. Complementa la "Especificación de los diseños del sistema"; donde se contradigan, manda este documento. Los cambios posteriores a los últimos diseños quedan especificados solo en texto.

## Roles y suplentes

- Tres roles: administradora (cuenta única del proyecto), staff y padres de familia.
- La administradora puede nombrar suplentes: personas de staff con permisos por un periodo (fecha y hora de inicio y fin). Puede haber varias a la vez y los permisos vencen solos; también se pueden quitar antes.
- **La suplente sí puede:** crear, editar, comenzar, finalizar y cancelar eventos; consultar y editar el directorio de menores; promover de la lista de espera; aprobar vínculos; asignar staff a eventos; ver, imprimir y descargar listas de asistencia y reportes.
- **La suplente no puede:** nombrar ni quitar suplentes; invitar, editar, desactivar o reactivar cuentas de staff; consultar el registro de auditoría.
- Los registros que hace una suplente quedan con su nombre e indican que actuó como suplente.

## Cuentas

- Inicio de sesión con correo y contraseña o con Google (proyecto de Google Cloud tipo "Externo", creado por el equipo). Las cuentas UABC son de Google.
- Los correos del sistema salen desde la cuenta UABC de la encargada.
- Sesión: vence tras 60 minutos de inactividad, para todos los roles.
- Vencimiento de enlaces: invitación de staff, 7 días (se puede reenviar); verificación de correo, 24 horas; recuperación de contraseña, 60 minutos.
- Los padres pueden eliminar su cuenta completa o solo el perfil de un hijo, confirmando con su contraseña. No se puede eliminar mientras un hijo esté en un evento en curso.
- Al eliminar, se borran datos personales, fotos y consentimientos; las asistencias pasadas se conservan sin nombre ("Menor eliminado").
- Los padres pueden desactivar los avisos de nuevos eventos sin borrar su cuenta.

## Tutores y personas que pueden recoger

- **Tutor 1** es el dueño de la cuenta que tiene asignado al menor. Un menor está vinculado a **una sola** cuenta.
- **Tutor 2** es la otra persona del apartado de tutores del formato. Puede recoger al menor, igual que las personas autorizadas.
- **Personas autorizadas:** hasta dos, además del Tutor 2.
- Pueden recoger al menor: Tutor 1, Tutor 2 y las personas autorizadas.
- Solo el Tutor 1 registra la salida escaneando el QR. Si recoge cualquier otra persona, el staff marca la salida manualmente.
- Si el menor todavía no tiene cuenta vinculada, el sistema guarda los datos del tutor que lo registró (nombre, teléfono y correo). Al vincularlo, los datos del Tutor 1 pasan a ser los de la cuenta.

## Datos y campos obligatorios

- Los nombres de menores, tutores y personas autorizadas se guardan separados: nombre(s), apellido paterno y apellido materno. El contacto de emergencia se guarda como un solo campo de nombre completo.
- **Cuenta de padre (Tutor 1):** nombre, apellidos, correo, teléfono y contraseña.
- **Perfil del hijo:** nombre, apellidos y fecha de nacimiento.
- **Para descargar el formato prellenado** (el perfil queda "completo"): escuela, dirección, Tutor 1 con teléfono, contacto de emergencia con teléfono, y alergias, medicamento y condiciones preexistentes (se escribe "Ninguna" si no hay).
- **Registro en la puerta:** nombre, apellidos y fecha de nacimiento del menor, y nombre y teléfono de quien lo trae (el correo es opcional y sirve para el vínculo). El resto se captura después desde el formato en papel.
- **Tutor 2:** nombre, apellidos, teléfono y correo (opcional).
- **Persona autorizada:** nombre, apellidos, parentesco y teléfono.
- La edad se calcula a partir de la fecha de nacimiento; no se guarda.
- Los campos de salud (alergias, medicamento y condiciones) se guardan cifrados.

## Fotos

- El Tutor 1 puede subir su propia foto y las del Tutor 2 y las personas autorizadas. Todas son opcionales.
- Solo las ven la administradora, las suplentes y el staff del evento mientras está en curso.
- Se muestran en "Registrar salida", junto a cada persona que puede recoger, para que el staff la reconozca.
- Pendiente: el aviso de privacidad debe mencionarlas, y la encargada debe estar enterada.

## Vínculo de un menor sin cuenta

- Aplica a menores registrados en la puerta o por la administradora sin cuenta.
- El padre lo pide desde "Mis hijos" escribiendo el nombre, los apellidos y la fecha de nacimiento del menor.
- El padre siempre ve el mismo mensaje ("Enviamos tu solicitud; la administradora la revisará"), exista o no un perfil que coincida. Así nadie puede averiguar qué menores están registrados.
- La administradora o la suplente ve la solicitud junto con los perfiles sin cuenta que coinciden (incluidos los datos del tutor que se capturaron), elige el perfil correcto y aprueba, o rechaza.
- El padre recibe un correo con la respuesta.

## Eventos

- Campos: nombre ("Evento del <día> de <mes>"), fecha, hora de inicio y fin, lugar, temática y actividades, **qué llevar**, cupo y staff asignado.

### Estados del evento

| Estado | Qué significa | Pasa a |
|---|---|---|
| Borrador | Los padres no lo ven; se puede editar todo o eliminar | Inscripciones abiertas |
| Inscripciones abiertas | Los padres confirman; si el cupo se llena, los nuevos van a lista de espera ("Lleno" es una etiqueta, no un estado) | En curso, Cancelado |
| En curso | El staff ve los datos de los menores; se registran llegadas y salidas; los padres ya no pueden confirmar ni desconfirmar | Finalizado |
| Finalizado | Solo lectura; la administradora puede corregir datos y cada corrección queda en la auditoría | — |
| Cancelado | Se avisa por correo a confirmados, lista de espera y staff asignado, con un mensaje opcional de la administradora | — |

- "Comenzar evento" solo se puede presionar el día del evento.
- Al finalizar, si quedan menores sin salida registrada, el sistema los lista para marcar su salida antes de cerrar.
- No se puede bajar el cupo por debajo del número de confirmados. Si se sube, nadie se promueve automáticamente.

### Estados de cada menor en un evento

- **Inscripción:** Confirmado, En lista de espera, Desconfirmado.
- **Asistencia:** Sin llegar, Presente, Ya salió. Al finalizar, los confirmados que nunca llegaron quedan como No asistió.

## Inscripciones y lista de espera

- El padre puede desconfirmar en cualquier momento antes de que la administradora presione "Comenzar evento".
- **Antes del evento**, la promoción desde la lista de espera es **manual**: la administradora o la suplente presionan "Promover" y se envía al padre el correo de lugar disponible, con lo que debe llevar.

## Menores que llegan sin estar confirmados

Con el evento en curso, el staff, la administradora y la suplente pueden agregar al evento a un menor que no está confirmado, aunque no haya cupo:

- **Si está en la lista de espera:** la lista de espera se muestra aparte y cada menor tiene el botón **"Llegó"**, que lo pasa a confirmados y abre el registro de llegada. No se envía el correo de lugar disponible.
- **Si ya tiene perfil pero no se inscribió (o desconfirmó):** se busca con "Agregar menor registrado". El staff escribe nombre y apellido y solo ve el nombre completo y la fecha de nacimiento de los resultados. Al elegirlo, el menor se agrega al evento y se abre el registro de llegada. A partir de ahí, el staff ve sus datos como los de cualquier otro menor del evento.
- **Si no tiene perfil:** se usa "Registrar en la puerta".

## Correos

| Correo | Destinatario |
|---|---|
| Verificación de correo | Padre que crea su cuenta |
| Recuperación de contraseña | Cualquier usuario |
| Invitación de staff | Persona invitada |
| Nuevo evento (al abrir inscripciones): fecha, horario, lugar, temática, actividades y qué llevar | Padres con correo verificado y avisos activados |
| Inscripción confirmada o en lista de espera | Padre que inscribió |
| Lugar disponible (promoción) | Padre del menor promovido |
| Cambio de fecha, horario o lugar del evento | Padres de confirmados y lista de espera, y staff asignado |
| Evento cancelado, con mensaje opcional de la administradora | Padres de confirmados y lista de espera, y staff asignado |
| Asignación a un evento | Staff asignado |
| Nombramiento como suplente, con su periodo | Persona nombrada |
| Vínculo aprobado o rechazado | Padre que lo pidió |
| Cuenta eliminada | Padre que eliminó su cuenta |

El texto de cada uno se define en `docs/correos.md`.

## Códigos QR

- **Entrada:** uno por evento, fijo; el Tutor 1 lo escanea una vez por cada hijo.
- **Salida:** uno por evento que cambia cada 5 minutos; lo muestra el staff en su celular y se actualiza solo. El código anterior sigue siendo válido unos minutos para no fallar justo en el cambio.
- Al escanear el QR de salida, el sistema verifica que el menor esté vinculado a la cuenta de quien escanea.

## Consentimiento

- El sistema genera el formato prellenado en PDF (recreado en HTML con laravel-dompdf); el padre lo imprime, lo firma y lo entrega en papel.
- Pendiente: copia del formato oficial para reproducir su texto fijo (encabezado, redacción de las autorizaciones y líneas de firma).

## Listas de asistencia

- **Botón "Lista de asistencia" en cada evento.** La administradora y las suplentes pueden imprimirla y descargarla desde antes de que empiece el evento. El staff ve una versión en pantalla con el nombre completo y si el menor está o no, solo mientras el evento está en curso.
- **Encabezado:** nombre del evento, fecha del evento, y fecha y hora de la impresión o descarga.
- **Columnas:** nombre completo y asistencia. Antes del evento la columna queda vacía para marcar a mano; durante el evento muestra Presente o Sin llegar; después, Asistió o No asistió.
- **Incluye** a los confirmados y a los agregados durante el evento; **no incluye** lista de espera ni desconfirmados.
- **Ordenada** por apellido paterno.

## Reportes

- Sección para descargar las listas de cada evento en Excel, con filtro por mes.
- El Excel de Reportes es **completo**: menor y edad, tutor y teléfono, estado (asistió o no), consentimiento, y llegada y salida (hora y quién registró).

## Auditoría

- Se registra quién hizo qué: sesiones, cambios en datos de menores, consentimientos, llegadas, salidas, eventos, inscripciones, cuentas de staff, suplencias, vínculos y consultas al expediente de un menor.
- Solo la administradora la consulta (no las suplentes). El tiempo de conservación se define con el aviso de privacidad; mientras tanto, los registros se conservan sin límite (016).
- La auditoría **no guarda valores de datos personales** (nombres, fecha de nacimiento, teléfono, correo, dirección, escuela, salud, contacto de emergencia ni fotos): solo qué campo cambió. Así, al eliminar una cuenta o el perfil de un hijo no queda ningún dato personal en un registro que no se puede borrar. Decisión del 2026-12-29.
- La administradora filtra por usuario, acción y fecha, y puede ver todos los registros de un mismo evento, cuenta o menor.

## Demos

- Un comando (`sail artisan demo:preparar`) borra la base de datos y la llena con un escenario fijo: administradora, suplente, staff, unas 20 familias, eventos en cada estado, lista de espera y asistencias.
- Un selector "Entrar como…" permite cambiar de usuario sin contraseña, también desde el celular.
- Solo funciona en local y con el modo demo activado. Todos los correos llegan a Mailpit, así que se usan correos inventados.

## Interfaz y código

- Todas las pantallas tienen versión móvil.
- Debe funcionar en Chrome (Android y escritorio) y Safari en iOS.
- Lo que crea Laravel se queda como está, en inglés (tabla `users`, modelo `User` y columnas de autenticación como `email` y `password`). El español es para lo que crea el equipo.

## Pendientes

- Copia del formato oficial de consentimiento.
- Aviso de privacidad y tiempo de conservación de los datos (incluye las fotos, la auditoría y la dirección IP que esta guarda).
- Probar el envío de correos desde la cuenta UABC de la encargada.
