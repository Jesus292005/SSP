# Especificación de la funcionalidad: Inicio con Google

**Rama de la funcionalidad**: `004-inicio-con-google`

**Creada**: 2026-12-18

**Estado**: Borrador, con propuestas por confirmar (S-01 a S-14)

**Entrada**: Descripción del usuario: "Funcionalidad 004-inicio-con-google. Antes de escribir, lee CLAUDE.md (incluida la tabla 'Piezas ya disponibles' y los avisos para la 004), la sección 004 de docs/funcionalidades.md, docs/permisos.md, docs/modelo-de-datos.md (google_id) y docs/decisiones-funcionales.md. Las pantallas de referencia están en la sección 004 de docs/disenos/indice.md. La 003 todavía está en revisión en el PR #10: toma de ahí lo que necesites sobre la activación de staff, pero no implementes hasta que esté en main. Escribe en español y limítate al alcance de la 004. Lo que no esté definido márcalo para aclarar; no supongas."

**Fuentes**: constitución v1.4.1 ("Protección de los datos de menores", "Sesiones", "Cuentas y contraseñas" y "Registro de auditoría"); `docs/funcionalidades.md` (sección 004); `docs/permisos.md` ("Roles" y "Cuentas y acceso"); `docs/modelo-de-datos.md` (`users`); `docs/decisiones-funcionales.md` ("Cuentas" y "Datos y campos obligatorios"); `docs/correos.md` (correo 3); `docs/disenos/indice.md` (sección 004) y los diseños `01`, `M01`, `P01`, `MP00`, `MS00`, `P02`, `MP02`, `S07`, `MS07`, `S08`, `MS08`, `S09`, `MS09`, `11` y `12`; `specs/002-acceso-y-cuentas/`; y, de la rama `003-staff-y-suplencias` (PR #10, en revisión), su `CLAUDE.md` (aviso para la 004) y `specs/003-staff-y-suplencias/`.

## Contexto y alcance

Hasta ahora se entra al sistema solo con correo y contraseña (002), y el staff activa su cuenta creando una contraseña (003). La 004 agrega "Continuar con Google" como segunda forma de entrar para los tres roles, de crear una cuenta de padre y de activar una cuenta de staff. La contraseña sigue funcionando igual.

Google solo confirma quién es la persona. Su rol, sus permisos y el estado de su cuenta los sigue decidiendo el sistema.

**Incluye** (según `docs/funcionalidades.md`):

- "Continuar con Google" para los tres roles.
- Registro de padres con Google.
- Activar la cuenta de staff con Google desde la invitación.
- Vincular Google a una cuenta existente con el mismo correo.
- Columna propia de `users` que le toca: `google_id`.
- Las menciones a Google que la 003 dejó pendientes: "Activa tu cuenta", "Tu cuenta está lista", "Este enlace ya no es válido" y el correo 3.

**No incluye**: otras formas de entrar (Facebook, Apple, enlaces por correo); usar datos de Google distintos de la identidad, el nombre y el correo (contactos, calendario, Drive o foto de perfil); la foto del Tutor 1 y eliminar la cuenta (005); la pantalla para que la administradora o el staff editen sus datos (sin funcionalidad asignada, ver `docs/permisos.md`); publicar el sistema.

**Condición para implementar**: la 004 depende de la 003, que está en revisión en el PR #10. No se implementa nada hasta que la 003 esté en `main`. Si la revisión cambia la activación de staff, esta especificación se revisa antes de planear o implementar.

## Aclaraciones

### Sesión 2026-12-18

- P: ¿Qué pasa si alguien usa "Continuar con Google" en "Iniciar sesión" con un correo que no tiene cuenta (P1)? → R: No se crea nada. Ve un aviso que dice que no hay una cuenta con ese correo, ofrece el enlace a "Crea tu cuenta" para madres y padres de familia, y aclara que el staff debe esperar la invitación de la administradora.
- P: ¿Cómo se vincula Google a una cuenta existente con el mismo correo (P2)? → R: Directamente, sin pedir la contraseña. Si el correo de la cuenta nunca se verificó, además se anula su contraseña y se cierran sus sesiones abiertas, porque pudo registrarla otra persona con un correo ajeno.
- P: ¿Cómo confirma su identidad en "Mi cuenta" un padre sin contraseña (P3)? → R: Primero crea una contraseña con el correo 2. Después cambia su correo o su contraseña con las reglas de la 002.
- P: ¿Se agrega el botón a "Crea tu cuenta", aunque `P02` y `MP02` no lo muestran? → R: Sí, como diferencia justificada (FR-032).
- P: ¿Cómo se atiende lo que hay que comprobar fuera del código? → R: Queda en "Pendientes externos": el proyecto de Google Cloud es del equipo por ahora, las cuentas UABC se prueban con una cuenta real al implementar y los celulares se prueban junto con los pendientes de la 001 y la 003.

## Escenarios de usuario y pruebas *(obligatorio)*

### Historia de usuario 1 - Entrar con Google a una cuenta existente (Prioridad: P1)

Una persona que ya tiene cuenta (administradora, staff o padre) presiona "Continuar con Google" en "Iniciar sesión", elige su cuenta de Google y llega a la página inicial de su rol sin escribir su contraseña. La primera vez, su cuenta queda vinculada a Google porque el correo es el mismo.

**Por qué esta prioridad**: es el centro de la funcionalidad y sirve a los tres roles; las cuentas UABC del staff y de la encargada son de Google. El registro y la activación usan el mismo mecanismo.

**Prueba independiente**: con una cuenta de cada rol y correo verificado, entrar con una cuenta de Google del mismo correo, comprobar que cada una llega a su página inicial y que después puede entrar tanto con Google como con su contraseña.

**Escenarios de aceptación**:

1. **Dado** una persona sin sesión, **cuando** abre "Iniciar sesión", **entonces** ve el formulario de correo y contraseña, el separador "o" y el botón "Continuar con Google", como en los diseños `01`, `M01`, `P01`, `MP00` y `MS00`.
2. **Dado** una cuenta ya vinculada a Google, **cuando** la persona presiona "Continuar con Google" y elige esa cuenta de Google, **entonces** entra a la página que intentaba abrir, si su rol puede verla, o a la página inicial de su rol, y el inicio de sesión queda en la auditoría con Google como origen.
3. **Dado** una cuenta sin vincular y una cuenta de Google con el mismo correo, **cuando** la persona continúa con Google por primera vez, **entonces** la cuenta se vincula sin pedirle la contraseña, la persona entra y la vinculación queda en la auditoría.
3a. **Dado** una cuenta de padre cuyo correo nunca se verificó y una cuenta de Google con el mismo correo, **cuando** la persona continúa con Google por primera vez, **entonces** la cuenta se vincula, el correo queda verificado, la contraseña anterior deja de servir, se cierran las sesiones que estuvieran abiertas, la persona entra con un aviso de que puede crear una contraseña nueva, y todo queda en la auditoría.
4. **Dado** una cuenta con contraseña y correo verificado que se vinculó a Google, **cuando** la persona entra con su correo y su contraseña, **entonces** entra igual que antes.
5. **Dado** una cuenta de staff desactivada, **cuando** la persona continúa con Google, **entonces** no entra, no se vincula nada, ve "Tu cuenta está desactivada. Comunícate con la administradora del programa." y el intento queda en la auditoría como fallido.
6. **Dado** una cuenta de staff con la invitación sin aceptar, **cuando** la persona continúa con Google desde "Iniciar sesión", **entonces** no entra, la cuenta no se activa ni se vincula, y ve un mensaje que le indica abrir el enlace de su invitación (S-01).
7. **Dado** una persona con suplencia vigente, **cuando** entra con Google, **entonces** llega a la página inicial de administración con los permisos de suplente, igual que con contraseña.
8. **Dado** la pantalla de Google, **cuando** la persona cancela, niega el permiso o Google responde con un error, **entonces** vuelve a la pantalla de la que salió con un aviso claro, sin detalles técnicos, y puede intentarlo otra vez o usar su contraseña.
9. **Dado** una persona que ya tiene sesión, **cuando** intenta iniciar el proceso con Google, **entonces** el sistema la lleva a la página inicial de su rol y no cambia nada.

---

### Historia de usuario 2 - Crear una cuenta de padre con Google (Prioridad: P1)

Una madre, un padre o un tutor sin cuenta presiona "Continuar con Google" en "Crea tu cuenta" y elige su cuenta de Google. El sistema le muestra sus datos para que complete los que Google no da (sobre todo el teléfono) y crea su cuenta. No necesita inventar una contraseña ni verificar su correo.

**Por qué esta prioridad**: los padres son la mayoría de las personas usuarias y este camino les ahorra la contraseña y la verificación del correo.

**Prueba independiente**: con un correo de Google que no tiene cuenta, continuar con Google desde "Crea tu cuenta", completar los datos, llegar a la página inicial de padres sin pasar por "Revisa tu correo" y volver a entrar con Google.

**Escenarios de aceptación**:

1. **Dado** una persona sin sesión, **cuando** abre "Crea tu cuenta", **entonces** ve el botón "Continuar con Google" además del formulario.
2. **Dado** una cuenta de Google cuyo correo no pertenece a ninguna cuenta, **cuando** la persona continúa con Google desde "Crea tu cuenta", **entonces** ve "Completa tus datos", con el correo de Google fijo, el nombre y los apellidos que dio Google ya escritos y editables, y el teléfono vacío. Todavía no se crea la cuenta.
3. **Dado** "Completa tus datos", **cuando** la persona envía datos válidos, **entonces** se crea una cuenta con rol padre, vinculada a Google, sin contraseña, con el correo verificado y los avisos activados; entra a la página inicial de padres; no se envía el correo 1; y la creación y el inicio de sesión quedan en la auditoría.
4. **Dado** "Completa tus datos", **cuando** falta el nombre, el apellido paterno o el teléfono, o alguno no es válido, **entonces** no se crea la cuenta, el error aparece junto a su campo y se conserva lo escrito.
5. **Dado** "Completa tus datos", **cuando** la persona la abandona, **entonces** no queda ninguna cuenta ni se guardan sus datos de Google.
6. **Dado** una cuenta de Google cuyo correo ya pertenece a una cuenta, **cuando** la persona continúa con Google desde "Crea tu cuenta", **entonces** no se crea otra: se aplican las reglas de la historia 1.
7. **Dado** una cuenta de Google cuyo correo no pertenece a ninguna cuenta, **cuando** la persona continúa con Google desde "Iniciar sesión", **entonces** no se crea ninguna cuenta, sigue en "Iniciar sesión" y ve un aviso que dice que no hay una cuenta con ese correo, con el enlace a "Crea tu cuenta" para madres y padres de familia y la aclaración de que el staff debe esperar la invitación de la administradora.

---

### Historia de usuario 3 - Activar la cuenta de staff con Google (Prioridad: P1)

Una persona invitada abre el enlace del correo 3, presiona "Continuar con Google" en "Activa tu cuenta", elige la cuenta de Google del correo con el que la invitaron y su cuenta queda activa, sin crear una contraseña.

**Por qué esta prioridad**: el staff usa cuentas UABC, que son de Google. Los diseños ponen este camino primero, antes de crear una contraseña.

**Prueba independiente**: invitar a un correo de Google, abrir el enlace, continuar con Google y comprobar que aparece "Tu cuenta está lista", que la lista de staff dice "con Google" y que el enlace ya no sirve.

**Escenarios de aceptación**:

1. **Dado** una persona invitada sin sesión, **cuando** abre su enlace vigente, **entonces** ve "Activa tu cuenta" como en `S07` y `MS07`: el texto "Activa tu cuenta con Google o creando una contraseña", el botón "Continuar con Google", la leyenda "Usa la cuenta de Google de <correo de la invitación>", el separador "o crea una contraseña" y el formulario de la 003.
2. **Dado** un enlace vigente, **cuando** la persona continúa con la cuenta de Google del correo de la invitación, **entonces** la cuenta pasa a "Activa", se vincula a Google, se guardan la fecha y el método "Google", el correo queda verificado, el enlace deja de servir, la persona queda con sesión, ve "Tu cuenta está lista" y la activación queda en la auditoría.
3. **Dado** un enlace vigente, **cuando** la persona elige una cuenta de Google con otro correo, **entonces** no se activa ni se vincula nada, el enlace sigue sirviendo y vuelve a "Activa tu cuenta" con un mensaje que le pide usar la cuenta de Google del correo de la invitación.
4. **Dado** que la invitación vence, se cancela, se reenvía o se usa mientras la persona está en Google, **cuando** regresa al sistema, **entonces** no se activa nada y ve "Este enlace ya no es válido".
5. **Dado** "Activa tu cuenta", **cuando** la persona cancela en Google, **entonces** vuelve a "Activa tu cuenta" con un aviso, el enlace sigue sirviendo y puede crear una contraseña.
6. **Dado** una cuenta activada con Google, **cuando** la administradora o la suplente abre "Staff", **entonces** ve "Activada el <fecha y hora> · con Google".
7. **Dado** una cuenta recién activada con cualquiera de los dos métodos, **entonces** "Tu cuenta está lista" menciona "Continuar con Google" como forma de entrar; solo menciona la contraseña si la cuenta tiene una.
8. **Dado** una cuenta activada con contraseña, **cuando** la persona usa después "Continuar con Google" con el mismo correo, **entonces** se aplica la historia 1 y el método de activación guardado no cambia.

---

### Historia de usuario 4 - Administrar una cuenta que no tiene contraseña (Prioridad: P2)

Un padre que creó su cuenta con Google abre "Mi cuenta". Puede cambiar su nombre, teléfono y avisos aunque no tenga contraseña. Para cambiar su correo, o para entrar también con contraseña, primero crea una con el correo 2.

**Por qué esta prioridad**: la 002 pide la contraseña actual para cambiar el correo y la contraseña. Sin esta historia, quien entra solo con Google no puede hacer ninguno de los dos cambios. No impide entrar, por eso va después.

**Prueba independiente**: con una cuenta de padre creada con Google, abrir "Mi cuenta", cambiar el teléfono, crear una contraseña e iniciar sesión con ella.

**Escenarios de aceptación**:

1. **Dado** un padre sin contraseña, **cuando** cambia su nombre, apellidos, teléfono o avisos, **entonces** se guardan igual que en la 002, que no pide contraseña para esos datos.
2. **Dado** un padre sin contraseña, **cuando** abre "Mi cuenta", **entonces** en lugar de "Cambiar contraseña" ve "Crear contraseña", con una explicación y un botón que le envía el correo 2; y el correo aparece sin poder cambiarse, con la indicación de crear antes una contraseña.
2a. **Dado** un padre sin contraseña, **cuando** presiona el botón de "Crear contraseña", **entonces** recibe el correo 2 en el correo de su cuenta y ve un aviso de que se envió; si lo pide demasiadas veces, el sistema le pide esperar.
2b. **Dado** un padre que ya creó su contraseña con el correo 2, **cuando** abre "Mi cuenta", **entonces** puede cambiar su correo y su contraseña con las reglas de la 002.
2c. **Dado** un padre sin contraseña, **cuando** alguien envía la petición de cambiar su correo o su contraseña sin pasar por la pantalla, **entonces** el sistema la rechaza y no cambia nada.
3. **Dado** una cuenta sin contraseña de cualquier rol que pueda recibir el correo 2, **cuando** la persona usa "¿Olvidaste tu contraseña?", **entonces** recibe el correo 2, crea una contraseña y desde ese momento puede entrar de las dos formas.
4. **Dado** una cuenta sin contraseña, **cuando** alguien intenta entrar con ese correo y cualquier contraseña, **entonces** ve el mensaje genérico de datos incorrectos de la 002.

---

### Casos límite

- **Correo con mayúsculas**: el correo de Google se normaliza como en la 002 antes de compararlo.
- **Persona que después será invitada como staff**: si entra con Google antes de recibir su invitación, no se crea una cuenta de padre. Así no queda ocupado su correo, porque la 003 no permite invitar un correo que ya pertenece a una cuenta.
- **Correo no verificado en Google**: si Google no confirma que el correo está verificado, no se entra, no se vincula y no se crea ninguna cuenta.
- **El correo cambia después de vincular** (en Google o en "Mi cuenta"): la cuenta se reconoce por su identificador de Google, no por el correo. La persona sigue entrando a la misma cuenta y el correo guardado en el sistema no cambia (S-02).
- **Correo ya vinculado a otra cuenta de Google**: si el correo coincide con una cuenta vinculada a un identificador de Google distinto, no se entra ni se reemplaza el vínculo (S-03).
- **El identificador de Google y el correo apuntan a cuentas distintas**: manda el identificador; la otra cuenta no cambia.
- **Padre con el correo sin verificar que ya está vinculado** (por ejemplo, porque cambió su correo): entrar con Google solo verifica el correo si Google confirma exactamente esa dirección. Si no, sigue viendo "Revisa tu correo".
- **Doble envío o dos pestañas**: terminar dos veces el registro o la activación crea o activa una sola cuenta.
- **El correo se registra mientras la persona completa sus datos**: no se crea una segunda cuenta; la persona ve un mensaje que la invita a iniciar sesión.
- **Regreso de Google alterado, repetido o iniciado en otro navegador**: se rechaza y la persona vuelve a "Iniciar sesión" con un aviso.
- **Administradora que todavía no crea su contraseña** (002, historia 5): su cuenta ya está verificada, así que puede entrar con Google; puede crear la contraseña después con el correo 2.
- **Sesión en Google**: "Cerrar sesión" cierra la del sistema, no la de Google. En un equipo compartido, la siguiente persona debe poder elegir otra cuenta (S-04).
- **Google no disponible**: el inicio con correo y contraseña sigue funcionando.

## Requisitos *(obligatorio)*

### Requisitos funcionales

**Continuar con Google**

- **FR-001**: El sistema DEBE ofrecer "Continuar con Google" en "Iniciar sesión", "Crea tu cuenta" y "Activa tu cuenta", solo sin sesión iniciada.
- **FR-002**: El sistema DEBE pedir a Google solo la identidad, el nombre y el correo. Guarda únicamente el identificador de Google en la cuenta; NO DEBE guardar las credenciales de acceso que entrega Google ni la foto de perfil.
- **FR-003**: El sistema DEBE comprobar que cada respuesta de Google corresponde a un proceso iniciado en el mismo navegador y rechazar las alteradas, repetidas o ajenas.
- **FR-004**: El sistema DEBE rechazar las cuentas de Google cuyo correo no esté verificado por Google.
- **FR-005**: El sistema DEBE buscar primero la cuenta vinculada al identificador de Google y, solo si no hay ninguna, la cuenta con el mismo correo normalizado.
- **FR-006**: Al entrar con Google, el sistema DEBE aplicar las reglas de sesión de la 002: regenerar el identificador de sesión, vencer a los 60 minutos de inactividad, no ofrecer "Recordarme" y llevar a la página intentada o a la inicial del rol efectivo.
- **FR-007**: El sistema DEBE comprobar el estado de la cuenta en cada inicio con Google. Una cuenta de staff desactivada o con la invitación sin aceptar NO DEBE entrar, vincularse ni activarse desde "Iniciar sesión" o "Crea tu cuenta".
- **FR-008**: Si la persona cancela o Google falla, el sistema DEBE llevarla a la pantalla de origen con un aviso en español, sin detalles técnicos ni datos personales.
- **FR-009**: Entrar con Google NO DEBE cambiar el rol, el nombre ni el correo guardados de una cuenta existente.
- **FR-010**: Cuando alguien usa "Continuar con Google" desde "Iniciar sesión" con un correo que no tiene cuenta, el sistema NO DEBE crear una cuenta ni iniciar un registro. DEBE mostrar en "Iniciar sesión" un aviso que diga que no hay una cuenta con ese correo, ofrezca el enlace a "Crea tu cuenta" para madres y padres de familia y aclare que el staff debe esperar la invitación de la administradora. El aviso no repite el correo.

**Vinculación con una cuenta existente**

- **FR-011**: Una cuenta DEBE poder vincularse como máximo a una cuenta de Google, y una cuenta de Google a una sola cuenta del sistema.
- **FR-012**: Vincular Google NO DEBE impedir que una cuenta con el correo ya verificado siga usando su contraseña.
- **FR-013**: Si Google confirma la misma dirección guardada en una cuenta de padre sin verificar y la vinculación se completa, el correo DEBE quedar verificado sin usar el correo 1.
- **FR-014**: Al usar Google por primera vez con el correo de una cuenta existente, el sistema DEBE vincularla directamente, sin pedir la contraseña.
- **FR-014a**: Si el correo de esa cuenta nunca se verificó, el sistema DEBE, en la misma operación, anular su contraseña, cerrar sus sesiones abiertas, dejar sin efecto los enlaces de recuperación pendientes y verificar el correo. La persona ve un aviso de que puede crear una contraseña nueva.

**Registro de padres**

- **FR-015**: Continuar con Google DEBE crear solo cuentas con rol padre. Nadie obtiene por este medio una cuenta de administradora o de staff, sea cual sea el dominio de su correo.
- **FR-016**: Antes de crear la cuenta, "Completa tus datos" DEBE pedir nombre(s), apellido paterno, apellido materno (opcional) y teléfono, con las validaciones de la 002. Muestra el correo de Google sin permitir cambiarlo y no pide contraseña.
- **FR-017**: La cuenta creada con Google DEBE quedar vinculada, sin contraseña, con el correo verificado y los avisos activados, y con la sesión iniciada. NO DEBE enviarse el correo 1.
- **FR-018**: Los datos recibidos de Google DEBEN conservarse solo mientras dura el registro, nunca en direcciones, y descartarse si la persona lo abandona (S-05).

**Cuentas sin contraseña**

- **FR-019**: Toda cuenta sin contraseña que pueda recibir el correo 2 (002 y 003) DEBE poder crear una con "¿Olvidaste tu contraseña?". Crearla no quita el vínculo con Google.
- **FR-020**: En "Mi cuenta", un padre sin contraseña DEBE ver "Crear contraseña" en lugar de "Cambiar contraseña", con un botón que envía el correo 2 al correo de su cuenta, con los límites de la 002. Mientras no tenga contraseña, NO DEBE poder cambiar su correo. Las cuentas con contraseña siguen las reglas de la 002 sin cambios.

**Activación de staff**

- **FR-021**: "Activa tu cuenta" DEBE permitir activar con Google una invitación vigente, solo si el correo que confirma Google es el de la invitación.
- **FR-022**: Al activar con Google, el sistema DEBE hacer lo mismo que la activación con contraseña de la 003 (estado, fecha, correo verificado, enlace usado, sesión y "Tu cuenta está lista"), además de vincular Google y guardar el método "Google", sin crear contraseña.
- **FR-023**: El sistema DEBE volver a comprobar la invitación al regresar de Google. Si dejó de ser válida, muestra "Este enlace ya no es válido" sin activar nada.
- **FR-024**: Elegir otra cuenta de Google, cancelar o un error de Google NO DEBEN consumir la invitación.
- **FR-025**: El token de la invitación NO DEBE enviarse a Google.

**Textos y correo**

- **FR-026**: "Tu cuenta está lista" y "Este enlace ya no es válido" DEBEN mencionar "Continuar con Google" como en `S08`, `MS08`, `S09` y `MS09`. El correo 3 DEBE indicar que la cuenta se activa con contraseña o con Google, como dice `docs/correos.md`.
- **FR-027**: La 004 NO DEBE agregar correos nuevos: `docs/correos.md` no tiene ninguno para vincular Google.

**Auditoría, límites y privacidad**

- **FR-028**: El sistema DEBE registrar en la auditoría, en la misma operación que el cambio: inicio de sesión con Google, vinculación de Google, cuenta de padre creada con Google, cuenta de staff activada con Google, contraseña anulada al vincular una cuenta sin verificar (FR-014a) e intentos rechazados (S-06). Si la auditoría falla, el cambio se revierte y no queda sesión iniciada.
- **FR-029**: Ningún registro de auditoría, registro técnico, mensaje de error ni dirección propia DEBE contener el correo, el nombre, el identificador de Google ni las credenciales que entrega Google.
- **FR-030**: El sistema DEBE limitar los intentos de "Continuar con Google" y los envíos de "Completa tus datos", con el aviso de advertencia de la 002 (S-07).

**Interfaz**

- **FR-031**: Las pantallas DEBEN implementar los diseños en celular (360 px) y escritorio con los componentes de la 001 y la 002. El botón de Google debe poder usarse con teclado y lector de pantalla, y medir al menos 44 px de alto.
- **FR-032**: Diferencias con los diseños:
  - `P02` y `MP02` no muestran "Continuar con Google", pero `docs/disenos/indice.md` dice que aparece en "Crea tu cuenta" y `docs/funcionalidades.md` incluye el registro con Google. Se agrega (aclaración del 2026-12-18); su posición está en S-08.
  - "Completa tus datos" no tiene diseño; se adapta de "Crea tu cuenta".
  - "Crear contraseña" en "Mi cuenta" y el aviso de FR-010 no tienen diseño; se adaptan de `P11`/`MP11` y de los avisos de la 001.
  - `S08` dice "con tu contraseña o con 'Continuar con Google'". A quien activó con Google no se le menciona la contraseña, porque no tiene.
  - El aviso de `12` ("Recibirá un correo para crear su contraseña") se ajusta para mencionar también Google (S-09).
- **FR-033**: Cada caso en que no se permite entrar, vincular, registrar o activar DEBE tener una prueba automática que lo demuestre, sin depender del servicio real de Google.

### Entidades clave

- **Cuenta (`User`)**: la 004 le agrega `google_id` (único; vacío si no está vinculada). La contraseña está vacía si la cuenta solo usa Google.
- **Método de activación (`MetodoActivacion`)**: de la 003; la 004 empieza a usar `google`.
- **Invitación de staff (`InvitacionStaff`)**: de la 003; la 004 la consume también al activar con Google.
- **Registro pendiente con Google**: datos de Google que esperan en "Completa tus datos". Es temporal y no es una cuenta.
- **Registro de auditoría**: de la 001; la 004 agrega las acciones de FR-028.

## Criterios de éxito *(obligatorio)*

### Resultados medibles

- **SC-001**: Una persona con su cuenta vinculada y la sesión de Google abierta entra al sistema en menos de 15 segundos, en celular y en escritorio.
- **SC-002**: Un padre nuevo crea su cuenta con Google y llega a su página inicial en menos de 1 minuto, sin abrir su correo.
- **SC-003**: Una persona invitada activa su cuenta con Google en menos de 1 minuto desde que abre el enlace.
- **SC-004**: El 100 % de los intentos con Google de cuentas de staff desactivadas o sin activar se rechazan.
- **SC-005**: El 100 % de las activaciones con un correo distinto al de la invitación se rechazan, y el enlace sigue sirviendo.
- **SC-006**: Ningún correo termina con dos cuentas, ni ninguna cuenta de Google vinculada a dos cuentas del sistema, aunque el proceso se repita o se haga en paralelo.
- **SC-007**: Con Google no disponible, el 100 % de las personas con contraseña puede seguir entrando.
- **SC-008**: Cada acción de FR-028 deja exactamente un registro propio en la auditoría, sin correos, nombres ni identificadores de Google.
- **SC-009**: Cada criterio de aceptación tiene al menos una prueba automática, incluidas las de acceso denegado.

## Supuestos

### Propuestas por confirmar

Ningún documento define estos puntos. El equipo debe confirmarlos o cambiarlos en `/speckit-clarify`:

- **S-01**: a una persona con la invitación sin aceptar se le indica que abra su enlace de invitación. Con contraseña, la 003 muestra el mensaje genérico; aquí Google ya confirmó que el correo es suyo, así que no se revela nada a terceros.
- **S-02**: cambiar el correo en "Mi cuenta" conserva el vínculo con Google.
- **S-03**: si la cuenta ya está vinculada a otra cuenta de Google, el mensaje pide entrar con su contraseña o con la cuenta de Google que vinculó.
- **S-04**: Google muestra siempre el selector de cuentas, aunque haya una sola sesión de Google abierta.
- **S-05**: un registro sin terminar se descarta al vencer la sesión (60 minutos) o al empezar otro.
- **S-06**: se auditan como inicio de sesión fallido los rechazos por cuenta desactivada, invitación sin aceptar y vínculo con otra cuenta de Google. No se auditan las cancelaciones ni los errores de Google.
- **S-07**: 10 intentos por minuto por dirección IP para "Continuar con Google" y 10 envíos por hora por dirección IP para "Completa tus datos", como "Crea tu cuenta" en la 002.
- **S-08**: en "Crea tu cuenta", el botón va arriba del formulario, con un separador, como en `S07`.
- **S-09**: el aviso de "Invitar staff" dice "Recibirá un correo para activar su cuenta con Google o con una contraseña. Solo verá datos de menores en los eventos asignados y mientras estén en curso."
- **S-10**: no hay opción para desvincular Google ni para vincularlo desde "Mi cuenta"; la vinculación ocurre solo al entrar.
- **S-11**: se acepta cualquier cuenta de Google, no solo las de UABC. Al staff lo limita el correo de su invitación.
- **S-12**: si una instalación no tiene configuradas las credenciales de Google, el botón no se muestra y todo lo demás funciona. El modo demo conserva "Entrar como…" sin usar Google.
- **S-13**: el enlace del correo 2 funciona también con la sesión abierta. Hoy la 002 manda a la página inicial a quien lo abre con sesión, así que un padre que lo pide desde "Mi cuenta" no podría usarlo sin cerrar sesión. Al guardar la contraseña se cierran todas sus sesiones y vuelve a "Iniciar sesión", como en la 002.
- **S-14**: si una cuenta ya tuvo un correo verificado y lo cambió por otro que sigue sin verificar, Google no la vincula: la persona debe entrar con su contraseña y verificar el correo nuevo. Sin esta regla, un error al escribir el correo nuevo daría la cuenta, con los datos de los hijos, a quien tenga ese correo.

### Supuestos tomados de los documentos

- El teléfono es obligatorio para los padres y los nombres se guardan en tres columnas (`docs/modelo-de-datos.md`); Google no entrega el teléfono ni separa los apellidos, por eso existe "Completa tus datos".
- El correo que confirma Google no necesita el correo 1, porque su fin es comprobar que el correo pertenece a la persona.
- La administradora y el staff no tienen pantalla para editar sus datos (`docs/permisos.md`): crean o cambian su contraseña con el correo 2.

## Dependencias

- **001**: componentes, layouts, `RegistrarEnAuditoria` y modo demo.
- **002**: pantallas "Iniciar sesión", "Crea tu cuenta" y "Mi cuenta", normalización y validación de datos de contacto, correo 2, límites, redirección tras iniciar sesión y `tieneContrasena()`.
- **003 (PR #10, en revisión; bloquea la implementación)**: `EstadoCuentaStaff`, `MetodoActivacion` (ya incluye Google), invitaciones, reglas de activación, rechazo de cuentas desactivadas, rol efectivo y las pantallas de activación. Su aviso para la 004 pide rechazar al staff no activo igual que el inicio con contraseña, activar con el método Google, agregar el botón a "Activa tu cuenta" y la mención en el correo 3.
- **005**: `docs/decisiones-funcionales.md` dice que eliminar la cuenta se confirma con la contraseña. La 005 debe resolver cómo lo hace un padre sin contraseña; conviene que siga la respuesta a P3: crear antes una contraseña con el correo 2.
- **Componente nuevo del stack**: la constitución ya aprueba la biblioteca para el inicio con Google, pero todavía no está instalada. El plan la registra en `docs/manual-tecnico/dependencias.md`.
- **Documentación**: la 004 actualiza los manuales, el catálogo de auditoría, el glosario si agrega términos y "Piezas ya disponibles".

## Pendientes externos

No dependen del código y no bloquean el plan:

- **Proyecto de Google Cloud**: por ahora es del equipo, de tipo "Externo". Sus credenciales no se suben al repositorio. Falta decidir si se publicará o quedará en modo de prueba, que limita quién puede entrar.
- **Cuentas UABC**: al implementar se prueba con una cuenta real que la UABC permita entrar a aplicaciones externas con Google. Si no lo permite, el staff y la encargada usarían contraseña.
- **Celulares reales**: se prueban junto con los pendientes de la 001 y la 003. El plan debe revisar qué direcciones de regreso acepta Google en desarrollo, porque hoy los celulares abren el sistema por la red local.
