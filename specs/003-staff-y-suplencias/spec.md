# Especificación de la funcionalidad: Staff y suplencias

**Rama de la funcionalidad**: `003-staff-y-suplencias`

**Creada**: 2026-12-17

**Estado**: Borrador

**Entrada**: Descripción del usuario: "Funcionalidad 003-staff-y-suplencias. Antes de escribir, lee CLAUDE.md (incluida la tabla 'Piezas ya disponibles' y los avisos para la 003), la sección 003 de docs/funcionalidades.md, docs/permisos.md, docs/estados-del-evento.md (cuenta de staff y suplencia), docs/modelo-de-datos.md, docs/correos.md (correos 3 y 10) y docs/decisiones-funcionales.md. Las pantallas de referencia están en docs/disenos/ según la sección 003 de docs/disenos/indice.md; las suplencias no tienen diseño. Escribe en español y limítate al alcance de la 003. Lo que no esté definido márcalo para aclarar; no supongas."

**Fuentes**: constitución v1.4.1 ("Permisos efectivos", "Registro de auditoría", "Cuentas y contraseñas"); `docs/funcionalidades.md` (sección 003); `docs/disenos/indice.md` (sección 003); `docs/permisos.md` ("Roles" y "Staff y suplencias"); `docs/estados-del-evento.md` (secciones 6 y 7); `docs/modelo-de-datos.md` (`users`, `invitaciones_staff`, `suplencias`, `registros_auditoria`); `docs/correos.md` (correos 2, 3 y 10); `docs/decisiones-funcionales.md` ("Roles y suplentes" y "Cuentas"); `docs/glosario.md`; `CLAUDE.md` (piezas disponibles y avisos para la 003); `specs/002-acceso-y-cuentas/`.

## Contexto y alcance

Hasta la 002, las cuentas de staff solo existen en el modo demo. Con la 003, la administradora invita por correo a las personas de staff, estas activan su cuenta creando una contraseña, y la administradora las administra desde la sección "Staff": ve su estado, edita sus datos, las desactiva o reactiva y les envía el correo para restablecer la contraseña. Además, la administradora puede nombrar suplentes: personas de staff que, durante un periodo, tienen los permisos operativos de la administradora. El rol con el que actúa cada persona (rol efectivo) se calcula en cada petición, de modo que la suplencia empieza y termina sola.

**Incluye** (según `docs/funcionalidades.md`):

- Invitar staff (enlace de un solo uso que vence en 7 días) y reenviar invitaciones.
- Activar la cuenta con contraseña desde la invitación.
- Lista de staff con el estado de la cuenta y el método de activación.
- Editar, desactivar y reactivar cuentas de staff, y enviarles el correo para restablecer la contraseña.
- Nombrar y quitar suplentes; cálculo del rol efectivo en cada petición.
- Correos 3 (invitación de staff) y 10 (nombramiento como suplente).
- Columnas propias de `users` que le tocan: `estado_staff`, `activada_en`, `metodo_activacion` y `desactivada_en` (aclaración del 2026-12-17); tablas `invitaciones_staff` y `suplencias`.
- Configurar la zona horaria de la aplicación en `America/Tijuana` (decisión global del 2026-12-17).

**No incluye**: asignar staff a eventos, la columna "Eventos asignados" de la lista, la casilla "Asignar a eventos" de la invitación y el bloque "Te asignaron a" de "Tu cuenta está lista" (007); activar la cuenta con Google, "Continuar con Google" y la leyenda "Usa la cuenta de Google de…" (004); pantalla para que la administradora o el staff editen sus propios datos y contraseña (sin funcionalidad asignada, ver nota de `docs/permisos.md`); las pantallas operativas a las que la suplente tendrá acceso (eventos, directorio, vínculos, listas y reportes las crean 006 a 015); consulta del registro de auditoría (016); pantalla inicial real de la administradora y la suplente (015) y del staff (007).

## Aclaraciones

### Sesión 2026-12-17

- P: ¿Dónde se nombran, se ven y se quitan las suplencias, que no tienen diseño? → R: En "Staff". Cada cuenta activa tiene el botón "Dar permisos de administradora", y arriba de la lista hay un apartado con las suplencias programadas y vigentes y su periodo.
- P: ¿Qué se puede editar de una cuenta de staff? → R: Nombre y apellidos. El correo solo se puede cambiar mientras la invitación no se acepta: se reenvía la invitación al correo nuevo y el enlace anterior deja de servir. El correo de una cuenta activa o desactivada no se puede cambiar.
- P: ¿Qué pasa con las suplencias al desactivar una cuenta? → R: Al desactivar, el sistema revoca las suplencias vigentes y programadas de esa persona, y cada revocación queda en la auditoría. Al reactivar la cuenta no vuelven: hay que nombrarla otra vez.
- P: ¿Dónde se guarda la fecha de desactivación que muestra el diseño `11`? → R: En una columna nueva de `users`, `desactivada_en`, que agrega la 003. `docs/modelo-de-datos.md` ya está actualizado.
- P: ¿En qué zona horaria se guardan y se muestran las fechas? → R: La aplicación se configura en `America/Tijuana` (variable `APP_TIMEZONE`), y todas las fechas se guardan y se muestran en esa zona. Es una decisión global: está en las convenciones de `docs/modelo-de-datos.md` y en "Piezas ya disponibles" de `CLAUDE.md`.
- P: ¿Confirmas cómo se trata el acceso de una cuenta de staff desactivada o con la invitación sin aceptar (S-05, S-07 y S-08)? → R: Sí. Al desactivar se cierran sus sesiones en ese momento; con la contraseña correcta, la cuenta desactivada ve "Tu cuenta está desactivada. Comunícate con la administradora del programa."; y "¿Olvidaste tu contraseña?" responde igual, pero no envía el correo 2 a cuentas desactivadas ni sin activar.
- P: ¿Confirmas las reglas de las invitaciones (S-01, S-02, S-03, S-04 y S-16)? → R: Sí. No se pide teléfono; una invitación sin aceptar no se desactiva (el correo mal escrito se corrige en "Editar"); S-02 se cambió después (ver la siguiente respuesta); reenviar invalida los enlaces anteriores; no hay límite de reenvíos ni de correos de restablecer contraseña enviados por la administradora (S-04 se cambió el 2026-12-18, ver "Sesión 2026-12-18"); y un enlace abierto con una sesión iniciada no se consume.
- P: ¿Se puede cancelar una invitación sin aceptar (revisión de S-02)? → R: Sí. Solo la administradora, con "Cancelar invitación" y confirmación. Al cancelarla se anulan sus enlaces y se elimina la cuenta, que nunca se activó; queda en la auditoría como `invitacion.cancelada`. Si hace falta, se invita de nuevo. Las acciones de una invitación enviada son "Editar", "Reenviar invitación" y "Cancelar invitación".
- P: ¿Confirmas las reglas de las suplencias (S-09, S-10 y S-17)? → R: Sí. Una suplencia no se edita (se quita y se nombra otra); el inicio puede ser el momento actual o futuro, no pasado; una persona no puede tener dos suplencias programadas o vigentes que se crucen; y la suplente ve el apartado de suplencias sin "Quitar".
- P: ¿Confirmas cómo se ve el sistema durante una suplencia vigente (S-11)? → R: Sí. La página inicial es la de administración, el menú muestra las opciones de administración permitidas a la suplente, el pie del menú dice "Suplente" y la persona sigue pudiendo abrir las páginas del staff.
- P: ¿Confirmas los correos y el orden de la lista (S-06 y S-13)? → R: Sí. Desactivar, reactivar y quitar una suplencia no envían correo; la lista se ordena por estado (activas, invitaciones enviadas, desactivadas) y, dentro de cada estado, por apellido paterno.

