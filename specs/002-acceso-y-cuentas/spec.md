# Especificación de la funcionalidad: Acceso y cuentas

**Rama de la funcionalidad**: `002-acceso-y-cuentas`

**Creada**: 2026-12-17

**Estado**: Borrador

**Entrada**: Descripción del usuario: "Funcionalidad 002-acceso-y-cuentas. Antes de escribir, lee CLAUDE.md, la sección 002 de docs/funcionalidades.md y los documentos de docs/ que apliquen. Las pantallas de referencia están en docs/disenos/ según la sección 002 de docs/disenos/indice.md. Escribe en español y limítate al alcance de la 002. Lo que no esté definido márcalo para aclarar; no supongas."

**Fuentes**: constitución v1.4.0 (secciones "Seguridad", "Registro de auditoría" y "Modo demo"); `docs/funcionalidades.md` (sección 002); `docs/disenos/indice.md` (sección 002); `docs/permisos.md` ("Cuentas y acceso"); `docs/correos.md` (correos 1 y 2); `docs/modelo-de-datos.md` (tabla `users`); `docs/decisiones-funcionales.md` ("Cuentas" y "Datos y campos obligatorios"); `docs/glosario.md`; `specs/001-base-del-proyecto/` (piezas que la 002 reemplaza o reutiliza).

## Contexto y alcance

La 002 abre el sistema a personas reales: hasta ahora (001) solo se entraba con el selector "Entrar como…" del modo demo. Con la 002, la administradora, el staff y los padres entran con su correo y su contraseña; los padres crean su propia cuenta y verifican su correo; cualquiera puede recuperar su contraseña; y los padres administran sus datos de contacto, su contraseña y los avisos de nuevos eventos desde "Mi cuenta".

**Incluye** (según `docs/funcionalidades.md`):

- Inicio y cierre de sesión con correo y contraseña.
- Recuperación de contraseña (enlace de 60 minutos).
- Registro de padres y verificación de correo (enlace de 24 horas).
- Sesiones guardadas en la base de datos, con vencimiento a los 60 minutos de inactividad y límite de intentos.
- Cuenta de la administradora creada al instalar el sistema.
- Redirección a la página inicial de cada rol al iniciar sesión.
- "Mi cuenta" para padres: datos de contacto, contraseña y activar o desactivar los avisos.
- Correos 1 (verificación de correo) y 2 (recuperación de contraseña).
- Columnas propias de `users` que le tocan: `telefono` y `recibe_avisos`.
- La pantalla de iniciar sesión incluye el aviso "Modo demo" que creó la 001.
- Reemplazar las piezas provisionales de la 001: la entrada sin sesión (`/acceso`) y el cierre de sesión del modo demo pasan a ser los reales.

**No incluye**: "Continuar con Google" y la vinculación con Google (004); invitar, activar, desactivar y reactivar cuentas de staff, y las suplencias (003); foto del Tutor 1 y eliminar la cuenta (005); "Mis hijos" y la pantalla inicial real de cada rol (005, 015 y las que correspondan); aviso de privacidad definitivo (pendiente con la encargada).

## Aclaraciones

### Sesión 2026-12-17

- P: ¿La administradora y el staff tienen en la 002 alguna pantalla para cambiar sus datos y su contraseña? → R: No. En la 002, "Mi cuenta" es solo para padres; la administradora y el staff cambian su contraseña con "Recuperar contraseña". Su pantalla para editar datos y contraseña llega en una funcionalidad posterior, que falta asignar.
- P: ¿Qué pasa cuando un padre cambia su correo en "Mi cuenta"? → R: Se pide su contraseña actual y hay que verificar el correo nuevo. Mientras no lo verifique, el padre solo ve "Revisa tu correo".
- P: ¿Cómo corrige el padre un correo mal escrito antes de verificarlo? → R: Desde "Revisa tu correo", con el enlace "Corregir mi correo": escribe el correo nuevo y su contraseña actual, y el correo 1 se envía a la nueva dirección.
- P: ¿Cómo obtiene la administradora su primera contraseña? → R: El paso de instalación crea la cuenta sin contraseña y le envía a la encargada el correo 2 ("Crea una nueva contraseña"); nadie más conoce su contraseña.

### Sesión 2026-12-29 (issue #11)

- P: Si el padre escribe mal su correo nuevo, quien tenga esa dirección puede recuperar la contraseña y quedarse con la cuenta y los datos de los hijos. ¿Cómo se evita? → R: El correo nuevo queda pendiente y el anterior se sigue usando para todo hasta verificar el nuevo. Se decidió el 2026-12-18 resolverlo antes de la 004. Reemplaza la segunda respuesta de la sesión 2026-12-17.

## Escenarios de usuario y pruebas *(obligatorio)*

### Historia de usuario 1 - Iniciar y cerrar sesión con correo y contraseña (Prioridad: P1)

