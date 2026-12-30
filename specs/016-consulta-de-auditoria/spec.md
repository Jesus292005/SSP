# Especificación de la funcionalidad: Consulta de auditoría

**Rama de la funcionalidad**: `016-consulta-de-auditoria`

**Creada**: 2026-12-29

**Estado**: Borrador, en revisión por Jesus

**Entrada**: Descripción del usuario: "Desarrollar la funcionalidad 016 (consulta de auditoría) según la sección 016 de docs/funcionalidades.md, a partir de main."

**Fuentes**: constitución v1.4.1 (principio I y "Registro de auditoría"); `docs/funcionalidades.md` (sección 016); `docs/decisiones-funcionales.md` ("Auditoría", "Cuentas" y "Pendientes"); `docs/permisos.md` ("Listas, reportes y auditoría"); `docs/modelo-de-datos.md` (`registros_auditoria`); `docs/manual-tecnico/auditoria.md` (catálogo de acciones); `docs/disenos/indice.md` (sección 016, sin diseño); `docs/glosario.md`; `CLAUDE.md` (aviso de la 003 para la 006 a la 016).

## Contexto y alcance

Desde la 001, el sistema guarda quién hizo qué y cuándo, pero nadie puede verlo sin entrar a la base de datos. Con la 016, la administradora consulta ese registro en una pantalla, con filtros por usuario, acción y fecha, escrito de forma que se entienda sin conocer el sistema por dentro.

**Incluye**:

- Pantalla "Auditoría", solo para la administradora, con los registros del más reciente al más antiguo.
- Filtros por usuario, acción y fecha, que se pueden combinar.
- Detalle de cada registro: qué cambió, con qué rol actuó la persona y desde qué dirección IP.
- Ver todos los registros de un mismo elemento (un evento, una cuenta y, más adelante, un menor).
- La regla sobre qué datos personales puede guardar la auditoría, que la 005 y las siguientes deben cumplir.

**No incluye**: registrar acciones nuevas (cada funcionalidad registra las suyas); editar, borrar o depurar registros; descargar o imprimir la auditoría; avisos automáticos; el issue #9 (auditoría del bloqueo de inicio de sesión).

### Contradicción sobre los datos personales

La constitución pide borrar de forma definitiva los datos personales cuando un padre elimina su cuenta o el perfil de un hijo, y también que la auditoría no se pueda editar ni borrar. Las dos reglas solo se cumplen a la vez si la auditoría nunca guarda datos personales. Los documentos no lo aseguran:

- `docs/modelo-de-datos.md` dice que se guardan los nombres **y valores** modificados, y solo exceptúa los campos cifrados. El nombre, la fecha de nacimiento, la dirección o el teléfono de un menor no están cifrados.
- El ejemplo de `docs/manual-tecnico/auditoria.md` guarda todos los valores cambiados de un menor, incluido su nombre.
- En el mismo manual, el catálogo afirma que ningún registro guarda nombres de personas. El código actual lo cumple: al editar una cuenta se guarda solo qué campos cambiaron.

Hoy no hay ningún dato personal que corregir, porque los menores todavía no existen en el sistema. La regla debe quedar escrita antes de que la 005 empiece a registrar. Ver FR-019 y FR-020.

## Aclaraciones

### Preguntas abiertas

- P1: ¿Qué guarda la auditoría cuando cambian los datos de un menor o de un tutor? Propuesta: solo qué campos cambiaron, sin sus valores (FR-019).
- P2: ¿Se agrega la consulta de todos los registros de un mismo elemento, aunque `docs/funcionalidades.md` solo pide filtros por usuario, acción y fecha? Propuesta: sí (historia 3).

## Escenarios de usuario y pruebas *(obligatorio)*

### Historia de usuario 1 - Ver qué ha pasado en el sistema (Prioridad: P1)

La administradora abre "Auditoría" en el menú y ve los movimientos más recientes: cuándo ocurrieron, quién los hizo, qué hizo y sobre qué.

**Por qué esta prioridad**: es la funcionalidad misma; los filtros solo la hacen más cómoda.

**Prueba independiente**: hacer varias acciones con distintas cuentas (iniciar sesión, editar un evento como suplente, fallar una contraseña) y comprobar que la administradora las ve en orden y que se entienden.

**Escenarios de aceptación**:

1. **Dado** la administradora, **cuando** abre "Auditoría" en el menú, **entonces** ve los registros del más reciente al más antiguo, con fecha y hora, persona, rol con el que actuó, acción y elemento afectado, todo en español y sin códigos internos.
2. **Dado** un registro hecho durante una suplencia, **entonces** muestra el nombre de la persona y "Suplente", aunque la suplencia ya haya terminado.
3. **Dado** un registro con cambios, **cuando** abre su detalle, **entonces** ve cada campo que cambió, con el valor anterior y el nuevo si se guardaron, o solo el nombre del campo si no. También ve la dirección IP.
4. **Dado** un registro que menciona a otra persona, como asignar staff a un evento, **entonces** el detalle muestra el nombre de esa persona y no su número interno.
5. **Dado** más registros de los que caben en una página, **entonces** se reparten en páginas y al cambiar de página se conservan los filtros.
6. **Dado** una suplente vigente, una persona de staff o un padre, **cuando** abre la dirección de la auditoría, **entonces** el servidor le niega el acceso (403) y la opción no aparece en su menú. Sin sesión, va a "Iniciar sesión".