### Sesión 2026-12-18

- P: La constitución ("Cuentas y contraseñas") pide un límite de intentos en la recuperación de contraseña y en el reenvío de correos. ¿Cómo se aplica a "Reenviar invitación" y "Enviar correo para restablecer la contraseña" (revisión de S-04)? → R: Con un límite de 30 envíos por hora por administradora, compartido por las dos acciones, y con el aviso de advertencia de la 002 al superarlo.
- P: ¿Cuenta dentro de ese límite el cambio de correo de una invitación en "Editar"? → R: Sí, porque envía un correo 3 a una dirección nueva cada vez. Un cambio solo de nombre no cuenta.

## Escenarios de usuario y pruebas *(obligatorio)*

### Historia de usuario 1 - Invitar a una persona de staff y que active su cuenta (Prioridad: P1)

La administradora abre "Staff", presiona "Invitar staff", escribe el nombre y el correo de la persona y envía la invitación. La persona recibe el correo "Te invitaron como staff del programa", abre el enlace "Activar mi cuenta", crea su contraseña y entra al sistema como staff.

**Por qué esta prioridad**: sin invitación no hay forma real de crear cuentas de staff (no se registran solas), y sin staff no se pueden operar los eventos de las funcionalidades siguientes.

**Prueba independiente**: como administradora, invitar a un correo nuevo; comprobar en el buzón de prueba que llegó el correo 3; abrir el enlace, crear la contraseña y comprobar que se entra como staff y que la lista de staff muestra la cuenta como "Activa · con contraseña".

**Escenarios de aceptación**:

1. **Dado** la administradora en "Staff", **cuando** presiona "Invitar staff", **entonces** se abre la ventana "Invitar staff" (diseños `12` y `M12`) con los campos de nombre, el correo y el texto informativo "Recibirá un correo para crear su contraseña. Solo verá datos de menores en los eventos asignados y mientras estén en curso."
2. **Dado** la ventana "Invitar staff", **cuando** la administradora escribe datos válidos y un correo que no pertenece a ninguna cuenta y presiona "Enviar invitación", **entonces** se crea una cuenta con rol staff, estado "Invitación enviada" y sin contraseña; se envía el correo 3 con un enlace que vence en 7 días; la administradora ve un aviso de éxito y la nueva fila en la lista; y la invitación queda en la auditoría.
3. **Dado** la ventana "Invitar staff", **cuando** falta un dato obligatorio o el correo no es válido, **entonces** no se crea nada, los errores aparecen junto a cada campo y se conservan los datos escritos.
4. **Dado** un correo que ya pertenece a una cuenta (de cualquier rol), **cuando** la administradora intenta invitarlo, **entonces** no se crea la cuenta ni se envía el correo, y el error aparece junto al campo del correo.
5. **Dado** una persona invitada, **cuando** abre el enlace vigente del correo 3, **entonces** ve "Activa tu cuenta" (diseños `S07` y `MS07`) con su correo fijo ("Es el correo con el que te invitaron; no se puede cambiar"), los campos "Nueva contraseña" y "Confirmar contraseña" y el botón "Crear contraseña y entrar".
6. **Dado** "Activa tu cuenta", **cuando** la persona escribe una contraseña de al menos 8 caracteres repetida igual, **entonces** la cuenta pasa a "Activa", se guardan la fecha de activación y el método "contraseña", el correo queda verificado, el enlace deja de servir, la persona queda con sesión iniciada, ve "Tu cuenta está lista" (diseños `S08` y `MS08`) y la activación queda en la auditoría.
7. **Dado** "Activa tu cuenta", **cuando** la contraseña es demasiado corta o no coincide con la confirmación, **entonces** la cuenta no se activa, el enlace sigue sirviendo y el error aparece junto al campo.
8. **Dado** un enlace de invitación vencido (más de 7 días), ya usado, reemplazado por un reenvío, de una invitación cancelada o alterado, **cuando** se abre o se envía su formulario, **entonces** no se activa nada y la persona ve "Este enlace ya no es válido" (diseños `S09` y `MS09`), con "Ir a iniciar sesión" y la indicación de pedir a la administradora que reenvíe la invitación.
9. **Dado** "Tu cuenta está lista", **cuando** la persona presiona "Ir a mis eventos", **entonces** llega a la página inicial del staff.
10. **Dado** una cuenta de staff con la invitación sin aceptar, **cuando** alguien intenta iniciar sesión con ese correo, **entonces** ve el mensaje genérico de datos incorrectos de la 002.
11. **Dado** una persona con sesión iniciada (de cualquier cuenta), **cuando** abre un enlace de invitación, **entonces** no se activa nada, el enlace sigue sirviendo y la persona va a la página inicial de su rol con un aviso informativo de que debe cerrar sesión para activar otra cuenta.

