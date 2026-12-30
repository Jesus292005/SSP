# Especificación de la funcionalidad: Eventos

**Rama de la funcionalidad**: `007-eventos`

**Creada**: 2026-12-29

**Estado**: Borrador, sin preguntas abiertas; pendiente de aprobación

**Entrada**: Descripción del usuario: "Desarrollar la funcionalidad 007 (eventos) según la sección 007 de docs/funcionalidades.md, a partir de main con la 003 integrada."

**Fuentes**: constitución v1.4.1; `docs/funcionalidades.md` (secciones 007, 008 y 009); `docs/disenos/indice.md` (sección 007); `docs/permisos.md` ("Eventos" y "Staff y suplencias"); `docs/estados-del-evento.md` (sección 1); `docs/modelo-de-datos.md` (`eventos` y `evento_staff`); `docs/correos.md` (correos 4, 6, 8 y 9); `docs/decisiones-funcionales.md` ("Eventos" y "Correos"); `docs/glosario.md`; `CLAUDE.md` (avisos de la 003 para la 007).

## Contexto y alcance

El programa hace un evento por mes. Con la 007, la administradora o la suplente prepara cada evento en borrador, le asigna staff, abre las inscripciones (los padres reciben un correo) y, si hace falta, lo edita o lo cancela. El staff ve los eventos a los que está asignado y los padres ven los que tienen las inscripciones abiertas o están en curso. Nadie ve datos de menores en las pantallas de la 007.

**Incluye**:

- Crear, editar, eliminar y cancelar eventos, con las reglas de edición de cada estado.
- Abrir inscripciones.
- Asignar y quitar staff, también al invitarlo desde "Staff".
- Lista de eventos de la administradora con filtros, y el detalle del evento con sus datos y su staff.
- "Mis eventos" del staff y lista de eventos de los padres.
- Correos 4 (nuevo evento), 6 (evento cancelado), 8 (cambio en el evento) y 9 (asignación a un evento).
- Lo que la 003 dejó pendiente para la 007: la columna "Eventos asignados", "Asignar a eventos" en "Invitar staff", "Te asignaron a" en "Tu cuenta está lista" y qué pasa con las asignaciones de una cuenta desactivada.

**No incluye**: confirmar, desconfirmar, lista de espera, promover y el detalle del evento para padres (008); comenzar y finalizar, "Entrar al evento", "Evento en curso", la lista de menores, "Ir al día del evento" y la pantalla de acceso cerrado (009); lista de asistencia (011); códigos QR (012); el inicio de la administradora (015).

### Lo que depende de la 005 y la 008

Las inscripciones y los perfiles de menores todavía no existen. La 007 deja completas las reglas que dependen de ellos (cupo mínimo, "Lleno", lugares disponibles y destinatarios de los correos 6 y 8) y las consulta en un solo lugar. Mientras la 008 no se integre, ese lugar responde que no hay confirmados, ni lista de espera, ni padres por avisar. La 008 lo conecta con sus inscripciones sin cambiar las pantallas ni las acciones de la 007.

## Aclaraciones

### Sesión 2026-12-29

- P: ¿Cuándo se entera el staff de que está asignado a un evento? → R: Al abrir inscripciones. El staff no ve los borradores, y el correo 9 se envía a los asignados cuando se abren las inscripciones (FR-021).
- P: ¿Qué pasa con los eventos asignados al desactivar una cuenta de staff? → R: Se le quitan los que no han comenzado (borrador e inscripciones abiertas) y se conservan los demás como historial. Reactivar la cuenta no devuelve las asignaciones (FR-026).
- P: ¿Se avisa también al staff asignado si el evento cambia o se cancela? → R: Sí. El staff asignado con la cuenta activa también recibe los correos 6 y 8 (FR-032). `docs/correos.md`, `docs/estados-del-evento.md` y `docs/decisiones-funcionales.md` ya están actualizados.

## Escenarios de usuario y pruebas *(obligatorio)*

### Historia de usuario 1 - Preparar un evento en borrador (Prioridad: P1)

