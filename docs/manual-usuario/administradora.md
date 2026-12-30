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

Por ahora es provisional: muestra "Tu página está en preparación". Aquí aparecerán el resumen del evento en curso, los próximos eventos y tus pendientes cuando esas funcionalidades estén listas.

## Staff

En el menú, **Staff** muestra a las personas que apoyan en los eventos y el estado de su cuenta. Arriba está el apartado **Suplencias** y abajo la lista de cuentas. En el celular, cada cuenta es una tarjeta con sus botones abajo.

### La lista

Cada cuenta muestra su nombre, su correo y una etiqueta:

| Etiqueta | Qué significa | Texto de abajo |
|---|---|---|
| **Activa** (verde) | Ya activó su cuenta y puede entrar. | "Activada el 12 ago 2026, 18:40 · con contraseña" |
| **Invitación enviada** (azul) | Le llegó la invitación, pero todavía no la acepta. | "Enviada el 28 oct 2026 · aún sin activar". Si la invitación pasó de 7 días, agrega "· venció". |
| **Desactivada** (gris) | No puede entrar. | "Desactivada el 3 sep 2026" |

Primero aparecen las activas, luego las invitaciones y al final las desactivadas; dentro de cada grupo, por apellido paterno. Todas las horas son de Tijuana.

### Invitar staff

1. Toca **Invitar staff**.
2. Escribe nombre(s), apellido paterno, apellido materno (opcional) y correo.
3. Toca **Enviar invitación**.

La persona recibe el correo **"Te invitaron como staff del programa"** con el botón "Activar mi cuenta". El enlace vence en 7 días y sirve una sola vez. Si el correo ya tiene una cuenta (de cualquier rol), la ventana te lo indica. Si el servidor de correo falla, no se guarda nada y la ventana se vuelve a abrir con lo que escribiste, para que lo intentes de nuevo.

### Reenviar o cancelar una invitación

En una cuenta con **Invitación enviada**:

- **Reenviar invitación** envía un correo nuevo con otro enlace de 7 días. El enlace anterior deja de servir. Sirve también si la invitación ya venció.
- **Cancelar invitación** borra la cuenta después de confirmarlo. Su enlace deja de servir y puedes volver a invitar ese correo. No se envía ningún correo.

### Editar una cuenta

**Editar** está en todas las cuentas. Puedes cambiar el nombre y los apellidos.

- El **correo** solo se puede cambiar mientras la invitación no se acepta. Si lo cambias, la invitación se reenvía al correo nuevo y el enlace anterior deja de servir.
- En una cuenta activa, **Enviar correo para restablecer la contraseña** le manda el correo "Crea una nueva contraseña" (el enlace vence en 60 minutos). Úsalo si la persona olvidó su contraseña.

### Desactivar y reactivar

- **Desactivar** (en las cuentas activas) pide confirmación. La persona ya no puede entrar y sus sesiones abiertas se cierran en ese momento. Si tenía permisos de administradora, también los pierde, y la confirmación te lo avisa.
- **Reactivar** (en las desactivadas) le devuelve el acceso con la misma contraseña. Los permisos de administradora que tenía no vuelven: si los necesita, dáselos otra vez.

Ninguna de las dos envía correo. Si intenta entrar con la cuenta desactivada, verá "Tu cuenta está desactivada. Comunícate con la administradora del programa."

### Límite de correos

Puedes enviar hasta **30 correos por hora** sumando "Reenviar invitación", "Enviar correo para restablecer la contraseña" y los cambios de correo de una invitación. Al llegar al límite verás "Espera unos minutos" y no se envía ni se guarda nada. Las invitaciones nuevas y los cambios solo de nombre no cuentan.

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

## Lo que viene

Las siguientes versiones agregan, entre otras cosas, los eventos, las inscripciones y la consulta de la auditoría. Esta sección se completa con cada una.

Ver también: [menú, avisos y confirmaciones](comunes.md).