---

### Historia de usuario 2 - Ver la lista de staff (Prioridad: P1)

La administradora abre "Staff" desde el menú lateral y ve a todas las personas de staff con su nombre, correo y el estado de su cuenta: activa (con la fecha y el método de activación), invitación enviada (con la fecha de envío) o desactivada (con la fecha en que se desactivó), y las acciones disponibles para cada una.

**Por qué esta prioridad**: es la pantalla desde la que se hacen todas las demás acciones de la 003 y la que permite saber quién ya activó su cuenta.

**Prueba independiente**: con cuentas de staff en los tres estados, abrir "Staff" en un celular de 360 px y en escritorio y comprobar que cada fila muestra el estado, la fecha, el método y los botones que corresponden.

**Escenarios de aceptación**:

1. **Dado** la administradora con sesión, **cuando** abre "Staff", **entonces** ve la lista como en los diseños `11` (tabla en escritorio) y `M11` (tarjetas en el celular), con avatar, nombre completo, correo y la etiqueta de estado de cada cuenta.
2. **Dado** una cuenta activa, **entonces** su fila muestra la etiqueta verde "Activa", "Activada el <fecha y hora> · con contraseña" (o "con Google", cuando lo agregue la 004) y los botones "Editar" y "Desactivar".
3. **Dado** una cuenta con la invitación sin aceptar, **entonces** su fila muestra la etiqueta azul "Invitación enviada", "Enviada el <fecha del último envío> · aún sin activar" y los botones "Editar", "Reenviar invitación" y "Cancelar invitación"; si la invitación ya venció, lo indica.
4. **Dado** una cuenta desactivada, **entonces** su fila muestra la etiqueta gris "Desactivada", "Desactivada el <fecha>" y los botones "Editar" y "Reactivar".
5. **Dado** que no hay ninguna cuenta de staff, **cuando** la administradora abre "Staff", **entonces** ve un estado vacío con la acción "Invitar staff".
6. **Dado** una suplente con suplencia vigente, **cuando** abre "Staff", **entonces** ve la misma lista, pero sin "Invitar staff" ni ningún botón de acción (permisos: la suplente ve la lista, pero no gestiona cuentas).
7. **Dado** una persona de staff sin suplencia vigente o un padre, **cuando** intenta abrir "Staff", **entonces** el servidor le niega el acceso (403) y la opción no aparece en su menú.

---

### Historia de usuario 3 - Reenviar o cancelar la invitación (Prioridad: P2)

Si la persona invitada no recibió el correo, lo perdió o el enlace venció, la administradora presiona "Reenviar invitación" en su fila y la persona recibe un correo 3 nuevo. Si la invitación ya no hace falta (por ejemplo, la persona no participará), la administradora la cancela.

**Por qué esta prioridad**: los enlaces vencen en 7 días; sin reenvío, una invitación vencida dejaría a la persona sin forma de entrar. Sin cancelación, las invitaciones que ya no hacen falta se quedarían en la lista con un enlace que todavía sirve.

**Prueba independiente**: invitar, reenviar, comprobar que llegan dos correos 3, que el enlace del primero ya no sirve y que el del segundo activa la cuenta. Invitar a otra persona, cancelar su invitación y comprobar que desaparece de la lista, que su enlace lleva a "Este enlace ya no es válido" y que se puede invitar de nuevo con el mismo correo.

**Escenarios de aceptación**:

1. **Dado** una cuenta con la invitación sin aceptar (vigente o vencida), **cuando** la administradora presiona "Reenviar invitación", **entonces** se envía un correo 3 nuevo con un enlace que vence en 7 días, el enlace anterior deja de servir, la fecha de envío de la fila se actualiza, la administradora ve un aviso de éxito y el reenvío queda en la auditoría.
2. **Dado** una cuenta activa o desactivada, **cuando** alguien envía la petición de reenviar su invitación, **entonces** el sistema la rechaza sin enviar correo.
3. **Dado** una cuenta con la invitación sin aceptar (vigente o vencida), **cuando** la administradora presiona "Cancelar invitación" y confirma, **entonces** sus enlaces dejan de servir, la cuenta se elimina y desaparece de la lista, la administradora ve un aviso de éxito y la cancelación queda en la auditoría como `invitacion.cancelada`; después se puede invitar de nuevo al mismo correo.
4. **Dado** una cuenta activa o desactivada, **cuando** alguien envía la petición de cancelar su invitación, **entonces** el sistema la rechaza y la cuenta no cambia.
5. **Dado** una administradora que ya hizo 30 envíos en la última hora, entre reenvíos de invitación y correos de restablecer contraseña, **cuando** presiona "Reenviar invitación", **entonces** no se envía nada, la invitación no cambia y ve el aviso de advertencia de la 002.

---

### Historia de usuario 4 - Editar, desactivar y reactivar una cuenta de staff (Prioridad: P2)

La administradora corrige los datos de una persona de staff desde "Editar", le envía desde ahí el correo para restablecer su contraseña, desactiva la cuenta de quien ya no participa en el programa y la reactiva si vuelve.

**Por qué esta prioridad**: desactivar es la forma de retirar el acceso a datos de menores a quien deja el programa; es importante para la seguridad, pero no bloquea el arranque del staff.

**Prueba independiente**: editar el nombre de una cuenta activa; enviarle el correo de restablecer contraseña y usarlo; desactivarla y comprobar que ya no puede iniciar sesión y que su sesión abierta se cierra; reactivarla y comprobar que vuelve a entrar con su contraseña.

**Escenarios de aceptación**:

1. **Dado** la administradora, **cuando** presiona "Editar" en una fila, **entonces** ve un formulario con nombre(s), apellido paterno y apellido materno; el correo, editable solo si la invitación no se ha aceptado (en las cuentas activas y desactivadas se muestra sin poder cambiarlo); y, si la cuenta está activa, el botón para enviar el correo de restablecer contraseña.
2. **Dado** el formulario "Editar", **cuando** la administradora guarda datos válidos, **entonces** se guardan, ve un aviso de éxito y el cambio queda en la auditoría con los nombres de los campos modificados; si un dato no es válido, no se guarda nada y el error aparece junto al campo.
2a. **Dado** una cuenta con la invitación sin aceptar, **cuando** la administradora cambia el correo por uno válido que no pertenece a ninguna cuenta y guarda, **entonces** el correo cambia, se envía un correo 3 nuevo a la dirección nueva con un enlace de 7 días, el enlace anterior deja de servir, la fecha de envío de la fila se actualiza y el cambio queda en la auditoría sin guardar el correo anterior ni el nuevo; si el correo ya pertenece a otra cuenta, no cambia nada y el error aparece junto al campo.
2b. **Dado** una cuenta activa o desactivada, **cuando** alguien envía un correo distinto en el formulario "Editar", **entonces** el sistema no cambia el correo.
3. **Dado** una cuenta activa, **cuando** la administradora presiona "Enviar correo para restablecer la contraseña", **entonces** la persona recibe el correo 2 de la 002 (enlace de 60 minutos, un solo uso), la administradora ve un aviso de éxito y el envío queda en la auditoría.
3a. **Dado** una administradora que ya hizo 30 envíos en la última hora, entre reenvíos de invitación y correos de restablecer contraseña, **cuando** presiona "Enviar correo para restablecer la contraseña", **entonces** no se envía nada y ve el aviso de advertencia de la 002.
4. **Dado** una cuenta activa, **cuando** la administradora presiona "Desactivar" y confirma en la ventana de confirmación, **entonces** la cuenta pasa a "Desactivada", se guarda la fecha, se cierran todas sus sesiones abiertas, ya no puede iniciar sesión, ve un aviso de éxito y la desactivación queda en la auditoría.
5. **Dado** una cuenta activa con suplencias vigentes o programadas, **cuando** la administradora la desactiva, **entonces** esas suplencias quedan revocadas en la misma operación (con la fecha y la administradora como quien las revocó), la persona pierde los permisos de suplente y cada revocación queda en la auditoría; la ventana de confirmación avisa que se quitarán sus permisos de administradora.
6. **Dado** una cuenta desactivada, **cuando** la persona intenta iniciar sesión con su contraseña correcta, **entonces** no entra, ve "Tu cuenta está desactivada. Comunícate con la administradora del programa." y el intento queda en la auditoría; con una contraseña incorrecta ve el mensaje genérico de datos incorrectos de la 002.
7. **Dado** una cuenta desactivada, **cuando** la administradora presiona "Reactivar" y confirma, **entonces** la cuenta vuelve a "Activa" conservando su fecha y método de activación originales, sin recuperar las suplencias revocadas al desactivarla, la persona puede volver a iniciar sesión con su contraseña, la administradora ve un aviso de éxito y la reactivación queda en la auditoría.
8. **Dado** una suplente, una persona de staff o un padre, **cuando** intenta editar, desactivar, reactivar, reenviar o cancelar una invitación, invitar o enviar el correo de restablecer contraseña a una cuenta de staff, **entonces** el servidor le niega el acceso (403) y no cambia nada.

---

### Historia de usuario 5 - Nombrar y quitar suplentes (Prioridad: P1)

Cuando la administradora se va a ausentar, nombra suplente a una persona de staff activa indicando la fecha y hora de inicio y de fin. Durante ese periodo, esa persona tiene los permisos operativos de la administradora; al terminar, los pierde sola. La administradora puede quitar una suplencia antes de que termine.

**Por qué esta prioridad**: la constitución exige que el rol efectivo se calcule en cada petición; todas las Policies de las funcionalidades siguientes (eventos, directorio, vínculos, reportes) dependen de saber si una persona actúa como suplente.

**Prueba independiente**: nombrar suplente a una persona de staff con un periodo que empieza en el futuro; comprobar que antes del inicio sigue siendo staff, que durante el periodo tiene los permisos de suplente y que al vencer vuelve a ser staff sin intervención; quitar otra suplencia vigente y comprobar que pierde los permisos de inmediato.

**Escenarios de aceptación**:

1. **Dado** la administradora, **cuando** abre "Staff", **entonces** arriba de la lista ve un apartado con las suplencias programadas y vigentes: la persona, el inicio y el fin del periodo, su estado ("Programada" o "Vigente") y el botón "Quitar". Las suplencias vencidas y revocadas no aparecen. Si no hay ninguna, el apartado lo indica.
2. **Dado** la administradora en "Staff", **cuando** presiona "Dar permisos de administradora" en la fila de una cuenta activa, escribe la fecha y hora de inicio y de fin válidas y guarda, **entonces** se guarda la suplencia, la persona recibe el correo 10 ("Tienes permisos de administradora") con el periodo, la administradora ve un aviso de éxito y el nombramiento queda en la auditoría.
3. **Dado** el formulario de nombrar suplente, **cuando** el fin no es posterior al inicio, el fin ya pasó, falta un dato o la persona elegida no es staff activa, **entonces** no se guarda nada y el error aparece junto al campo.
4. **Dado** una suplencia cuyo inicio todavía no llega (programada), **cuando** la persona hace cualquier petición, **entonces** sigue teniendo solo los permisos de staff.
5. **Dado** una suplencia vigente, **cuando** la persona hace cualquier petición, **entonces** tiene los permisos de suplente de `docs/permisos.md`: en la 003, ver la lista de staff (sin acciones); y todo lo que registre queda en la auditoría con su nombre y el rol efectivo "suplente".
6. **Dado** una suplencia cuyo fin ya pasó (vencida), **cuando** la persona hace su siguiente petición, **entonces** ya tiene solo los permisos de staff, sin que nadie intervenga y aunque tenga la sesión abierta desde antes del fin.
7. **Dado** una suplencia programada o vigente, **cuando** la administradora la quita y confirma, **entonces** queda revocada con la fecha y quién la quitó, la persona pierde los permisos de suplente desde su siguiente petición, la administradora ve un aviso de éxito y la revocación queda en la auditoría.
8. **Dado** dos o más personas de staff, **cuando** la administradora las nombra con periodos que se cruzan, **entonces** las suplencias conviven: puede haber varias suplentes a la vez.
9. **Dado** una suplente (con suplencia vigente), **cuando** intenta nombrar o quitar suplentes, invitar staff o gestionar cuentas de staff, **entonces** el servidor le niega el acceso (403).
10. **Dado** una persona de staff sin suplencia vigente o un padre, **cuando** intenta nombrar o quitar suplentes, **entonces** el servidor le niega el acceso (403).