La administradora abre "Eventos", presiona "Crear evento", escribe lo que ya sabe del evento y lo guarda en borrador. Lo encuentra en la lista, lo sigue editando y, si no se hará, lo elimina.

**Por qué esta prioridad**: sin eventos no funciona nada de lo que sigue (inscripciones, día del evento, reportes).

**Prueba independiente**: crear un evento solo con fecha y cupo, verlo en la lista como "Borrador" con "Horario por definir", completarlo, y eliminar otro borrador.

**Escenarios de aceptación**:

1. **Dado** la administradora o una suplente vigente, **cuando** abre "Eventos" en el menú, **entonces** ve la lista (diseños `04`, `04b` y `04c`) con fecha, nombre, lugar y horario, estado, cupo, espera, número de personas de staff y acciones.
2. **Dado** la lista, **cuando** presiona "Crear evento", **entonces** ve el formulario de los diseños `05` y `M05`, más el campo "Qué llevar".
3. **Dado** el formulario, **cuando** guarda con fecha y cupo válidos y deja vacíos horario, lugar, temática o qué llevar, **entonces** el evento queda en borrador, ve un aviso de éxito y la lista muestra "Horario por definir" o "Lugar por definir".
4. **Dado** el formulario, **cuando** deja vacío el nombre, **entonces** el evento se guarda como "Evento del <día> de <mes>" según su fecha.
5. **Dado** el formulario, **cuando** falta la fecha o el cupo, la fecha ya pasó, el cupo es menor que 1 o la hora de fin no es posterior a la de inicio, **entonces** no se guarda nada, el error aparece junto al campo y se conservan los datos escritos.
6. **Dado** un borrador, **cuando** la administradora lo edita, **entonces** puede cambiar todos sus datos y no se envía ningún correo a los padres.
7. **Dado** un borrador, **cuando** presiona "Eliminar" y confirma, **entonces** el evento y sus asignaciones desaparecen y la eliminación queda en la auditoría. Un evento en otro estado no se puede eliminar.
8. **Dado** la lista, **cuando** elige "Próximos y en curso", "Finalizados" o "Todos", **entonces** ve los eventos de ese filtro y cada filtro muestra cuántos tiene.
9. **Dado** que no hay eventos, **cuando** abre "Eventos", **entonces** ve un estado vacío con la acción "Crear evento".
10. **Dado** una persona de staff sin suplencia vigente o un padre, **cuando** intenta abrir la lista o el detalle, o crear, editar o eliminar un evento, **entonces** el servidor le niega el acceso (403) y no cambia nada.

---

### Historia de usuario 2 - Abrir inscripciones y avisar a los padres (Prioridad: P1)

Cuando el evento está listo, la administradora abre las inscripciones. Desde ese momento los padres lo ven en su lista y reciben el correo "Nuevo evento".

**Por qué esta prioridad**: es lo que hace visible el evento; la 008 parte de aquí.

**Prueba independiente**: abrir las inscripciones de un borrador completo; comprobar que los padres verificados con avisos activados reciben el correo 4, que los demás no, y que el evento aparece en la lista de los padres.

**Escenarios de aceptación**:

1. **Dado** un borrador con fecha, horario, lugar y cupo, **cuando** presiona "Abrir inscripciones" y confirma, **entonces** el evento pasa a "Inscripciones abiertas", se guarda el momento, ve un aviso de éxito y queda en la auditoría.
2. **Dado** esa apertura, **entonces** cada padre con el correo verificado y los avisos activados recibe un correo 4 propio, sin ver la dirección de los demás. No lo reciben los padres sin verificar, los que desactivaron los avisos, el staff ni la administradora.
3. **Dado** un borrador al que le falta horario o lugar, o cuya fecha ya pasó, **cuando** intenta abrir inscripciones, **entonces** el evento sigue en borrador, no se envía nada y se le indica qué falta.
4. **Dado** el formulario de crear o de editar un borrador, **cuando** marca "Abrir inscripciones al guardar" y los datos están completos, **entonces** se guarda y se abre en una sola operación; si falta algo, no se guarda nada y el error aparece junto al campo.
5. **Dado** un evento que no está en borrador, **cuando** alguien envía la petición de abrir inscripciones, **entonces** se rechaza y no se envían correos. Dos peticiones a la vez abren el evento y envían los correos una sola vez.
6. **Dado** un padre con sesión, **cuando** abre "Eventos", **entonces** ve los eventos con inscripciones abiertas y en curso, con fecha, horario, lugar y lugares disponibles (diseños `P07` y `MP07`), en los apartados "Hoy" y "Próximos". No ve borradores, finalizados ni cancelados.
7. **Dado** un evento con los confirmados iguales al cupo, **entonces** el padre ve "Lleno · lista de espera" y "0 lugares disponibles", y la administradora ve "Lleno" junto al cupo.
8. **Dado** que no hay eventos para mostrar, **entonces** el padre ve un estado vacío.
9. **Dado** el correo 4, **cuando** el padre presiona el botón, **entonces** llega a su lista de eventos (después de iniciar sesión si hace falta); el pie lo lleva a "Mi cuenta" para desactivar los avisos.