---

### Historia de usuario 2 - Encontrar algo concreto con filtros (Prioridad: P1)

La administradora quiere saber qué hizo una persona, quién canceló un evento o qué pasó un día determinado.

**Por qué esta prioridad**: con cientos de registros, sin filtros la pantalla no sirve para responder una pregunta. Es lo que pide `docs/funcionalidades.md`.

**Prueba independiente**: con registros de varias personas, acciones y días, aplicar cada filtro por separado y los tres juntos, y comprobar que solo aparece lo que corresponde.

**Escenarios de aceptación**:

1. **Dado** la lista, **cuando** elige una persona, **entonces** ve solo lo que hizo esa persona, incluidos sus intentos fallidos de iniciar sesión.
2. **Dado** la lista, **cuando** elige una acción ("Evento cancelado") o un grupo completo ("Eventos"), **entonces** ve solo esos registros.
3. **Dado** la lista, **cuando** escribe "Desde", "Hasta" o ambas, **entonces** ve los registros de esos días completos, incluidos los dos extremos, en la hora de Tijuana.
4. **Dado** varios filtros a la vez, **entonces** solo aparecen los registros que cumplen todos, y la pantalla dice cuántos son.
5. **Dado** una fecha "Hasta" anterior a "Desde", o una fecha que no existe, **cuando** filtra, **entonces** ve el error junto al campo y conserva lo que eligió.
6. **Dado** filtros sin resultados, **entonces** ve un estado vacío que lo explica, con la acción "Quitar filtros".
7. **Dado** filtros aplicados, **cuando** presiona "Quitar filtros", **entonces** vuelve a ver todos los registros.

---

### Historia de usuario 3 - Ver la historia de un elemento (Prioridad: P2)

La administradora ve un registro sobre un evento o una cuenta y quiere saber todo lo que ha pasado con él. Cuando existan los perfiles de menores, así responderá quién vio o cambió los datos de un menor.

**Por qué esta prioridad**: responder "¿quién vio o cambió los datos de este menor?" es la razón de ser de la auditoría según el manual técnico, y los filtros por usuario, acción y fecha no alcanzan para eso.

**Prueba independiente**: crear, editar y cancelar un evento con dos cuentas distintas, y desde uno de esos registros ver solo los de ese evento.

**Escenarios de aceptación**:

1. **Dado** un registro con un elemento afectado, **cuando** presiona "Ver todo lo de este evento" (o cuenta, o menor), **entonces** ve solo los registros de ese elemento, con su nombre arriba de la lista.
2. **Dado** esa vista, **cuando** agrega filtros por usuario, acción o fecha, **entonces** se combinan con el elemento.
3. **Dado** esa vista, **cuando** presiona "Quitar filtros", **entonces** vuelve a la lista completa.

---

### Casos límite

- **La cuenta que hizo la acción ya se eliminó**: el registro se conserva y dice "Cuenta eliminada" con el rol que tenía.
- **Intento fallido con un correo que no está registrado**: dice "Sin cuenta". El correo escrito nunca se guardó y no se muestra.
- **Acción hecha por el sistema**, como crear la administradora al instalar: también sin cuenta y sin IP; se muestra "Sistema".
- **El elemento afectado ya no existe**: se muestra de forma genérica ("Evento eliminado", "Menor eliminado", "Cuenta eliminada"). Un evento eliminado conserva su nombre en el registro de su eliminación.
- **Acción sin nombre en español** porque una funcionalidad nueva olvidó agregarlo: la pantalla no falla y muestra el código de la acción. Las pruebas lo detectan antes de integrarse.
- **Texto con código o etiquetas** en los valores guardados: se muestra como texto.
- **Llegan registros nuevos mientras se consulta**: aparecen al recargar.
- **Filtros alterados en la dirección** (una persona o acción que no existe): no hay error interno; se muestra el error del filtro o el estado vacío.

## Requisitos *(obligatorio)*

### Requisitos funcionales

**Acceso**

- **FR-001**: Solo la administradora DEBE poder consultar la auditoría. La suplente vigente, el staff y los padres, no. Se comprueba en el servidor en cada petición.
- **FR-002**: "Auditoría" DEBE estar solo en el menú de la administradora.
- **FR-003**: La pantalla DEBE ser solo de lectura: no ofrece ninguna forma de editar, borrar ni agregar registros.

**Lista y detalle**