---

### Casos límite

- **Correo con mayúsculas o espacios** al invitar: se normaliza igual que en la 002 ("Daniel.Castaneda@UABC.edu.mx " es el mismo correo que "daniel.castaneda@uabc.edu.mx").
- **Invitar a alguien que ya es padre**: el correo ya pertenece a una cuenta y la invitación se rechaza (escenario 1.4); una persona no puede tener dos cuentas con el mismo correo.
- **Recuperar contraseña con una invitación sin aceptar**: la persona aún no tiene contraseña; la pantalla responde lo mismo que siempre (002) y no se envía el correo 2, para que la cuenta solo se active con la invitación.
- **Recuperar contraseña con la cuenta desactivada**: la pantalla responde lo mismo que siempre y no se envía el correo 2.
- **Cancelar mientras la persona activa su cuenta**: si la administradora cancela la invitación al mismo tiempo que la persona envía "Activa tu cuenta", solo una de las dos operaciones tiene efecto: o la cuenta queda activa y la cancelación se rechaza, o la cuenta se elimina y la persona ve "Este enlace ya no es válido".
- **Enlace de invitación abierto dos veces a la vez**: si se envían dos formularios de activación con el mismo enlace, solo uno activa la cuenta; el otro ve "Este enlace ya no es válido".
- **Suplencia que vence con la sesión abierta**: la persona puede estar en una página de administración cuando vence; su siguiente petición se resuelve con permisos de staff y, si ya no puede ver esa página, recibe 403.
- **Suplencia que empieza con la sesión abierta**: igual que la anterior, la persona obtiene los permisos de suplente en su siguiente petición, sin volver a iniciar sesión.
- **Varias suplencias de la misma persona**: no puede tener dos suplencias programadas o vigentes que se crucen; el formulario lo rechaza con el error junto a las fechas.
- **La administradora no puede ser suplente**: solo se puede nombrar a cuentas con rol staff y estado activa.
- **Datos personales en direcciones y registros**: el enlace de invitación no lleva el correo ni el nombre de la persona; solo un token, cuyo valor no se guarda (se guarda su huella). Ningún correo ni nombre aparece en registros técnicos ni mensajes de error.
- **Modo demo**: "Entrar como…" funciona con cuentas de staff activas; una suplente del escenario demo entra con sus permisos de suplente si su suplencia está vigente.

## Requisitos *(obligatorio)*

### Requisitos funcionales

**Invitación y activación**

- **FR-001**: Solo la administradora DEBE poder invitar staff. La invitación pide nombre(s), apellido paterno, apellido materno (opcional) y correo; no pide teléfono.
- **FR-002**: El correo DEBE tener formato válido, normalizarse como en la 002 (minúsculas, sin espacios) y no pertenecer a ninguna cuenta existente.
- **FR-003**: Al invitar, el sistema DEBE crear la cuenta con rol staff, estado "Invitación enviada" y sin contraseña, y enviar el correo 3, en una sola operación: si el correo no se puede registrar en la auditoría, no se crea nada. Invitar NO DEBE enviar el correo 1 ("Confirma tu correo").
- **FR-004**: El enlace de invitación DEBE servir una sola vez, vencer 7 días después de enviarse y no contener datos personales; el sistema guarda solo la huella del token, la fecha de vencimiento, la fecha de uso y quién la envió.
- **FR-005**: "Reenviar invitación" DEBE estar disponible solo para cuentas con la invitación sin aceptar (vigente o vencida); envía un correo 3 nuevo con un enlace de 7 días y deja sin efecto los enlaces anteriores de esa cuenta. Comparte con FR-015 un límite de 30 envíos por hora por administradora: al superarlo no se envía nada y la administradora ve el aviso de advertencia de la 002.
- **FR-006**: "Activa tu cuenta" DEBE mostrar el correo de la invitación sin permitir cambiarlo y pedir la contraseña y su confirmación (mínimo 8 caracteres, con el mismo cifrado de contraseñas de la 002).
- **FR-007**: Al activar, el sistema DEBE dejar la cuenta en estado "Activa", guardar la fecha de activación y el método "contraseña", marcar el correo como verificado, marcar el enlace como usado, iniciar sesión con la cuenta (regenerando el identificador de sesión) y mostrar "Tu cuenta está lista" con el botón "Ir a mis eventos", que lleva a la página inicial del staff.
- **FR-008**: Un enlace vencido, usado, reemplazado, de una invitación cancelada o alterado DEBE llevar a "Este enlace ya no es válido", sin activar nada y sin revelar si el correo existe.
- **FR-008a**: Solo la administradora DEBE poder cancelar una invitación sin aceptar (vigente o vencida), con "Cancelar invitación" y confirmación. Al cancelarla, el sistema anula sus enlaces y elimina la cuenta, que nunca se activó. El correo queda libre para invitarlo de nuevo. Las cuentas activas o desactivadas no se pueden cancelar.
- **FR-009**: Una cuenta con la invitación sin aceptar NO DEBE poder iniciar sesión (ve el mensaje genérico de la 002) ni recibir el correo 2: "¿Olvidaste tu contraseña?" responde lo mismo que siempre, pero no lo envía.

**Lista de staff**