---

### Historia de usuario 3 - Asignar staff y que cada persona vea sus eventos (Prioridad: P1)

La administradora elige quién apoya en cada evento. Cada persona de staff recibe un correo y ve sus eventos en "Mis eventos", sin datos de menores.

**Por qué esta prioridad**: el acceso del staff a los datos el día del evento (009) depende de esta asignación.

**Prueba independiente**: asignar a dos personas a un evento con inscripciones abiertas, comprobar que reciben el correo 9 y lo ven en "Mis eventos", y quitar a una y comprobar que deja de verlo.

**Escenarios de aceptación**:

1. **Dado** el formulario del evento o "Asignar staff" (en el menú de la fila y en el detalle), **cuando** la administradora o la suplente marca o desmarca personas y guarda, **entonces** la asignación queda guardada y cada alta y cada baja queda en la auditoría.
2. **Dado** un evento con inscripciones abiertas o en curso, **cuando** se asigna a una persona con la cuenta activa, **entonces** recibe el correo 9 con fecha, horario, lugar y el botón "Ver mis eventos". Quien ya estaba asignado no lo recibe otra vez.
3. **Dado** un borrador, **cuando** se asigna a una persona, **entonces** no recibe correo ni ve el evento; al abrir las inscripciones, todos los asignados con la cuenta activa reciben el correo 9 y lo ven en "Mis eventos" (FR-021).
4. **Dado** un evento finalizado o cancelado, **cuando** alguien intenta cambiar su staff, **entonces** se rechaza.
5. **Dado** una persona de staff, **cuando** abre su página inicial, **entonces** ve "Mis eventos" (diseños `S01` y `MS01`) solo con los eventos asignados: primero en curso, después próximos y al final los anteriores. Los próximos dicen "Aún no comienza" y los finalizados "Ya no tienes acceso a los datos de este evento."
6. **Dado** una persona de staff sin eventos, **cuando** abre "Mis eventos", **entonces** ve un estado vacío que explica que ahí aparecerán.
7. **Dado** una suplente vigente que también está asignada a eventos, **entonces** su menú tiene "Eventos" y "Mis eventos", y "Mis eventos" muestra solo sus asignaciones.
8. **Dado** la administradora en "Invitar staff", **cuando** marca eventos en "Asignar a eventos (opcional)" (borradores y con inscripciones abiertas) y envía la invitación, **entonces** la persona queda invitada y asignada en una sola operación y recibe solo el correo 3.
9. **Dado** una persona invitada con eventos asignados, **cuando** activa su cuenta, **entonces** "Tu cuenta está lista" muestra el bloque "Te asignaron a" (diseños `S08` y `MS08`).
10. **Dado** la lista de staff, **entonces** cada cuenta muestra en "Eventos asignados" las fechas de sus eventos sin terminar ni cancelar ("30 oct · 27 nov"), o "—" si no tiene.
11. **Dado** una invitación con eventos asignados, **cuando** se cancela, **entonces** sus asignaciones también se eliminan.
12. **Dado** una cuenta de staff con eventos asignados, **cuando** la administradora la desactiva, **entonces** se aplica FR-026, la ventana de confirmación lo avisa y cada baja queda en la auditoría.
13. **Dado** una persona de staff sin suplencia vigente o un padre, **cuando** intenta cambiar el staff de un evento, **entonces** recibe 403. Un padre y la administradora tampoco pueden abrir "Mis eventos".