Cualquier persona con cuenta (administradora, staff o padre) abre el sistema, escribe su correo y su contraseña en "Iniciar sesión" y llega a la página inicial de su rol. Al terminar, presiona "Cerrar sesión" en el menú lateral y vuelve a "Iniciar sesión". Si deja el sistema sin usar 60 minutos, la sesión vence y tiene que volver a entrar.

**Por qué esta prioridad**: sin inicio de sesión real nadie puede usar el sistema fuera del modo demo, y todas las funcionalidades siguientes dependen de saber quién es la persona y qué rol tiene.

**Prueba independiente**: con una cuenta de cada rol, iniciar sesión desde un celular de 360 px y desde escritorio, comprobar que cada una llega a su página inicial, cerrar sesión y comprobar que las páginas con sesión ya no se pueden abrir.

**Escenarios de aceptación**:

1. **Dado** una persona sin sesión, **cuando** abre cualquier página que requiere sesión, **entonces** ve "Iniciar sesión" y, al entrar, regresa a la página que intentaba abrir si su rol puede verla, o a la página inicial de su rol en caso contrario.
2. **Dado** una cuenta de administradora, de staff o de padre con correo verificado, **cuando** la persona escribe su correo y su contraseña correctos, **entonces** entra a la página inicial de su rol y el inicio de sesión queda en la auditoría.
3. **Dado** un correo que no existe o una contraseña incorrecta, **cuando** la persona intenta entrar, **entonces** ve el mismo mensaje en ambos casos ("El correo o la contraseña no son correctos"), el correo escrito se conserva en el campo y el intento fallido queda en la auditoría.
4. **Dado** que se alcanzó el límite de intentos fallidos para un correo desde una misma dirección, **cuando** la persona vuelve a intentar, **entonces** el sistema rechaza el intento sin revisar la contraseña e indica cuánto tiempo debe esperar.
5. **Dado** una persona con sesión, **cuando** presiona "Cerrar sesión", **entonces** su sesión se invalida, vuelve a "Iniciar sesión", el cierre queda en la auditoría y el botón "atrás" del navegador no le muestra páginas con datos.
6. **Dado** una persona con sesión que no hace nada durante 60 minutos, **cuando** intenta abrir otra página, **entonces** debe volver a iniciar sesión y ve un aviso de que su sesión venció por inactividad.
7. **Dado** una persona que ya tiene sesión, **cuando** abre "Iniciar sesión", "Crea tu cuenta" o "Recupera tu contraseña", **entonces** el sistema la lleva a la página inicial de su rol.
8. **Dado** el modo demo activo, **cuando** alguien abre "Iniciar sesión", **entonces** ve la franja "Modo demo" con el enlace a "Entrar como…"; con el modo demo inactivo, la franja no aparece.

---

### Historia de usuario 2 - Crear cuenta de padre y verificar el correo (Prioridad: P1)

Una madre, un padre o un tutor entra a "Crea tu cuenta" desde "Iniciar sesión", escribe su nombre, apellidos, correo, teléfono y contraseña, y recibe el correo "Confirma tu correo". Mientras no lo verifique, solo ve la pantalla "Revisa tu correo". Al abrir el enlace del correo, su cuenta queda verificada y entra al sistema como padre.

**Por qué esta prioridad**: los padres son la mayoría de las personas usuarias y no tienen otra forma de obtener una cuenta; la verificación protege los datos de los menores al asegurar que el correo pertenece a quien se registra.

**Prueba independiente**: crear una cuenta nueva, comprobar en el buzón de prueba que llegó el correo 1 con su enlace, intentar abrir una página de padres antes de verificar (debe mostrar "Revisa tu correo"), abrir el enlace y comprobar que se entra a la página inicial de padres.

**Escenarios de aceptación**:

1. **Dado** una persona sin sesión en "Crea tu cuenta", **cuando** llena todos los campos obligatorios correctamente, **entonces** se crea una cuenta con rol padre, avisos activados y correo sin verificar; la persona queda con sesión, ve "Revisa tu correo" con el correo que escribió, recibe el correo 1 y la creación queda en la auditoría.
2. **Dado** el formulario de "Crea tu cuenta", **cuando** falta un dato obligatorio, el correo no es válido, el teléfono no es válido, la contraseña tiene menos de 8 caracteres o la confirmación no coincide, **entonces** no se crea la cuenta, cada error aparece junto a su campo y se conservan los datos escritos (salvo las contraseñas).
3. **Dado** un correo que ya pertenece a una cuenta, **cuando** alguien intenta crear otra cuenta con él, **entonces** no se crea la cuenta y el mensaje invita a iniciar sesión o a recuperar la contraseña.
4. **Dado** un padre con el correo sin verificar, **cuando** intenta abrir cualquier página de padres, **entonces** ve "Revisa tu correo" y solo puede reenviar el correo, comprobar si ya verificó o cerrar sesión.
5. **Dado** un padre con el correo sin verificar, **cuando** abre el enlace del correo 1 antes de 24 horas, **entonces** su correo queda verificado, entra a la página inicial de padres con un aviso de éxito y la verificación queda en la auditoría.
6. **Dado** un enlace de verificación vencido (más de 24 horas), alterado o que pertenece a otra cuenta, **cuando** se abre, **entonces** el correo no se verifica y la persona ve un mensaje que le ofrece reenviar el correo.
7. **Dado** un padre que ya verificó su correo, **cuando** vuelve a abrir el mismo enlace, **entonces** no cambia nada y va a la página inicial de padres.
8. **Dado** "Revisa tu correo", **cuando** el padre presiona "Reenviar correo", **entonces** recibe un correo 1 nuevo con un enlace de 24 horas y ve un aviso de que se envió; si lo pide demasiadas veces seguidas, el sistema le pide esperar.
9. **Dado** "Revisa tu correo", **cuando** el padre presiona "Ya verifiqué mi correo" sin haberlo verificado, **entonces** sigue en la misma pantalla con un aviso de que el correo aún no está verificado; si ya lo verificó (por ejemplo, desde otro dispositivo), va a la página inicial de padres.
10. **Dado** una persona sin sesión, **cuando** abre el enlace de verificación, **entonces** primero inicia sesión y después se completa la verificación.
11. **Dado** "Revisa tu correo", **cuando** el padre presiona "Corregir mi correo", escribe un correo válido que no pertenece a otra cuenta y su contraseña actual correcta, **entonces** el correo cambia, sigue sin verificar, recibe el correo 1 en la nueva dirección y el cambio queda en la auditoría; si la contraseña es incorrecta o el correo ya existe, no cambia nada y el error aparece junto al campo.

---

### Historia de usuario 3 - Recuperar la contraseña (Prioridad: P1)

Cualquier persona con cuenta que olvidó su contraseña presiona "¿Olvidaste tu contraseña?", escribe su correo y recibe el correo "Crea una nueva contraseña". Con ese enlace, que vence en 60 minutos y sirve una sola vez, escribe una contraseña nueva y vuelve a entrar.

**Por qué esta prioridad**: sin recuperación, una contraseña olvidada deja a la persona fuera del sistema y obliga a la administradora a intervenir; la constitución exige además que no se revele qué correos están registrados.

**Prueba independiente**: pedir el enlace con un correo registrado y con uno no registrado, comprobar que la pantalla responde igual en ambos casos, que solo llega un correo 2 al registrado, y usar el enlace para cambiar la contraseña e iniciar sesión con la nueva.

**Escenarios de aceptación**:

1. **Dado** "Recupera tu contraseña", **cuando** la persona escribe un correo, esté registrado o no, **entonces** ve siempre el mismo mensaje "Revisa tu correo: si el correo está registrado, recibirás un enlace…", y solo se envía el correo 2 si el correo pertenece a una cuenta.
2. **Dado** el mensaje de correo enviado, **cuando** la persona presiona "Enviar de nuevo", **entonces** se repite el envío con la misma respuesta; si lo pide demasiadas veces seguidas, el sistema le pide esperar sin revelar si el correo existe.
3. **Dado** un enlace del correo 2 vigente, **cuando** la persona lo abre, escribe una contraseña nueva de al menos 8 caracteres y la confirma, **entonces** la contraseña cambia, el enlace deja de servir, las demás sesiones abiertas de esa cuenta se cierran, el cambio queda en la auditoría y la persona va a "Iniciar sesión" con un aviso de éxito.
4. **Dado** un enlace del correo 2 vencido (más de 60 minutos), ya usado o alterado, **cuando** se abre o se envía el formulario, **entonces** la contraseña no cambia y la persona ve un mensaje con la opción de pedir un enlace nuevo.
5. **Dado** que se pidieron dos enlaces seguidos, **cuando** la persona usa el más reciente, **entonces** funciona, y el anterior ya no sirve.
6. **Dado** el formulario de nueva contraseña, **cuando** la contraseña tiene menos de 8 caracteres o la confirmación no coincide, **entonces** no cambia y el error aparece junto al campo.

---

### Historia de usuario 4 - "Mi cuenta" del padre (Prioridad: P2)

Un padre con sesión abre "Mi cuenta" desde el menú lateral para corregir su nombre, teléfono o correo, cambiar su contraseña escribiendo la actual, y decidir si quiere recibir los correos de nuevos eventos.

**Por qué esta prioridad**: los datos de contacto del padre son los que usa el programa para comunicarse con la familia y, más adelante, los del Tutor 1 en el formato; deben poder mantenerse al día sin pedir ayuda. No bloquea el acceso, por eso va después de las historias 1 a 3.

**Prueba independiente**: entrar como padre, cambiar cada dato de contacto, cambiar la contraseña e iniciar sesión con la nueva, y desactivar y volver a activar los avisos, comprobando en cada caso el aviso breve y el valor guardado.

**Escenarios de aceptación**:

1. **Dado** un padre con sesión y correo verificado, **cuando** abre "Mi cuenta", **entonces** ve tres secciones (como en los diseños `P11` y `MP11`): "Datos de contacto" con su nombre, apellidos, teléfono y correo, y la etiqueta "Correo verificado"; "Cambiar contraseña"; y "Privacidad"; además del control para activar o desactivar los avisos de nuevos eventos.
2. **Dado** "Datos de contacto", **cuando** el padre cambia su nombre, apellidos o teléfono con datos válidos y presiona "Guardar cambios", **entonces** los datos se guardan, ve un aviso de éxito y el cambio queda en la auditoría con los nombres de los campos modificados.
3. **Dado** "Datos de contacto", **cuando** el padre cambia su correo, **entonces** el sistema le pide su contraseña actual; si es correcta, guarda el correo nuevo como pendiente, envía el correo 1 a la dirección nueva y registra la solicitud en la auditoría. El padre sigue en "Mi cuenta" y usa su correo anterior para todo hasta que verifique el nuevo. Si la contraseña es incorrecta, no se guarda ningún cambio y el error aparece junto al campo de la contraseña.
3a. **Dado** un padre con un correo pendiente, **cuando** abre "Mi cuenta", **entonces** ve su correo actual con "Correo verificado", el correo pendiente, y las opciones "Reenviar correo" y "Cancelar cambio".
3b. **Dado** un padre con un correo pendiente, **cuando** abre con su sesión el enlace vigente que llegó a esa dirección, **entonces** el correo nuevo reemplaza al anterior y queda verificado, ve un aviso de éxito y el cambio queda en la auditoría.
3c. **Dado** un correo pendiente, **cuando** el padre cancela el cambio, lo reemplaza por otro o restablece su contraseña con el correo 2, **entonces** el enlace enviado antes a la dirección pendiente deja de servir y su correo no cambia.
3d. **Dado** un correo pendiente que otra cuenta registró mientras tanto, **cuando** el padre abre el enlace, **entonces** su correo no cambia, el pendiente se descarta y ve un aviso de que ese correo ya pertenece a otra cuenta.
4. **Dado** "Datos de contacto", **cuando** un dato no es válido o el correo nuevo ya pertenece a otra cuenta, **entonces** nada se guarda y el error aparece junto a su campo.
5. **Dado** "Cambiar contraseña", **cuando** el padre escribe su contraseña actual correcta y una nueva de al menos 8 caracteres repetida igual, **entonces** la contraseña cambia, su sesión actual sigue abierta, las demás sesiones de la cuenta se cierran, ve un aviso de éxito y el cambio queda en la auditoría.
6. **Dado** "Cambiar contraseña", **cuando** la contraseña actual es incorrecta, la nueva es demasiado corta o no coincide con la repetición, **entonces** no cambia y el error aparece junto al campo correspondiente.
7. **Dado** un padre con los avisos activados, **cuando** los desactiva, **entonces** se guarda la preferencia, ve un aviso de éxito y deja de ser destinatario del correo "Nuevo evento" (lo envía la 007); al volver a activarlos, vuelve a serlo.
8. **Dado** una persona de staff o la administradora, **cuando** intenta abrir "Mi cuenta" de padres o enviar sus formularios, **entonces** el servidor le niega el acceso (403).

---

### Historia de usuario 5 - Cuenta de la administradora al instalar (Prioridad: P2)

Quien instala el sistema (uno de los desarrolladores, o quien lo despliegue en el futuro) crea la única cuenta de administradora con el nombre y el correo de la encargada del programa, para que ella pueda entrar con correo y contraseña.

**Por qué esta prioridad**: la administradora no se puede registrar sola (solo los padres se registran) ni la puede invitar nadie; sin este paso, fuera del modo demo, nadie podría administrar el sistema. Se hace una vez por instalación.

**Prueba independiente**: en una base de datos vacía, crear la cuenta siguiendo el manual técnico, iniciar sesión como administradora y llegar a su página inicial; repetir el paso y comprobar que no se crea una segunda administradora.

**Escenarios de aceptación**:

1. **Dado** un sistema sin administradora, **cuando** quien instala sigue el paso descrito en el manual técnico con el nombre, los apellidos y el correo de la encargada, **entonces** se crea una sola cuenta con rol administradora y correo verificado, y la creación queda en la auditoría.
2. **Dado** que ya existe una administradora, **cuando** se repite el paso, **entonces** no se crea otra cuenta y se explica por qué.
3. **Dado** la cuenta recién creada, **cuando** termina el paso de instalación, **entonces** la cuenta queda sin contraseña y el sistema envía a la encargada el correo 2 ("Crea una nueva contraseña"); al abrir el enlace y crear su contraseña, la administradora puede iniciar sesión y llega a su página inicial.
4. **Dado** que el enlace del correo 2 de la instalación venció (60 minutos) o se perdió, **cuando** la encargada usa "¿Olvidaste tu contraseña?" con su correo, **entonces** recibe un enlace nuevo y crea su contraseña como cualquier otra persona.