- **FR-010**: "Staff" DEBE ser una opción del menú lateral para la administradora y para la suplente con suplencia vigente, y negarse en el servidor (403) a los demás.
- **FR-011**: La lista DEBE mostrar todas las cuentas de staff con avatar, nombre completo, correo, etiqueta de estado (verde "Activa", azul "Invitación enviada", gris "Desactivada") y su detalle: fecha y hora de activación y método; fecha del último envío de la invitación (y si venció); o fecha de desactivación. Se ordena por estado (activas, invitaciones enviadas y desactivadas) y, dentro de cada estado, por apellido paterno.
- **FR-012**: Las pantallas "Activa tu cuenta", "Tu cuenta está lista" y "Este enlace ya no es válido" DEBEN usar el layout de acceso de la 002. "Activa tu cuenta" está disponible solo sin sesión, con el mismo criterio que la 002 aplica a sus pantallas sin sesión (002, FR-009): con una sesión iniciada, el enlace no se consume y lleva a la página inicial del rol con un aviso informativo. "Tu cuenta está lista" se muestra con la sesión recién iniciada.
- **FR-013**: Las acciones de cada fila DEBEN depender del estado: activa → "Editar" y "Desactivar"; invitación enviada → "Editar", "Reenviar invitación" y "Cancelar invitación"; desactivada → "Editar" y "Reactivar". Una invitación sin aceptar no se desactiva: se cancela (FR-008a). La suplente ve la lista y el apartado de suplencias sin "Invitar staff", sin "Quitar" y sin acciones en las filas.

**Edición, desactivación y reactivación**

- **FR-014**: Solo la administradora DEBE poder editar cuentas de staff: nombre(s), apellido paterno y apellido materno (opcional) de cualquier cuenta de staff.
- **FR-014a**: El correo DEBE poder cambiarse solo en cuentas con la invitación sin aceptar, con las reglas de FR-002. Al cambiarlo, el sistema envía un correo 3 nuevo a la dirección nueva con un enlace de 7 días y deja sin efecto los enlaces anteriores (como en FR-005). Ese envío cuenta dentro del límite de FR-005: al superarlo no se guarda ningún cambio y la administradora ve el aviso de advertencia de la 002. El correo de una cuenta activa o desactivada NO DEBE poder cambiarse.
- **FR-015**: Desde "Editar" de una cuenta activa, la administradora DEBE poder enviar a la persona el correo 2 de la 002 (enlace de 60 minutos, un solo uso, que deja sin efecto los anteriores). No aplica el límite de 60 segundos entre correos 2 de la 002; aplica un límite de 30 envíos por hora por administradora que comparte con FR-005.
- **FR-016**: "Desactivar" DEBE pedir confirmación, estar disponible solo para cuentas activas y dejar la cuenta en "Desactivada", guardando la fecha de desactivación (`desactivada_en`) y cerrando en ese momento todas sus sesiones abiertas.
- **FR-017**: Una cuenta desactivada NO DEBE poder iniciar sesión (con contraseña ni, cuando exista, con Google) ni recibir el correo 2; el sistema DEBE comprobarlo en cada inicio de sesión. Si la contraseña es correcta, ve "Tu cuenta está desactivada. Comunícate con la administradora del programa."; si no, el mensaje genérico de la 002. "¿Olvidaste tu contraseña?" responde lo mismo que siempre, pero no envía el correo.
- **FR-018**: "Reactivar" DEBE pedir confirmación, estar disponible solo para cuentas desactivadas y devolver la cuenta a "Activa" conservando su contraseña, su fecha y su método de activación. La fecha de desactivación se borra. Las suplencias revocadas al desactivar no se restauran.
- **FR-019**: Desactivar una cuenta DEBE revocar, en la misma operación, todas sus suplencias vigentes y programadas, guardando la fecha y a la administradora como quien las revocó; cada revocación se registra en la auditoría. La confirmación de "Desactivar" avisa que se quitarán sus permisos de administradora cuando la persona tenga suplencias vigentes o programadas.

**Suplencias y rol efectivo**

- **FR-020**: Solo la administradora DEBE poder nombrar y quitar suplentes. Solo se puede nombrar a cuentas con rol staff y estado activa.
- **FR-020a**: Las suplencias DEBEN gestionarse en "Staff": cada cuenta activa tiene el botón "Dar permisos de administradora", que abre el formulario de inicio y fin; arriba de la lista, un apartado muestra las suplencias programadas y vigentes con la persona, el periodo, el estado y el botón "Quitar".
- **FR-021**: Una suplencia DEBE tener fecha y hora de inicio y de fin, con el inicio en el momento actual o en el futuro (no en el pasado) y el fin posterior al inicio; guarda quién la otorgó. Una persona NO DEBE tener dos suplencias programadas o vigentes cuyos periodos se crucen.
- **FR-022**: El estado de una suplencia (programada, vigente, vencida, revocada) DEBE calcularse a partir de sus fechas y de si fue revocada; no se guarda.
- **FR-023**: El rol efectivo DEBE calcularse en cada petición: una persona de staff con una suplencia vigente actúa como "suplente"; en cualquier otro caso, su rol efectivo es el de su cuenta. Las suplencias empiezan y terminan solas, sin tareas programadas ni intervención manual.
- **FR-024**: La autorización de páginas y acciones DEBE usar el rol efectivo: la suplente tiene los permisos de la columna "Suplente" de `docs/permisos.md`. En la 003 eso significa: ver la lista de staff y entrar a la página inicial de administración. Las demás acciones de esa columna las autoriza cada funcionalidad que las crea (006 a 015) con este mismo cálculo.
- **FR-025**: La suplente NO DEBE poder nombrar ni quitar suplentes, invitar staff, reenviar invitaciones, editar, desactivar ni reactivar cuentas de staff, enviar el correo de restablecer contraseña a un staff ni consultar el registro de auditoría.
- **FR-026**: "Quitar" (en el apartado de suplencias) DEBE pedir confirmación, estar disponible para suplencias programadas o vigentes, y guardar la fecha de revocación y quién la revocó. Ninguna suplencia se puede editar: para cambiar el periodo se quita y se nombra otra. Una suplencia vencida o revocada no se puede quitar.
- **FR-027**: Puede haber varias suplentes con suplencias vigentes a la vez.
- **FR-028**: Durante una suplencia vigente, la página inicial de la persona DEBE ser la de administración, su menú lateral DEBE mostrar las opciones de administración permitidas a la suplente y el pie del menú DEBE decir "Suplente". La persona sigue pudiendo abrir las páginas del staff, porque continúa siendo staff y puede estar asignada a eventos.