---

### Historia de usuario 4 - Cambiar un evento con inscripciones abiertas (Prioridad: P2)

Si cambia algo después de abrir inscripciones, la administradora lo edita y las familias inscritas se enteran de los cambios importantes.

**Por qué esta prioridad**: es frecuente, pero el flujo básico funciona sin ella.

**Prueba independiente**: cambiar el lugar de un evento con inscripciones abiertas y comprobar que el correo 8 muestra el lugar anterior y el nuevo; cambiar solo la temática y comprobar que no se envía nada.

**Escenarios de aceptación**:

1. **Dado** un evento con inscripciones abiertas, **cuando** cambian la fecha, el horario o el lugar, **entonces** los padres de los menores confirmados y en lista de espera reciben un solo correo 8 con lo que cambió, el dato anterior y el nuevo. Un padre con varios hijos en el evento recibe uno. El staff asignado con la cuenta activa también lo recibe.
2. **Dado** el mismo evento, **cuando** solo cambian el nombre, la temática, qué llevar o el cupo, o no cambia nada, **entonces** no se envía el correo 8.
3. **Dado** un evento con confirmados, **cuando** intenta bajar el cupo por debajo de ese número, **entonces** no se guarda y el error dice cuántos confirmados hay. Subir el cupo no promueve a nadie.
4. **Dado** un evento con inscripciones abiertas, **cuando** intenta dejar vacíos la fecha, el horario, el lugar o el cupo, **entonces** no se guarda.
5. **Dado** un evento en curso, **entonces** solo se puede cambiar su staff; finalizado o cancelado, no se puede cambiar nada. El servidor rechaza cualquier otro intento.

---

### Historia de usuario 5 - Cancelar un evento (Prioridad: P2)

La administradora cancela un evento con inscripciones abiertas y puede escribir un mensaje para las familias.

**Por qué esta prioridad**: ocurre poco, pero cuando ocurre hay que avisar a las familias.

**Prueba independiente**: cancelar un evento con mensaje y comprobar el correo 6, el estado "Cancelado" y que el evento desaparece de la lista de los padres.

**Escenarios de aceptación**:

1. **Dado** un evento con inscripciones abiertas, **cuando** presiona "Cancelar evento", **entonces** se le pide confirmación, con un campo opcional para el mensaje y la advertencia de que no se puede deshacer.
2. **Dado** la confirmación, **cuando** acepta, **entonces** el evento pasa a "Cancelado", se guardan el momento y el mensaje, queda en la auditoría y los padres de confirmados y lista de espera reciben el correo 6, con el mensaje si lo hay, igual que el staff asignado con la cuenta activa.
3. **Dado** un evento cancelado, **entonces** los padres ya no lo ven; la administradora lo encuentra en "Todos" y ve su mensaje en el detalle; el staff asignado lo ve como "Cancelado" en "Mis eventos".
4. **Dado** un evento en borrador, en curso, finalizado o ya cancelado, **cuando** alguien intenta cancelarlo, **entonces** se rechaza.
5. **Dado** una persona de staff sin suplencia vigente o un padre, **cuando** intenta cancelar un evento o abrir sus inscripciones, **entonces** recibe 403.

---

### Casos límite

- **Dos personas editan el mismo evento a la vez** (administradora y suplente): cada acción vuelve a revisar el estado al guardar. Si otra persona ya lo canceló o lo abrió, no se aplica una regla del estado anterior.
- **Pasa la fecha y el evento nunca comenzó**: sigue con inscripciones abiertas para la administradora, que puede cambiar la fecha o cancelarlo; los padres dejan de verlo.
- **Editar un evento cuya fecha ya pasó**: se puede guardar sin cambiar la fecha; si se cambia, la nueva no puede haber pasado.
- **Cambia la fecha de un evento con el nombre automático**: el nombre se actualiza ("Evento del 27 de noviembre" pasa a "Evento del 4 de diciembre"). Un nombre escrito a mano no se toca.
- **Falla el envío a una dirección**: los demás correos se envían y el cambio del evento no se deshace. La falla queda registrada sin la dirección ni datos personales.
- **Dos eventos en la misma fecha o mes**: se permite; "un evento por mes" es la costumbre, no una regla.
- **No hay staff que asignar**: el formulario lo dice y el evento se puede guardar y abrir sin staff.
- **Texto con código o etiquetas** en nombre, temática, qué llevar, lugar o mensaje: se muestra como texto, en pantalla y en los correos, y conserva los saltos de línea.