---

### Casos límite

- **Correo con mayúsculas o espacios**: "Laura.Castro@Correo.com " y "laura.castro@correo.com" son el mismo correo al registrarse, iniciar sesión, recuperar la contraseña y cambiarlo en "Mi cuenta".
- **Cuenta sin contraseña**: si una cuenta todavía no tiene contraseña (por ejemplo, staff con la invitación pendiente de la 003), el inicio de sesión responde con el mensaje genérico de datos incorrectos.
- **Sesión vencida con un formulario abierto**: si la persona envía un formulario después de que su sesión venció, ve la página 419 de la 001 y, al volver a entrar, no se guarda nada de lo que envió.
- **Varias pestañas o dispositivos**: cerrar sesión en uno no cierra los demás, salvo cuando cambia la contraseña (historias 3 y 4), que sí cierra las demás sesiones de la cuenta.
- **Enlace abierto con otra cuenta**: si un padre abre el enlace de verificación de otra cuenta estando con su propia sesión, ninguna de las dos cuentas cambia y ve el mensaje de enlace no válido.
- **Padre que nunca verifica**: la cuenta permanece sin verificar; puede iniciar sesión, pero solo ve "Revisa tu correo". No recibe el correo "Nuevo evento" porque solo se envía a correos verificados.
- **Límite de intentos y recuperación**: la persona bloqueada temporalmente en "Iniciar sesión" puede seguir pidiendo el correo de recuperación (que tiene su propio límite).
- **Rol cambiado o cuenta eliminada con la sesión abierta**: en cada petición se vuelve a calcular el rol; si la cuenta ya no existe, la sesión se cierra y la persona vuelve a "Iniciar sesión".
- **Modo demo activo**: "Entrar como…" sigue disponible y cada entrada por esa vía se sigue registrando como de modo demo; "Cerrar sesión" usa el cierre real en ambos casos.
- **Datos personales en direcciones y registros**: ni el correo ni el nombre de la persona aparecen en las direcciones de los enlaces de los correos 1 y 2 ni en los registros técnicos de la aplicación.

## Requisitos *(obligatorio)*

### Requisitos funcionales

**Inicio y cierre de sesión**

- **FR-001**: El sistema DEBE permitir iniciar sesión con correo y contraseña a cualquier cuenta de administradora, staff o padre que tenga contraseña.
- **FR-002**: Ante un correo inexistente, una contraseña incorrecta o una cuenta sin contraseña, el sistema DEBE responder con el mismo mensaje genérico, sin indicar cuál de los datos falló.
- **FR-003**: El sistema DEBE limitar los intentos fallidos de inicio de sesión a 5 por minuto para cada combinación de correo y dirección IP; al alcanzarlo, rechaza los intentos e indica el tiempo de espera.
- **FR-004**: Al iniciar sesión, el sistema DEBE regenerar el identificador de sesión y llevar a la persona a la página que intentaba abrir, si su rol puede verla, o a la página inicial de su rol (administradora, staff o padres) en caso contrario.
- **FR-005**: El sistema NO DEBE ofrecer la opción "Recordarme": toda sesión sigue la regla de vencimiento por inactividad.
- **FR-006**: Al cerrar sesión, el sistema DEBE invalidar la sesión, regenerar el token de protección de formularios y llevar a la persona a "Iniciar sesión". Cerrar sesión solo se acepta como envío de formulario protegido.
- **FR-007**: Las sesiones DEBEN guardarse en la base de datos y vencer tras 60 minutos de inactividad para todos los roles; al vencer, la siguiente página que se pida lleva a "Iniciar sesión" con un aviso de sesión vencida.
- **FR-008**: Las cookies de sesión DEBEN tener los atributos `Secure`, `HttpOnly` y `SameSite=Lax`.
- **FR-009**: Las pantallas de iniciar sesión, crear cuenta y recuperar contraseña DEBEN estar disponibles solo sin sesión; con sesión, llevan a la página inicial del rol. Desde la 004, el enlace del correo 2 también se abre con la sesión de la misma cuenta; con la de otra, pide cerrarla (004, FR-019a).
- **FR-010**: La pantalla de iniciar sesión DEBE mostrar el aviso "Modo demo" de la 001, que solo aparece con el modo demo activo.
- **FR-011**: "Iniciar sesión" DEBE reemplazar a la entrada provisional de la 001 como destino de quien no tiene sesión, también con el modo demo activo, y "Cerrar sesión" DEBE usar el cierre real en lugar del de modo demo.

**Registro de padres y verificación de correo**