**Correos**

- **FR-029**: El correo 3 ("Te invitaron como staff del programa") DEBE incluir quién invita, qué puede hacer el staff, el botón "Activar mi cuenta" y el aviso de que vence en 7 días, con el formato común de los correos de la 002 (logotipos, firma, estilos en línea). Hasta la 004, no menciona Google.
- **FR-030**: El correo 10 ("Tienes permisos de administradora") DEBE incluir quién la nombró, el inicio y el fin del periodo, qué puede hacer como suplente, el aviso de que los permisos vencen solos y el botón "Iniciar sesión".
- **FR-031**: Si falla el envío de un correo 3, 2 o 10 solicitado por la administradora, esta DEBE ver un aviso de error en lugar de la página de error, y la cuenta o suplencia DEBE quedar en un estado desde el que se pueda reintentar (reenviar invitación o volver a enviar el correo).
- **FR-031a**: Desactivar o reactivar una cuenta y quitar una suplencia NO DEBEN enviar correo (el catálogo de `docs/correos.md` no tiene uno para eso).

**Auditoría y privacidad**

- **FR-032**: El sistema DEBE registrar en la auditoría, dentro de la misma operación: invitación enviada, invitación reenviada, invitación cancelada (`invitacion.cancelada`, sin el nombre ni el correo de la persona), cuenta de staff activada, cuenta de staff editada (solo nombres de campos), correo de una invitación cambiado (sin el correo anterior ni el nuevo), correo de restablecer contraseña enviado por la administradora, cuenta desactivada, cuenta reactivada, suplencia otorgada (con inicio y fin) y suplencia revocada.
- **FR-033**: Todo registro de auditoría hecho por una persona con suplencia vigente DEBE guardar como rol efectivo "suplente".
- **FR-034**: Los intentos de inicio de sesión rechazados por cuenta desactivada o invitación sin aceptar DEBEN quedar en la auditoría como intentos fallidos, sin guardar la contraseña.
- **FR-035**: Ningún correo, nombre ni token DEBE aparecer en direcciones (salvo el token del enlace), mensajes de error ni registros técnicos de la aplicación.

**Fechas y zona horaria**

- **FR-035a**: La aplicación DEBE configurarse en la zona horaria `America/Tijuana`, que se puede cambiar con la variable `APP_TIMEZONE`. Las fechas y horas (activación, desactivación, envío y vencimiento de invitaciones, inicio y fin de las suplencias) se guardan y se muestran en esa zona, y las fechas de inicio y fin de una suplencia se escriben en esa zona.

**Interfaz**

- **FR-036**: Las pantallas DEBEN implementar los diseños de la sección 003 de `docs/disenos/indice.md` en celular (360 px) y escritorio, con los componentes de la 001 y la 002, salvo las diferencias justificadas en FR-037.
- **FR-037**: Diferencias con los diseños, justificadas:
  - "Nombre completo" de "Invitar staff" se divide en nombre(s), apellido paterno y apellido materno, porque `docs/modelo-de-datos.md` los guarda por separado (mismo criterio que la 002).
  - La columna "Eventos asignados" de `11`/`M11`, la sección "Asignar a eventos (opcional)" de `12`/`M12` y el bloque "Te asignaron a" de `S08`/`MS08` no se muestran: asignar staff a eventos es de la 007, que los agrega.
  - "Continuar con Google", el separador "o crea una contraseña" y la leyenda "Usa la cuenta de Google de…" de `S07`/`MS07` no se muestran hasta la 004; "Tu cuenta está lista" y "Este enlace ya no es válido" no mencionan Google hasta entonces.
  - El texto de `S07` "Activa tu cuenta con Google o creando una contraseña" se ajusta a "creando una contraseña" hasta la 004.
  - La fila "Invitación enviada" indica si la invitación ya venció y agrega el botón "Cancelar invitación" (no aparecen en el diseño; aclaración del 2026-12-17).
  - Las filas de cuentas activas agregan el botón "Dar permisos de administradora", y arriba de la lista se agrega el apartado de suplencias (aclaración del 2026-12-17).
  - "Editar", la confirmación de desactivar y reactivar, el formulario "Dar permisos de administradora" y el apartado de suplencias no tienen diseño; se adaptan con los componentes de la 001 (ventana, confirmación, campos y etiquetas de estado).
  - La suplente ve la lista sin botones de acción (no tiene diseño propio).
- **FR-038**: Toda acción que cambia datos DEBE enviarse como formulario protegido y validarse en el servidor; cada permiso "No" de esta funcionalidad DEBE tener una prueba de acceso denegado.

### Entidades clave

- **Cuenta (`User`)**: la 003 agrega, solo para staff, `estado_staff` (`invitacion_enviada`, `activa`, `desactivada`), `activada_en`, `metodo_activacion` (`contrasena`; `google` lo usa la 004) y `desactivada_en` (la fecha que muestra "Desactivada el <fecha>").
- **Estado de la cuenta de staff (`EstadoCuentaStaff`)**: catálogo de la sección 6 de `docs/estados-del-evento.md`.
- **Invitación de staff (`invitaciones_staff`)**: token de un solo uso ligado a una cuenta de staff; guarda la huella del token, el vencimiento (7 días), la fecha de uso y quién la envió.
- **Suplencia (`Suplencia`, tabla `suplencias`)**: periodo en que una persona de staff tiene permisos de suplente; guarda inicio, fin, quién la otorgó y, si se quitó, cuándo y quién. Su estado se calcula.
- **Registro de auditoría**: de la 001; la 003 agrega las acciones de FR-032 y empieza a guardar "suplente" como rol efectivo.

## Criterios de éxito *(obligatorio)*

### Resultados medibles