## Requisitos *(obligatorio)*

### Requisitos funcionales

**Datos y edición**

- **FR-001**: La administradora y la suplente vigente DEBEN poder crear, ver, editar, eliminar, abrir y cancelar eventos, y asignarles staff. El staff y los padres, no. Se comprueba en el servidor en cada petición.
- **FR-002**: Un evento DEBE tener fecha y cupo desde el borrador. Hora de inicio, hora de fin, lugar, temática y actividades, y qué llevar pueden quedar vacíos en borrador.
- **FR-003**: Si el nombre queda vacío, el sistema DEBE usar "Evento del <día> de <mes>". Mientras el nombre sea el automático, sigue a la fecha.
- **FR-004**: La fecha DEBE ser hoy o posterior al crear el evento, al cambiarla y al abrir inscripciones. La hora de fin DEBE ser posterior a la de inicio, y se escriben las dos o ninguna. El cupo es un entero de 1 a 999.
- **FR-005**: Las reglas de edición DEBEN ser las de `docs/estados-del-evento.md`: borrador, todo; inscripciones abiertas, todo, sin dejar vacíos fecha, horario, lugar ni cupo; en curso, solo el staff; finalizado y cancelado, nada.
- **FR-006**: El cupo NO DEBE quedar por debajo del número de confirmados. Subirlo no promueve a nadie.
- **FR-007**: Solo un borrador se puede eliminar, con confirmación. Se borra de forma definitiva junto con sus asignaciones.

**Transiciones**

- **FR-008**: Las únicas transiciones de la 007 son borrador → inscripciones abiertas e inscripciones abiertas → cancelado. Cualquier otra se rechaza sin cambiar datos.
- **FR-009**: Abrir inscripciones DEBE exigir fecha, horario, lugar y cupo, pedir confirmación (o la casilla "Abrir inscripciones al guardar") y guardar el momento.
- **FR-010**: Cancelar DEBE pedir confirmación, aceptar un mensaje opcional de hasta 1,000 caracteres y guardar el momento y el mensaje. No se puede deshacer.
- **FR-011**: Dos peticiones simultáneas NO DEBEN repetir una transición ni sus correos.

**Lista y detalle de la administradora**

- **FR-012**: "Eventos" DEBE estar en el menú de la administradora y la suplente.
- **FR-013**: Los filtros DEBEN ser "Próximos y en curso" (borrador, inscripciones abiertas y en curso; es el inicial), "Finalizados" y "Todos", cada uno con su número. Los cancelados aparecen solo en "Todos".
- **FR-014**: El orden DEBE ser: en curso, después los próximos por fecha ascendente y al final los finalizados y cancelados por fecha descendente.
- **FR-015**: Cada fila DEBE mostrar los datos del diseño `04` y un menú con solo las acciones permitidas para su estado: borrador, "Editar", "Abrir inscripciones", "Asignar staff" y "Eliminar"; inscripciones abiertas, "Editar", "Asignar staff" y "Cancelar evento"; en curso, "Asignar staff"; finalizado y cancelado, solo ver.
- **FR-016**: El detalle DEBE mostrar nombre, estado, fecha, horario, lugar, cupo, confirmados, lista de espera, temática, qué llevar, staff asignado y, si se canceló, el mensaje, con las mismas acciones que la fila. La 008, la 009, la 011 y la 012 agregan ahí sus apartados.

**Staff**