- **FR-012**: El sistema DEBE permitir que cualquier persona sin sesión cree una cuenta con rol padre. Nadie puede crear por este medio una cuenta de administradora o de staff.
- **FR-013**: "Crea tu cuenta" DEBE pedir nombre(s), apellido paterno, apellido materno (opcional), correo, teléfono, contraseña y su confirmación; todos obligatorios salvo el apellido materno.
- **FR-014**: El correo DEBE tener formato válido, guardarse en minúsculas y sin espacios al inicio o al final, y ser único entre todas las cuentas.
- **FR-015**: El teléfono DEBE tener 10 dígitos; se aceptan espacios y guiones al escribirlo, y se guarda solo con dígitos.
- **FR-016**: Las contraseñas DEBEN tener al menos 8 caracteres y guardarse con el método de cifrado de contraseñas por defecto del framework.
- **FR-017**: Al crear la cuenta, el sistema DEBE dejarla con los avisos activados y el correo sin verificar, iniciar sesión con ella, enviar el correo 1 y mostrar "Revisa tu correo".
- **FR-018**: Un padre con el correo sin verificar NO DEBE poder abrir ninguna página de padres; solo ve "Revisa tu correo", desde donde puede reenviar el correo, comprobar si ya verificó, corregir su correo (con su contraseña actual) o cerrar sesión. La verificación se exige solo a las cuentas de padre.
- **FR-019**: El enlace de verificación DEBE ir firmado, pertenecer a una sola cuenta, vencer a las 24 horas y dejar de tener efecto una vez verificado el correo; abrirlo sin sesión pide iniciar sesión primero.
- **FR-020**: El reenvío del correo 1 DEBE limitarse a 1 por minuto y 6 por hora por cuenta. "Corregir mi correo" DEBE limitarse a 6 envíos por hora por cuenta, y "Crea tu cuenta" a 10 envíos por hora por dirección IP (revisión del PR #7). Si falla el envío del correo al reenviarlo, la persona DEBE ver un aviso de error, no la página de error.

**Recuperación de contraseña**

- **FR-021**: Cualquier persona DEBE poder pedir el correo 2 escribiendo su correo; la respuesta en pantalla DEBE ser la misma exista o no una cuenta con ese correo, y DEBE coincidir con la de los diseños `02b`, `MP02b` y `MS02b`.
- **FR-022**: Las solicitudes del correo 2 DEBEN limitarse a 1 por minuto por correo y 6 por hora por dirección IP, con la misma respuesta en pantalla cuando se rebasa el límite exista o no la cuenta.
- **FR-023**: El enlace de recuperación DEBE vencer a los 60 minutos, servir una sola vez y quedar sin efecto cuando se pide uno nuevo para la misma cuenta.
- **FR-024**: Al crear la contraseña nueva, el sistema DEBE pedirla dos veces, guardarla, cerrar las demás sesiones de la cuenta y llevar a "Iniciar sesión" con un aviso de éxito.

**Mi cuenta (padres)**

- **FR-025**: El sistema DEBE ofrecer "Mi cuenta" solo a las cuentas de padre con el correo verificado, como opción del menú lateral, y negarla en el servidor (403) a los demás roles. En la 002, la administradora y el staff cambian su contraseña solo con "Recuperar contraseña" (FR-021 a FR-024); su pantalla para editar datos y contraseña queda para una funcionalidad posterior.
- **FR-026**: "Datos de contacto" DEBE permitir editar nombre(s), apellido paterno, apellido materno, teléfono y correo, con las mismas reglas que el registro (FR-013 a FR-015).
- **FR-026a**: Cambiar el correo en "Mi cuenta" DEBE exigir la contraseña actual. El correo nuevo queda pendiente y se le envía el correo 1; hasta que se verifique, el sistema DEBE seguir usando el anterior para iniciar sesión, recuperar la contraseña y enviar avisos, y el padre conserva el acceso a sus páginas. Un correo pendiente NO DEBE servir para entrar ni para recuperar la contraseña, ni impide que otra persona registre esa dirección.
- **FR-026b**: El correo pendiente reemplaza al anterior solo al abrir, con la sesión de esa cuenta, el enlace vigente enviado a esa dirección, y solo si ninguna otra cuenta lo usa en ese momento.
- **FR-026c**: "Mi cuenta" DEBE mostrar el correo pendiente y permitir reenviar su enlace (con los límites de FR-020) o cancelar el cambio. Hay un solo correo pendiente por cuenta: pedir otro cambio lo reemplaza. Restablecer la contraseña con el correo 2 lo descarta, por si el cambio lo pidió otra persona.
- **FR-026d**: "Corregir mi correo", desde "Revisa tu correo", conserva su comportamiento: la cuenta nunca ha tenido un correo verificado, así que no hay uno anterior que conservar.
- **FR-027**: "Cambiar contraseña" DEBE pedir la contraseña actual, la nueva y su repetición; al cambiarla, conserva la sesión actual y cierra las demás sesiones de la cuenta.
- **FR-028**: El padre DEBE poder activar y desactivar los avisos de nuevos eventos; la preferencia se guarda en la cuenta y, por defecto, está activada.
- **FR-029**: "Mi cuenta" DEBE mostrar la etiqueta "Correo verificado" y la sección "Privacidad" con el texto de los diseños, marcando como pendiente el aviso de privacidad y el tiempo de conservación de los datos.

**Cuenta de la administradora**

- **FR-030**: El sistema DEBE ofrecer a quien lo instala un paso, documentado en el manual técnico, que crea la cuenta de la administradora con nombre, apellidos y correo, con el correo verificado y sin contraseña, que envía a ese correo el correo 2 para que la encargada cree su propia contraseña, y que se niega si ya existe una administradora. Quien instala nunca escribe ni conoce la contraseña de la administradora.

**Correos**

- **FR-031**: El correo 1 ("Confirma tu correo") y el correo 2 ("Crea una nueva contraseña") DEBEN seguir el contenido de `docs/correos.md`: en español, con los logotipos de UABC y FIAD, un botón con el enlace, la indicación de cuándo vence el enlace y la firma "Programa Explorando, creando e innovando en la FIAD". El correo 1 saluda por el nombre; el correo 2 incluye "Si no lo pediste, ignora este correo".

**Auditoría y privacidad**

- **FR-032**: El sistema DEBE registrar en la auditoría, con la acción de la 001 y dentro del mismo cambio: inicio de sesión, cierre de sesión, intento fallido de inicio de sesión, cuenta de padre creada, correo verificado, contraseña restablecida por enlace, contraseña cambiada desde "Mi cuenta", datos de contacto editados (solo los nombres de los campos), cambio de correo solicitado, cancelado y completado (sin guardar el correo anterior ni el nuevo) y avisos activados o desactivados, y cuenta de administradora creada.
- **FR-033**: Un intento fallido se registra ligado a la cuenta si el correo escrito pertenece a una; si no, se registra sin cuenta y sin guardar el correo escrito. Ninguna contraseña se guarda en la auditoría, ni siquiera cifrada.
- **FR-034**: Ningún correo, nombre, teléfono ni contraseña DEBE aparecer en direcciones, mensajes de error ni registros técnicos de la aplicación.

**Interfaz**

- **FR-035**: Las pantallas DEBEN implementar los diseños de la sección 002 de `docs/disenos/indice.md` en celular (360 px) y escritorio, con los componentes de la 001, salvo las diferencias justificadas en FR-036.
- **FR-036**: Diferencias con los diseños, justificadas:
  - "Continuar con Google" y su separador "o" no se muestran hasta la 004.
  - El enlace "Prototipo: entrar como staff" de `P01` no existe; su lugar lo ocupa el aviso "Modo demo" de la 001.
  - "Nombre completo" se divide en tres campos (nombre(s), apellido paterno y apellido materno) en "Crea tu cuenta" y en "Mi cuenta", porque `docs/decisiones-funcionales.md` y `docs/modelo-de-datos.md` exigen guardarlos por separado.
  - "Mi cuenta" agrega el control de avisos de nuevos eventos, que no tiene diseño.
  - La pantalla para crear la contraseña nueva desde el enlace no tiene diseño; se adapta de "Recupera tu contraseña" (mismo layout, dos campos de contraseña y el botón "Guardar contraseña").
  - La pantalla "El enlace venció o ya se usó" no tiene diseño; se adapta de "Recupera tu contraseña", con un mensaje y el botón "Pedir un enlace nuevo".
  - El formulario "Corregir mi correo" no tiene diseño; se adapta de "Revisa tu correo" (campo de correo, contraseña actual y botón "Guardar y reenviar").
- **FR-037**: Las pantallas sin sesión DEBEN usar un layout de acceso fiel a los diseños de la 002: en escritorio, panel verde a la izquierda con los logotipos y el nombre del programa (`01`, `P01`, `02`, `P02` y `P03`); en el celular, una franja verde arriba (`M01`, `MS00` y `MP02`). Ese layout incluye los avisos breves y la franja "Modo demo". "Mi cuenta" usa el layout con sesión de la 001. Los errores de cada campo se muestran junto a él y son accesibles para lectores de pantalla.

### Entidades clave

- **Cuenta (`User`)**: persona que entra al sistema. La 002 le agrega `telefono` (obligatorio para padres) y `recibe_avisos` (padres; activado por defecto). Usa las columnas de Laravel `email`, `password`, `email_verified_at` y `remember_token`, y las de la 001 `nombre`, `apellido_paterno`, `apellido_materno` y `rol`.
- **Sesión**: sesión de una persona guardada en la base de datos (tabla de Laravel `sessions`); vence a los 60 minutos de inactividad.
- **Enlace de recuperación**: token de un solo uso ligado a un correo (tabla de Laravel `password_reset_tokens`); vence a los 60 minutos.
- **Enlace de verificación**: dirección firmada ligada a una cuenta; vence a las 24 horas. No se guarda.
- **Registro de auditoría**: de la 001; la 002 agrega las acciones de FR-032.

## Criterios de éxito *(obligatorio)*

### Resultados medibles

- **SC-001**: Una persona con cuenta inicia sesión y llega a la página inicial de su rol en menos de 30 segundos, tanto en un celular de 360 px como en escritorio.
- **SC-002**: Un padre nuevo crea su cuenta y verifica su correo en menos de 3 minutos desde que abre "Crea tu cuenta", sin ayuda.
- **SC-003**: El 100 % de las páginas de padres responde con "Revisa tu correo" a una cuenta sin verificar, y el 100 % de las páginas con sesión lleva a "Iniciar sesión" a quien no tiene sesión o la tiene vencida.
- **SC-004**: Las respuestas de "Recupera tu contraseña" y de un inicio de sesión fallido son idénticas para un correo registrado y uno no registrado (mismo texto y misma pantalla).
- **SC-005**: El 100 % de los enlaces de verificación vencidos o alterados y de los enlaces de recuperación vencidos, usados o alterados se rechazan.
- **SC-006**: El sexto intento fallido de inicio de sesión en menos de un minuto con el mismo correo y la misma dirección se rechaza sin revisar la contraseña.
- **SC-007**: Una sesión sin actividad durante 60 minutos ya no da acceso a ninguna página con sesión.
- **SC-008**: Cada acción del catálogo de auditoría de FR-032 deja exactamente un registro propio en la auditoría (una operación puede dejar más de uno, por ejemplo, crear la cuenta también registra el inicio de sesión), y ninguno contiene contraseñas ni el correo escrito en un intento fallido sin cuenta.
- **SC-009**: Cada criterio de aceptación tiene al menos una prueba automática, incluidas las de acceso denegado a "Mi cuenta" para administradora y staff.

## Supuestos

- Los límites concretos (5 intentos de inicio de sesión por minuto; 1 reenvío por minuto y 6 por hora para los correos 1 y 2; 6 por hora para "Corregir mi correo" y 10 por hora por IP para "Crea tu cuenta") no están definidos en los documentos; se toman como valores razonables y se pueden ajustar sin cambiar el comportamiento.
- El teléfono es de México (10 dígitos), como en el ejemplo de los diseños ("646 123 4567").
- Al crear la cuenta, el padre queda con sesión iniciada para que "Revisa tu correo" pueda reenviar el correo y comprobar la verificación (diseño `P03`).
- Si alguien intenta registrarse con un correo ya registrado, se le dice que ya existe una cuenta: la constitución solo exige no revelar los correos registrados en la recuperación de contraseña, y avisarlo evita cuentas duplicadas de la misma familia.
- Cambiar la contraseña (por enlace o desde "Mi cuenta") cierra las demás sesiones de la cuenta, como medida de seguridad habitual.
- El paso de instalación necesita que el envío de correo ya esté configurado; si no lo está, la encargada puede pedir después su enlace con "¿Olvidaste tu contraseña?".
- La verificación de correo solo se exige a padres: la cuenta de la administradora se crea verificada y el correo del staff queda verificado al aceptar su invitación (003).
- La página inicial de cada rol sigue siendo la provisional de la 001 hasta que las funcionalidades 005, 007 y 015 creen las reales.
- El texto del aviso de privacidad sigue pendiente con la encargada; "Privacidad" muestra el texto provisional del diseño.

## Dependencias

- **001**: layouts, componentes (`<x-campo>`, `<x-boton>`, `<x-avisos-breves>`, `<x-aviso-modo-demo>`, `<x-logotipos>`), enum `Rol` con `rutaInicio()`, acción `RegistrarEnAuditoria`, opciones del menú en `config/menu.php`, página 419 y modo demo. La 002 reemplaza las rutas provisionales `entrada` y `cerrar-sesion` y las acciones `IniciarSesionDemo` y `CerrarSesionDemo` (el cierre pasa a ser el real; el inicio por "Entrar como…" se conserva para el modo demo).
- **`DemoUsuariosSeeder` (001)**: los padres del escenario demo necesitan teléfono, avisos y correo verificado; la 002 los agrega avisando al responsable de la 001.
- **003**: impedirá el inicio de sesión de cuentas de staff desactivadas o con invitación pendiente, y calculará el rol efectivo de las suplentes; la 002 no lo hace.
- **004**: agregará "Continuar con Google" a "Iniciar sesión" y "Crea tu cuenta".
- **005**: agregará a "Mi cuenta" la foto del Tutor 1 y la opción de eliminar la cuenta.
- **007**: usará `recibe_avisos` y la verificación del correo para decidir quién recibe el correo "Nuevo evento".
- **Documentos globales**: `docs/permisos.md` dice que todos los roles editan sus datos de contacto y su contraseña. Hay que anotar ahí que la administradora y el staff no tienen esa pantalla en la 002, en cuanto el equipo decida qué funcionalidad la incluye.
- **Pendiente externo**: probar el envío de correos desde la cuenta UABC de la encargada; en desarrollo los correos llegan al buzón de prueba.