- **SC-001**: La administradora invita a una persona de staff en menos de 1 minuto, en celular o escritorio.
- **SC-002**: Una persona invitada activa su cuenta y llega a la página inicial del staff en menos de 2 minutos desde que abre el correo, sin ayuda.
- **SC-003**: El 100 % de los enlaces de invitación vencidos, usados, reemplazados, cancelados o alterados se rechazan.
- **SC-004**: El 100 % de los intentos de inicio de sesión de cuentas desactivadas o con la invitación sin aceptar se rechazan, y una cuenta desactivada pierde el acceso en su siguiente petición aunque tuviera la sesión abierta.
- **SC-005**: Una suplencia da los permisos de suplente desde la primera petición posterior a su inicio y los retira desde la primera petición posterior a su fin o a su revocación, sin intervención manual.
- **SC-006**: Cada acción de FR-032 deja exactamente un registro propio en la auditoría, y el 100 % de los registros hechos durante una suplencia vigente guardan el rol efectivo "suplente".
- **SC-007**: Cada criterio de aceptación tiene al menos una prueba automática, incluidas las de acceso denegado para suplente, staff y padre en cada acción reservada a la administradora.

## Supuestos

Los supuestos S-01 a S-17 que no venían de los documentos se confirmaron el 2026-12-17, con S-02 cambiado (y S-04 cambiado el 2026-12-18), (ver "Aclaraciones") y ya están en los requisitos. Quedan como referencia:

- **S-01**: no se pide teléfono al invitar staff (FR-001).
- **S-02** (cambiado el 2026-12-17): una invitación sin aceptar no se desactiva, pero la administradora la puede cancelar con "Cancelar invitación": se anulan sus enlaces, se elimina la cuenta, que nunca se activó, y queda en la auditoría como `invitacion.cancelada`. Un correo mal escrito se corrige en "Editar" (FR-008a, FR-013 y FR-014a).
- **S-03**: reenviar una invitación deja sin efecto la anterior (FR-005).
- **S-04** (cambiado el 2026-12-18): "Reenviar invitación" y "Enviar correo para restablecer la contraseña" comparten un límite de 30 envíos por hora por administradora, que también cuenta el cambio de correo de una invitación en "Editar", con el aviso de advertencia de la 002 (FR-005, FR-014a y FR-015).
- **S-05**: al desactivar se cierran las sesiones abiertas de la cuenta (FR-016).
- **S-06**: desactivar, reactivar y quitar una suplencia no envían correo (FR-031a).
- **S-07**: mensaje propio para la cuenta desactivada con contraseña correcta (FR-017).
- **S-08**: no se envía el correo 2 a cuentas desactivadas ni sin activar (FR-009 y FR-017).
- **S-09**: las suplencias no se editan y su inicio no puede estar en el pasado (FR-021 y FR-026).
- **S-10**: una persona no tiene dos suplencias programadas o vigentes que se crucen (FR-021).
- **S-11**: durante una suplencia vigente, la página inicial y el menú son los de la suplente, que conserva sus páginas de staff (FR-028).
- **S-12**: zona horaria `America/Tijuana` para toda la aplicación (FR-035a).
- **S-13**: orden de la lista de staff (FR-011).
- **S-14**: el correo del staff queda verificado al activar la cuenta, como acordó la 002; el staff no pasa por "Revisa tu correo".
- **S-15**: el escenario del modo demo agrega cuentas de staff en los tres estados y una suplente con suplencia vigente (`docs/decisiones-funcionales.md`, "Demos"), con su propio seeder.
- **S-16**: un enlace de invitación abierto con una sesión iniciada no se consume (FR-012).
- **S-17**: la suplente ve el apartado de suplencias sin "Quitar" (FR-013).

## Dependencias

- **001**: layouts, componentes (`<x-campo>`, `<x-boton>`, `<x-confirmacion>`, `<x-etiqueta-estado>`, `<x-avatar>`, `<x-estado-vacio>`, `<x-avisos-breves>`), `config/menu.php`, acción `RegistrarEnAuditoria`, `User::rolEfectivo()` (que la 003 cambia), modo demo y `DemoUsuariosSeeder` (sus 4 cuentas de staff necesitan estado "activa").
- **002**: layout de acceso, correo 2 y su enlace, layout de correos, acción `CerrarOtrasSesiones`, inicio de sesión (`IniciarSesion` y `RespuestaInicioDeSesion`, que deben rechazar cuentas de staff desactivadas o sin activar), recuperación de contraseña (que no debe enviar el correo 2 a esas cuentas) y normalización del correo. Avisos de `CLAUDE.md` para la 003: no disparar el evento `Registered` al invitar, y cambiar el Gate `acceder-como-rol` para que use el rol efectivo.
- **004**: agregará "Continuar con Google" a "Activa tu cuenta" y el método de activación `google`; un staff desactivado tampoco podrá entrar con Google.
- **007**: agregará la asignación de staff a eventos, la columna "Eventos asignados", la sección "Asignar a eventos" de la invitación, el bloque "Te asignaron a" y la página "Mis eventos". Debe decidir qué pasa con las asignaciones de una cuenta desactivada.
- **006 a 015**: autorizarán las acciones de la suplente con el rol efectivo de la 003.
- **015**: incluirá "invitaciones sin aceptar" en los pendientes del inicio de la administradora.
- **016**: mostrará el rol efectivo "suplente" en la consulta de auditoría.
- **Documentos globales**: `docs/modelo-de-datos.md` ya incluye `desactivada_en` y la convención de zona horaria (2026-12-17). `docs/manual-tecnico/auditoria.md` debe agregar las acciones de FR-032.
- **Zona horaria (FR-035a)**: la 001 y la 002 no dependen de UTC: sus vencimientos (sesión, enlaces firmados, recuperación de contraseña y límites de intentos) se calculan con intervalos relativos o marcas Unix. El plan debe revisar estos puntos: `config/app.php` fija `'UTC'` sin leer `APP_TIMEZONE`; las columnas con valor por defecto de la base (`registros_auditoria.created_at` y `failed_jobs.failed_at`) toman la hora de la sesión de MySQL si la aplicación no envía el valor; los datos locales que ya existen quedan en UTC (se resuelve con `demo:preparar` o `migrate:fresh`); y en `America/Tijuana` hay horario de verano, así que la hora que se repite al atrasar el reloj es ambigua.
