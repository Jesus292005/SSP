# Administradora

La administradora es la encargada del programa: organiza los eventos y administra las cuentas.

## Tu primera contraseña

Tu cuenta la crea quien instala el sistema. Al crearla recibes el correo **"Crea una nueva contraseña"**:

1. Toca "Crear nueva contraseña". El enlace vence en 60 minutos y sirve una sola vez.
2. Escribe tu contraseña dos veces (mínimo 8 caracteres) y guárdala.
3. Inicia sesión con tu correo y esa contraseña.

Si el enlace venció o no te llegó, usa **"¿Olvidaste tu contraseña?"** en "Iniciar sesión" con tu correo (ver [Recuperar tu contraseña](comunes.md#recuperar-tu-contrasena)).

**Por ahora** no hay una pantalla para cambiar tu contraseña ni tus datos: para cambiar la contraseña, usa también "¿Olvidaste tu contraseña?".

## Entrar

Ver [Lo común a todos](comunes.md#entrar-al-sistema). Al entrar llegas a **Inicio** (`/administracion`). Debajo de los logotipos, el menú dice "FIAD · UABC", y junto a tu nombre aparece "Encargada del programa".

## Tu página inicial

Por ahora es provisional: muestra "Tu página está en preparación". Aquí aparecerán el resumen del evento en curso, los próximos eventos y tus pendientes cuando esa funcionalidad esté lista. Mientras tanto, usa **Eventos** y **Staff** en el menú.

## Eventos

En el menú, **Eventos** muestra los eventos con su fecha, lugar, horario, estado, cupo, lista de espera y staff asignado. Arriba eliges cuáles ver: **Próximos y en curso**, **Finalizados** o **Todos** (los cancelados solo aparecen en "Todos"). En el celular, cada evento es una tarjeta.

| Estado | Qué significa | Quién lo ve |
|---|---|---|
| **Borrador** (gris) | Lo estás preparando. | Solo la administradora y la suplente. |
| **Inscripciones abiertas** (azul) | Las familias ya pueden verlo. | También los padres y el staff asignado. |
| **En curso** (verde) | Es el día del evento. | También los padres y el staff asignado. |
| **Finalizado** (gris) y **Cancelado** (rojo) | Ya no se puede cambiar. | El staff asignado lo conserva en "Mis eventos"; los padres ya no lo ven. |

Al lado de cada evento hay un botón principal y, si hay más opciones, un menú **"···"**. Solo aparece lo que se puede hacer según el estado.

### Crear un evento

1. Toca **Crear evento**.
2. Escribe al menos la **fecha** y el **cupo**. Lo demás lo puedes completar después: nombre, temática, qué llevar, horario, lugar y staff.
3. Toca **Guardar**.

- Si dejas vacío el nombre, el evento se llama "Evento del 27 de noviembre" y el nombre cambia solo si cambias la fecha.
- La fecha no puede haber pasado. El horario lleva inicio y fin, o ninguno de los dos.
- El evento se guarda como **borrador**: nadie más lo ve y no se envía ningún correo.

### Abrir inscripciones

Hace visible el evento para las familias. Puedes hacerlo de dos maneras: en el menú "···" con **Abrir inscripciones**, o al crear o editar un borrador marcando **"Abrir inscripciones al guardar"**.

Para abrirlas, el evento necesita **fecha, horario, lugar y cupo**. Si falta algo, llegas a "Editar" con esos campos marcados. Al abrir se envían:

- **"Nuevo evento"** a los padres con el correo verificado y los avisos activados.
- **"Te asignaron al…"** al staff asignado con la cuenta activa.

No se puede regresar un evento a borrador. Los correos salen solos en segundo plano: no tienes que esperar en la página.

### Editar un evento

Se puede editar un borrador o un evento con inscripciones abiertas. Con inscripciones abiertas, no puedes dejar vacíos el horario ni el lugar, y el cupo no puede ser menor que los confirmados.

Si cambias la **fecha, el horario o el lugar** de un evento abierto, el staff asignado y los padres con hijos inscritos reciben **"Cambio en el…"** con el dato anterior y el nuevo. Si cambias otra cosa, no se envía correo.

### Asignar staff

Elige a las personas al crear o editar el evento, o en el menú "···" con **Asignar staff** (también con el evento en curso). Aparecen las cuentas activas y las que tienen la invitación enviada.

- En un borrador, el staff se entera cuando abres las inscripciones. En un evento abierto o en curso, a quien agregas le llega el correo en ese momento.
- Una persona con la invitación sin aceptar no recibe ese correo: ve sus eventos al activar la cuenta.
- A quien quitas deja de aparecerle el evento. No se le envía correo.

### Cancelar o eliminar

- **Cancelar evento** (con inscripciones abiertas): puedes escribir un mensaje opcional. El staff asignado y los padres con hijos inscritos reciben **"Se canceló el…"** con tu mensaje. No se puede deshacer.
- **Eliminar** (solo borradores): borra el evento después de confirmarlo. No se envía correo.

**Por ahora** el cupo muestra 0 confirmados: la inscripción de los menores llega con la siguiente funcionalidad.

## Staff

En el menú, **Staff** muestra a las personas que apoyan en los eventos y el estado de su cuenta. Arriba está el apartado **Suplencias** y abajo la lista de cuentas. En el celular, cada cuenta es una tarjeta con sus botones abajo.

### La lista

Cada cuenta muestra su nombre, su correo y una etiqueta:

| Etiqueta | Qué significa | Texto de abajo |
|---|---|---|
| **Activa** (verde) | Ya activó su cuenta y puede entrar. | "Activada el 12 ago 2026, 18:40 · con contraseña" |
| **Invitación enviada** (azul) | Le llegó la invitación, pero todavía no la acepta. | "Enviada el 28 oct 2026 · aún sin activar". Si la invitación pasó de 7 días, agrega "· venció". |
| **Desactivada** (gris) | No puede entrar. | "Desactivada el 3 sep 2026" |

**Eventos asignados** muestra las fechas de sus eventos en borrador, con inscripciones abiertas y en curso.

Primero aparecen las activas, luego las invitaciones y al final las desactivadas; dentro de cada grupo, por apellido paterno. Todas las horas son de Tijuana.

### Invitar staff

1. Toca **Invitar staff**.
2. Escribe nombre(s), apellido paterno, apellido materno (opcional) y correo.
3. Si quieres, marca los eventos en los que va a apoyar (borradores o con inscripciones abiertas).
4. Toca **Enviar invitación**.

La persona recibe el correo **"Te invitaron como staff del programa"** con el botón "Activar mi cuenta" y puede activarla con Google o con una contraseña. Con Google, tiene que usar la cuenta del correo que escribiste. El enlace vence en 7 días y sirve una sola vez. Si el correo ya tiene una cuenta (de cualquier rol), la ventana te lo indica. Si el servidor de correo falla, no se guarda nada y la ventana se vuelve a abrir con lo que escribiste, para que lo intentes de nuevo.

### Reenviar o cancelar una invitación

En una cuenta con **Invitación enviada**:

- **Reenviar invitación** envía un correo nuevo con otro enlace de 7 días. El enlace anterior deja de servir. Sirve también si la invitación ya venció.
- **Cancelar invitación** borra la cuenta después de confirmarlo. Su enlace deja de servir y puedes volver a invitar ese correo. No se envía ningún correo.

### Editar una cuenta

**Editar** está en todas las cuentas. Puedes cambiar el nombre y los apellidos.

- El **correo** solo se puede cambiar mientras la invitación no se acepta. Si lo cambias, la invitación se reenvía al correo nuevo y el enlace anterior deja de servir.
- En una cuenta activa, **Enviar correo para restablecer la contraseña** le manda el correo "Crea una nueva contraseña" (el enlace vence en 60 minutos). Úsalo si la persona olvidó su contraseña.

### Desactivar y reactivar

- **Desactivar** (en las cuentas activas) pide confirmación. La persona ya no puede entrar y sus sesiones abiertas se cierran en ese momento. Si tenía permisos de administradora, también los pierde, y la confirmación te lo avisa. También se le quita de los eventos que no han comenzado.
- **Reactivar** (en las desactivadas) le devuelve el acceso con la misma contraseña. Los permisos de administradora y los eventos que tenía no vuelven: si los necesita, dáselos otra vez.

Ninguna de las dos envía correo. Si intenta entrar con la cuenta desactivada, verá "Tu cuenta está desactivada. Comunícate con la administradora del programa."

### Límite de correos

Puedes enviar hasta **30 correos por hora** sumando "Reenviar invitación", "Enviar correo para restablecer la contraseña" y los cambios de correo de una invitación. También cuentan editar un evento y asignar staff cuando envían correos: una vez por operación, sin importar cuántas personas los reciban. Al llegar al límite verás "Espera unos minutos" y no se envía ni se guarda nada. Las invitaciones nuevas y los cambios solo de nombre no cuentan.

## Suplencias

Una **suplente** es una persona de staff a la que das permisos de administradora durante un periodo, por ejemplo cuando no vas a estar.

### Dar permisos de administradora

1. En la lista, toca **Dar permisos de administradora** en una cuenta activa.
2. Elige el **inicio** y el **fin** (hora de Tijuana). El inicio no puede estar en el pasado; puede ser "ahora mismo".
3. Toca **Dar permisos**.

La persona recibe el correo **"Tienes permisos de administradora"** con el periodo. Puede haber varias suplentes a la vez, pero una misma persona no puede tener dos periodos que se crucen.

Durante el periodo, la suplente ve las páginas de administración con "Suplente" debajo de su nombre. Puede hacer todo lo de la administradora, **salvo** nombrar suplentes, gestionar las cuentas de staff y consultar la auditoría: en "Staff" ve la lista y las suplencias, sin botones. Los permisos empiezan y terminan solos, sin que tengas que hacer nada.

### El apartado Suplencias

Muestra las suplencias **programadas** (todavía no empiezan) y **vigentes**, con su periodo. Las que ya vencieron o quitaste no aparecen (quedan en la auditoría).

**Quitar** termina la suplencia en ese momento, después de confirmarlo: la persona pierde los permisos en su siguiente clic. No se envía correo. Desactivar la cuenta también quita sus suplencias.

## Auditoría

En **Auditoría** ves quién hizo qué en el sistema y cuándo, de lo más reciente a lo más antiguo. Solo tú puedes verla: las suplentes no. Los registros no se pueden cambiar ni borrar.

Cada registro dice la fecha y hora, la persona, el rol con el que actuó ("Suplente" si tenía permisos de administradora), la acción y sobre qué fue. **Tócalo** para ver el detalle: qué cambió y desde qué dirección IP.

- **"El valor no se guarda por privacidad"**: de los datos personales solo se registra qué campo cambió, no lo que decía.
- **"Cuenta eliminada"**: la persona ya no tiene cuenta. **"Sin cuenta"**: alguien intentó entrar con un correo que no está registrado. **"Sistema"**: no lo hizo una persona.

### Buscar en la auditoría

- Elige una **persona**, una **acción** (o un grupo completo, como "Eventos: todas") y las fechas **Desde** y **Hasta**, solas o juntas, y toca **Filtrar**. Las dos fechas incluyen el día completo.
- **Quitar filtros** vuelve a mostrar todo.
- En el detalle de un registro, **Ver todo lo de este evento** (o de esta cuenta) muestra su historia completa. Por ejemplo, quién lo creó, quién cambió el lugar y quién lo canceló.

## Lo que viene

Las siguientes versiones agregan, entre otras cosas, las inscripciones. Esta sección se completa con cada una.

Ver también: [menú, avisos y confirmaciones](comunes.md).
