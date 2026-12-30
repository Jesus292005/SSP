# Investigación (fase 0): Eventos

**Fecha**: 2026-12-29 · **Especificación**: [spec.md](spec.md) · **Plan**: [plan.md](plan.md)

No quedan puntos por aclarar. Boost no está conectado en este entorno: las firmas del framework se revisaron en `vendor/` (Laravel 13).

## §1. Envío de los correos 4, 6, 8 y 9

**Decisión**: un *job*, `EnviarCorreoACuentas`, recibe el *Mailable* y los identificadores de las cuentas, y envía un correo por cuenta. Se despacha después del `commit` a la conexión de cola `background` de Laravel, que lo ejecuta en un proceso aparte al terminar la respuesta.

- La conexión se lee de `config('mail.cola')` (variable `COLA_DE_CORREOS`, con `background` por defecto y `sync` en las pruebas). No depende de `QUEUE_CONNECTION`, que en los `.env` existentes vale `database` y sin *worker* dejaría los correos sin salir. Nadie tiene que cambiar su `.env`.
- Cada envío atrapa `TransportExceptionInterface` y llama a `report()`: `bootstrap/app.php` ya lo registra con un texto fijo, sin la dirección. Sigue con la cuenta siguiente.
- El *Mailable* lleva solo textos del evento, copiados al momento de guardar. No lleva nombres de personas; el saludo es "Hola:".
- `$tries = 1`: repetir el *job* duplicaría correos.

**Por qué**: FR-030 pide no hacer esperar y no deshacer el cambio si un envío falla. La constitución prohíbe depender de procesos permanentes. Se comprobó en este proyecto: la llamada regresa en 0.01 s y el correo llega a Mailpit desde el proceso aparte.

**Límite conocido**: si el servidor se apaga a mitad del envío, los correos que faltaban no se reintentan. Si al publicar el sistema eso importa, basta `COLA_DE_CORREOS=database` con una tarea programada, sin cambiar código. Se anota en el manual técnico. El servidor debe permitir `proc_open`.

**Alternativas descartadas**:
- Síncrono dentro de la transacción, como la 003: con 300 padres la página tardaría minutos y una falla desharía la apertura.
- Conexión `deferred`: ocupa el proceso web y queda sujeta a su tiempo máximo.
- Un solo correo con copia oculta: los proveedores limitan los destinatarios por mensaje y una dirección mala puede rechazar todo.
- Cola `database` con *worker*: exige un proceso permanente también en desarrollo.

## §2. Lo que conectará la 008

**Decisión**: dos acciones de consulta, resueltas por el contenedor:

- `ContarInscripciones::ejecutar(Collection $eventos): array<int, array{confirmados: int, en_espera: int}>`: recibe varios eventos para que la lista haga una sola consulta. En la 007 devuelve ceros.
- `ObtenerPadresInscritos::ejecutar(Evento $evento): list<int>`: cuentas con hijos confirmados o en lista de espera, sin repetir. En la 007 devuelve una lista vacía.

Las reglas se escriben completas contra estas dos piezas, y las pruebas las sustituyen para simular confirmados e inscritos. La 008 solo cambia el cuerpo de las dos clases. Para que el cupo no falle con dos peticiones a la vez, **la 008 debe bloquear primero la fila del evento** al confirmar, igual que las acciones de la 007.

**Alternativas descartadas**: crear ya la tabla `inscripciones` (es de la 008 y depende de `menores`, de la 005); dejar las reglas para la 008 (obligaría a la otra persona a cambiar las acciones de la 007).

## §3. Estados, bloqueos y concurrencia

**Decisión**: cada acción abre una transacción, bloquea la fila del evento (`lockForUpdate`), vuelve a revisar el estado y después cambia los datos. Si el estado ya no lo permite, lanza `AuthorizationException` (403), como la 003.

- Orden de bloqueo: evento y después cuentas de staff por `id`. `DesactivarCuentaDeStaff` bloquea la cuenta y borra sus filas de `evento_staff`, sin bloquear eventos, así que no hay bloqueo mutuo.
- `EventoPolicy` decide por rol efectivo y estado; la acción repite la revisión del estado con la fila bloqueada.
- Los correos se despachan con `DB::afterCommit()`, para que una transacción revertida no envíe nada. La cola `background` por sí sola no lo garantiza: se ejecutaría aunque la petición termine en una redirección con error.

## §4. Límite de envíos

**Decisión**: `EditarEvento` y `AsignarStaff` usan `LimitarEnviosDeLaAdministradora` (003) solo cuando la operación va a enviar un correo 8 o 9, una vez por operación y dentro de la transacción. Si se alcanzó el límite, se revierte todo. Abrir y cancelar no cuentan, porque ocurren una sola vez por evento.

`AsignarStaff` y `EditarEvento` comparten `SincronizarStaffDelEvento`, que guarda altas y bajas, las audita y devuelve las altas, sin enviar correos. Así una edición que cambia el lugar y agrega staff cuenta una vez.

**Quién recibe qué en una edición**: quien ya estaba asignado recibe el correo 8; quien se agrega en esa misma edición recibe solo el 9, que ya trae los datos nuevos.

## §5. Asignaciones de cuentas desactivadas

**Decisión**: `SincronizarStaffDelEvento` solo compara cuentas activas e invitadas. Una cuenta desactivada que se conserva en un evento en curso (FR-026) no aparece en el formulario y guardar no la quita. `DesactivarCuentaDeStaff` borra sus asignaciones de eventos en borrador e inscripciones abiertas y audita cada baja con `motivo: cuenta_desactivada`.

`CancelarInvitacion` borra la cuenta y la base elimina sus asignaciones en cascada.

## §6. Nombre automático

**Decisión**: `Evento::nombrePorFecha()` da "Evento del 27 de noviembre". No se guarda una marca de "automático": si al editar cambia la fecha y el nombre recibido es igual al automático de la fecha anterior, se recalcula.

## §7. Pantallas

**Decisión**:
- Crear, editar, asignar staff y cancelar son páginas propias. Cancelar necesita un campo de texto con su error, y `<x-confirmacion>` solo admite un texto fijo. Abrir inscripciones y eliminar usan `<x-confirmacion>`.
- `<x-campo>` agrega `tipo="textarea"` y `ejemplo` (el texto de muestra de los diseños), en lugar de un componente nuevo.
- Componentes nuevos: `<x-fecha-de-evento>` (el cuadro "OCT 30", usado en cuatro pantallas) y `<x-menu-de-acciones>` (el botón "···").
- `MenuLateral` marca la opción también en las subpáginas (`ruta.*`), como en el diseño `06`.
- "Mis eventos" reemplaza la página provisional en `/staff` y conserva el nombre de ruta `staff.inicio`, que ya usan la 002 y la 003.

## §8. Fechas y horas

**Decisión**: `fecha` es `date`; las horas son `time` y se tratan como texto `HH:MM`. "Hoy" es la fecha en `America/Tijuana` (003). Un evento cuya hora ya pasó sigue siendo de hoy hasta la medianoche.