- **FR-017**: Se DEBE poder asignar a cuentas de staff activas o con la invitación sin aceptar (estas con la indicación "Invitación enviada"). No a cuentas desactivadas, de padres ni de la administradora.
- **FR-018**: Una persona DEBE estar asignada como máximo una vez a cada evento, y un evento puede quedar sin staff en cualquier estado.
- **FR-019**: Quitar a una persona DEBE surtir efecto en su siguiente petición. No envía correo.
- **FR-020**: Una persona con la invitación sin aceptar NO DEBE recibir el correo 9; ve sus eventos al activar la cuenta.
- **FR-021**: El staff NO DEBE ver los borradores en "Mis eventos" ni recibir el correo 9 por ellos: el correo se envía a todos los asignados al abrir inscripciones.
- **FR-022**: "Mis eventos" DEBE ser la página inicial del staff y estar en su menú y en el de la suplente. Depende de que la cuenta sea de staff, no de su rol efectivo, y muestra solo sus asignaciones, sin datos ni nombres de menores.
- **FR-023**: "Staff" DEBE mostrar la columna "Eventos asignados" con los eventos en borrador, con inscripciones abiertas y en curso.
- **FR-024**: "Invitar staff" DEBE permitir elegir eventos en borrador o con inscripciones abiertas; invitar y asignar es una sola operación.
- **FR-025**: "Tu cuenta está lista" DEBE mostrar "Te asignaron a" con los eventos que la persona puede ver en "Mis eventos"; sin eventos, el bloque no aparece.
- **FR-026**: Al desactivar una cuenta de staff, el sistema DEBE quitarla, en la misma operación, de los eventos en borrador y con inscripciones abiertas, y conservarla en los que están en curso, finalizados o cancelados. Reactivarla no devuelve las asignaciones. La confirmación de "Desactivar" lo avisa.

**Padres**

- **FR-027**: "Eventos" DEBE estar en el menú de los padres con el correo verificado y mostrar solo eventos en curso y con inscripciones abiertas cuya fecha no ha pasado. "Hoy" agrupa los de la fecha actual y los que están en curso.
- **FR-028**: Cada evento DEBE mostrar los lugares disponibles (cupo menos confirmados, nunca negativo), sin decir quién está inscrito.

**Correos**

- **FR-029**: Los correos 4, 6, 8 y 9 DEBEN tener el asunto y el contenido de `docs/correos.md` y el formato común de los correos. No incluyen datos de menores.
- **FR-030**: Los correos 4, 6, 8 y 9 DEBEN enviarse por separado a cada persona, después de guardar el cambio y sin hacer esperar a quien lo hizo. Una falla no detiene los demás envíos ni deshace el cambio.
- **FR-031**: El correo 4 DEBE enviarse solo a padres con el correo verificado y los avisos activados. Los correos 6 y 8 se envían a los padres con hijos confirmados o en lista de espera aunque tengan los avisos desactivados, porque tratan de un evento en el que están inscritos.
- **FR-032**: Los correos 6 y 8 DEBEN enviarse también al staff asignado con la cuenta activa, con el botón "Ver mis eventos" en el 8.
- **FR-033**: Las operaciones que se pueden repetir y envían correos 8 o 9 (editar y asignar staff) DEBEN contar en el límite de 30 envíos por hora por cuenta de la 003, una vez por operación. Al superarlo no se guarda nada y aparece el aviso "Espera unos minutos".

**Auditoría, seguridad e interfaz**