- **FR-004**: La lista DEBE mostrar fecha y hora, persona, rol con el que actuó, acción y elemento afectado, del más reciente al más antiguo, en páginas de 25.
- **FR-005**: Cada acción del catálogo de `docs/manual-tecnico/auditoria.md` DEBE tener un nombre en español que se entienda sin conocer el sistema y pertenecer a un grupo (Sesiones, Cuentas, Staff y suplencias, Eventos). Las siguientes funcionalidades agregan las suyas en el mismo lugar.
- **FR-006**: El rol mostrado DEBE ser el que tenía la persona al actuar, no el actual.
- **FR-007**: El detalle DEBE mostrar los campos y datos guardados con nombres en español, los valores anterior y nuevo cuando existan, y la dirección IP.
- **FR-008**: Los campos guardados sin valor DEBEN mostrarse solo con su nombre y la indicación de que el valor no se guarda por privacidad.
- **FR-009**: Las personas y los elementos DEBEN mostrarse con su nombre actual. Si ya no existen, con un texto genérico, sin intentar recuperar su nombre.
- **FR-010**: Las fechas y horas DEBEN mostrarse en la hora de Tijuana.

**Filtros**

- **FR-011**: Se DEBE poder filtrar por persona, por acción o grupo de acciones, y por rango de fechas, solos o combinados.
- **FR-012**: El filtro de persona DEBE ofrecer las cuentas existentes agrupadas por rol, y las opciones "Cuenta eliminada" y "Sin cuenta".
- **FR-013**: Los filtros DEBEN conservarse al cambiar de página, al recargar y al usar "atrás".
- **FR-014**: Los filtros NO DEBEN poner nombres, correos ni otros datos personales en la dirección de la página.
- **FR-015**: La pantalla DEBE decir cuántos registros cumplen los filtros.
- **FR-016**: Desde un registro con elemento afectado se DEBE poder ver todos los de ese elemento. [NEEDS CLARIFICATION: P2, amplía lo que pide `docs/funcionalidades.md`]

**Datos y conservación**

- **FR-017**: Consultar la auditoría NO DEBE crear registros nuevos.
- **FR-018**: Los registros DEBEN conservarse sin límite de tiempo y sin borrado automático hasta que el aviso de privacidad defina un plazo. Aplicar ese plazo será un cambio aparte.
- **FR-019**: La auditoría NO DEBE guardar valores de datos personales de menores, tutores, personas autorizadas ni cuentas (nombres, fecha de nacimiento, teléfono, correo, dirección, escuela, datos de salud, contacto de emergencia, fotos), estén cifrados o no: solo el nombre del campo que cambió. Los datos de los eventos, que no son personales, sí guardan su valor. [NEEDS CLARIFICATION: P1]
- **FR-020**: `docs/modelo-de-datos.md`, `docs/decisiones-funcionales.md`, `docs/manual-tecnico/auditoria.md` (con su ejemplo) y los avisos de `CLAUDE.md` para la 005 y siguientes DEBEN decir lo mismo que FR-019.

**Interfaz**

- **FR-021**: No hay diseño de esta pantalla. DEBE usar los componentes y el estilo de las listas de "Eventos" y "Staff": tabla en escritorio y tarjetas en el celular, desde 360 px.

### Entidades clave

- **Registro de auditoría**: quién actuó, con qué rol, qué hizo, sobre qué elemento, qué campos cambiaron, desde qué IP y cuándo. Ya existe (001) y no cambia.
- **Acción**: tipo de movimiento, con su nombre en español y su grupo.

## Criterios de éxito *(obligatorio)*

### Resultados medibles

- **SC-001**: La administradora averigua quién canceló o cambió un evento determinado en menos de 1 minuto, en celular o escritorio.
- **SC-002**: Con 100,000 registros, la lista aparece en menos de 2 segundos, con cualquier combinación de filtros.
- **SC-003**: El 100 % de los intentos de la suplente, el staff y los padres se rechaza.
- **SC-004**: El 100 % de las acciones que el sistema registra aparece con su nombre en español.
- **SC-005**: Después de eliminar una cuenta, ninguna pantalla de la auditoría muestra su nombre, correo ni teléfono.
- **SC-006**: Cada criterio de aceptación tiene al menos una prueba automática, incluidas las de acceso denegado.

## Supuestos

No vienen de los documentos; se dan por buenos si no hay comentarios en la revisión:

- **S-01**: los registros se conservan sin límite hasta tener el aviso de privacidad (FR-018). La constitución pide que esta especificación defina el plazo, y el aviso sigue pendiente con la encargada.
- **S-02**: consultar la auditoría no se registra (FR-017), porque solo la administradora puede hacerlo.
- **S-03**: al entrar se ven todos los registros, sin un rango de fechas inicial.
- **S-04**: la dirección IP se muestra solo en el detalle. Se conserva en los registros de una cuenta eliminada, ya sin relación con un nombre; el aviso de privacidad debe mencionarla.
- **S-05**: no se descarga ni se imprime.
- **S-06**: el escenario demo agrega registros de ejemplo, para que la pantalla no aparezca vacía.

## Dependencias

- **001**: registro de auditoría, layout y componentes.
- **002, 003, 004 y 007**: acciones que ya se registran.
- **005 (Rafael)**: debe registrar los cambios de menores y tutores según FR-019, y agregar el nombre en español de sus acciones y elementos.
- **006 y 008 a 014**: agregan sus acciones al mismo catálogo.