- **FR-034**: DEBEN quedar en la auditoría, en la misma operación: evento creado, editado (campos con su valor anterior y nuevo), eliminado, inscripciones abiertas, evento cancelado, staff asignado y staff quitado, con el rol efectivo de quien actuó.
- **FR-035**: Los códigos del evento para la entrada y la salida (que usará la 012) DEBEN generarse al crearlo, no poder adivinarse y no aparecer en pantallas, correos ni auditoría.
- **FR-036**: Las pantallas DEBEN seguir los diseños de la sección 007 en 360 px y en escritorio, con los componentes existentes, salvo las diferencias de FR-037.
- **FR-037**: Diferencias con los diseños, justificadas:
  - "Crear evento" y "Editar evento" son páginas propias también en escritorio, con el mismo contenido y orden de los diseños `05` y `05b`. El formulario es largo y así los errores, "atrás" y recargar funcionan bien; en el celular el diseño `M05` ya ocupa toda la pantalla.
  - Se agrega "Qué llevar" (lo pide `docs/disenos/indice.md`).
  - La lista de la administradora no tiene diseño móvil: cada fila se vuelve una tarjeta, como en "Staff".
  - Los finalizados muestran "—" en lugar de "23 asistieron" hasta la 009.
  - "Ver y confirmar" y "Ver y apuntarme" (008), "Ir al día del evento", "Entrar al evento", "Ver mensaje de acceso cerrado", los conteos de llegadas y "Evento en curso" (009) no aparecen hasta que exista su página. "Entrar al evento" sí se muestra deshabilitado en "Aún no comienza", como en el diseño.
  - El detalle no muestra códigos QR (012), menores ni lista de espera (008 y 009).
  - Se agrega "Eliminar" en los borradores y las etiquetas "Cancelado", que no están en los diseños.

### Entidades clave

- **Evento**: taller de un solo día, con los campos de `docs/modelo-de-datos.md`, su estado y el momento de cada transición.
- **Estado del evento**: borrador, inscripciones abiertas, en curso, finalizado o cancelado. "Lleno" no es un estado; se calcula.
- **Asignación de staff**: relación entre un evento y una cuenta de staff, única por pareja.

## Criterios de éxito *(obligatorio)*

### Resultados medibles

- **SC-001**: La administradora crea un evento completo y abre sus inscripciones en menos de 3 minutos, en celular o escritorio.
- **SC-002**: Al abrir inscripciones, el 100 % de los padres verificados con avisos activados recibe exactamente un correo, y ninguno de los demás.
- **SC-003**: Quien abre, edita o cancela un evento ve el resultado en menos de 3 segundos aunque haya 300 padres por avisar.
- **SC-004**: El 100 % de los intentos de staff y padres sobre acciones de la administradora se rechazan sin cambiar datos.
- **SC-005**: Ninguna pantalla ni correo de la 007 contiene datos de menores.
- **SC-006**: Ningún borrador es visible para los padres en ninguna circunstancia.
- **SC-007**: Cada criterio de aceptación tiene al menos una prueba automática, incluidas las de acceso denegado.

## Supuestos

No vienen de los documentos; se dan por buenos si no hay comentarios en la revisión:

- **S-01**: el nombre es opcional y se genera a partir de la fecha (FR-003).
- **S-02**: "Crear" y "Editar" son páginas y no ventanas (FR-037).
- **S-03**: los cancelados solo aparecen en "Todos" (FR-013).
- **S-04**: un evento con la fecha pasada que nunca comenzó deja de verse para los padres (FR-027).
- **S-05**: las invitaciones sin aceptar se pueden asignar, como en el diseño `11` (FR-017).
- **S-06**: quitar a una persona de un evento no envía correo, porque el catálogo no tiene uno (FR-019).
- **S-07**: la 007 funciona sin inscripciones y la 008 las conecta (ver "Lo que depende de la 005 y la 008").
- **S-08**: el botón del correo 4 lleva a la lista de eventos hasta que la 008 cree el detalle para padres.
- **S-09**: el escenario demo agrega eventos en los cinco estados, con staff asignado, en su propio seeder.

## Dependencias

- **001 y 002**: layouts, componentes, menú, auditoría, modo demo, layout de correos y "Mi cuenta" (para desactivar los avisos).
- **003**: rol efectivo, cuentas de staff y su estado, límite de envíos y las pantallas "Staff", "Invitar staff" y "Tu cuenta está lista", que la 007 modifica.
- **008**: conectará los confirmados, la lista de espera y los padres por avisar, y agregará los botones y el detalle para padres.
- **009**: agregará comenzar y finalizar, y el acceso del staff a los datos.
- **012**: usará los códigos de entrada y salida.
- **Documentos globales**: `docs/correos.md`, `docs/estados-del-evento.md` y `docs/decisiones-funcionales.md` ya incluyen al staff como destinatario de los correos 6 y 8 (2026-12-29).
