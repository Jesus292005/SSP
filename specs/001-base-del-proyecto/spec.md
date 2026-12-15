# Especificación de la funcionalidad: Base del proyecto

**Rama de la funcionalidad**: `001-base-del-proyecto`

**Creada**: 2026-12-14

**Estado**: Borrador

**Entrada**: Descripción del usuario: "Funcionalidad 001-base-del-proyecto. Antes de escribir, lee CLAUDE.md, la sección 001 de docs/funcionalidades.md y los documentos de docs/ que apliquen. Las pantallas de referencia están en docs/disenos/ según la sección 001 de docs/disenos/indice.md. Escribe en español y limítate al alcance de la 001. Lo que no esté definido márcalo para aclarar; no supongas."

**Fuentes**: constitución v1.4.0; `docs/funcionalidades.md` (sección 001); `docs/disenos/indice.md` (sección 001); `docs/permisos.md`; `docs/glosario.md`; `docs/modelo-de-datos.md` (tabla `registros_auditoria`); `docs/decisiones-funcionales.md` (secciones "Auditoría", "Demos" e "Interfaz y código").

## Contexto y alcance

La 001 es la base sobre la que se construyen las funcionalidades 002 a 016. No entrega pantallas de negocio: entrega el entorno de trabajo, las reglas de calidad automatizadas, el esqueleto visual común (layout, menú lateral y componentes), el catálogo de roles, el registro de auditoría, el modo demo base y la estructura de la documentación.

Por la naturaleza de esta funcionalidad, varias de sus "personas usuarias" son los dos desarrolladores del equipo (y sus asistentes de Claude Code), además de la administradora, el staff y los padres que verán el layout común. Las herramientas concretas (entorno local, pruebas, formato, análisis estático, integración continua, asistente de documentación) ya están fijadas por la constitución; esta especificación describe qué debe lograrse con ellas, no cómo se configuran.

**Incluye** (según `docs/funcionalidades.md` y las aclaraciones del 2026-12-14):

- Entorno local reproducible con base de datos y buzón de correo de prueba, y HTTPS local.
- Pruebas automáticas, revisión de formato, análisis estático e integración continua.
- Servidor de documentación para agentes de IA (Laravel Boost) funcionando dentro del entorno local.
- Configuración del repositorio que impide atribuir autoría a Claude.
- Layout común: menú lateral con opciones por rol, encabezado con logotipos y versión móvil del menú.
- Componentes comunes: botones, campos de formulario, etiquetas de estado, avisos breves, ventanas de confirmación y estados vacíos.
- Catálogo de roles (`Rol`) y registro de auditoría (almacenamiento y servicio para escribir en él).
- Modo demo base: comando `demo:preparar` y selector "Entrar como…", solo en local.
- Estructura de `docs/`, incluidos los manuales de usuario y técnico con su índice.
- Columnas propias de `users` que necesita la 001: `nombre`, `apellido_paterno`, `apellido_materno` y `rol`; y quitar la columna `name`.
- Páginas de error 403, 404, 419 (sesión vencida) y 500, con el layout del sistema y textos en español.
- Primera versión de la tabla "Piezas ya disponibles" en `CLAUDE.md`.

**No incluye**: pantallas de negocio; inicio y cierre de sesión con correo y contraseña, recuperación de contraseña, registro de padres, sesiones con vencimiento y límite de intentos (todo eso es 002); suplencias y cálculo del rol efectivo de suplente (003); pantalla de consulta de la auditoría (016); las demás columnas de `users`, que agrega la funcionalidad que les corresponde (002, 003, 004 y 005) según `docs/modelo-de-datos.md`.

## Aclaraciones

### Sesión 2026-12-14

- P: ¿Quién modifica la tabla `users`? → R: La 001 agrega `nombre`, `apellido_paterno`, `apellido_materno` y `rol`, y quita `name`. Las demás columnas las agregan las funcionalidades que les corresponden (002, 003, 004 y 005), según `docs/modelo-de-datos.md`.
- P: ¿Qué ve cada rol al entrar en la 001? → R: Una página provisional por rol con un estado vacío. El menú muestra solo las opciones que ya existen y cada funcionalidad agrega la suya.
- P: ¿Desde dónde se abre "Entrar como…"? → R: Desde su página propia, más un aviso visible "Modo demo" en todas las pantallas con sesión. La 001 lo crea como componente reutilizable; la 002 lo incluirá en la pantalla de iniciar sesión.
- Logotipos: se toman de `docs/disenos/logos/` (`uabc.png` y `fiad.png`); el plan decide a dónde copiarlos dentro del proyecto.
- Páginas de error: entran en la 001 (403, 404, 419 y 500), con el layout del sistema, textos en español y sin detalles internos.
- Confirmado: los avisos breves duran unos 5 segundos, y cada entrada con "Entrar como…" se registra en la auditoría.
- P: Si falla el registro en la auditoría, ¿la acción que se estaba auditando se cancela o se guarda de todos modos? → R: La acción y su registro se guardan juntos: si falla la auditoría, la acción se cancela y la persona ve un aviso de error genérico.
- P: En la 001, que todavía no tiene pantalla de iniciar sesión, ¿qué ve quien abre el sistema sin sesión, y a dónde lleva "Cerrar sesión"? → R: Con el modo demo activo, quien no tiene sesión (y quien cierra sesión) va al selector "Entrar como…". Sin modo demo, ve una página provisional sin menú que dice que el acceso aún no está disponible. La 002 reemplaza ambos destinos por iniciar sesión.
- P: ¿Cuántos usuarios de cada rol debe crear el escenario demo de la 001? → R: 1 administradora, 4 staff y 20 padres.
- P: ¿Qué nivel de accesibilidad deben cumplir el layout y los componentes comunes? → R: Mínimos concretos: contraste AA en textos y etiquetas de estado; todo se usa con teclado (menú, confirmaciones y avisos, con foco visible y Escape); botones y opciones del menú de al menos 44 × 44 px en el celular; etiquetas y errores de los campos ligados a su campo para los lectores de pantalla.

## Escenarios de usuario y pruebas *(obligatorio)*

### Historia de usuario 1 - Entorno de trabajo listo y reglas de calidad automáticas (Prioridad: P1)

Un desarrollador del equipo clona el repositorio en una máquina nueva (Windows con WSL2 y Docker Desktop), sigue el manual técnico y en una sola sesión tiene el sistema funcionando en local, con base de datos, buzón de correo de prueba y HTTPS. Desde ese momento puede ejecutar las pruebas, la revisión de formato y el análisis estático, y cada pull request que abre ejecuta las tres verificaciones de forma automática.

**Por qué esta prioridad**: sin entorno ni verificaciones automáticas no se puede empezar ninguna otra funcionalidad, y la 002 (del otro desarrollador) depende de esta base durante la misma semana.

**Prueba independiente**: en una máquina sin el proyecto, seguir únicamente el manual técnico, levantar el entorno, abrir el sistema en el navegador por HTTPS y ejecutar las tres verificaciones; luego abrir un pull request de prueba y comprobar que la integración continua corre las tres.

**Escenarios de aceptación**:

1. **Dado** un equipo con los requisitos previos descritos en el manual técnico, **cuando** el desarrollador sigue los pasos de instalación, **entonces** el sistema responde en el navegador por HTTPS sin advertencias de certificado en esa máquina.
2. **Dado** el entorno levantado, **cuando** el sistema envía un correo, **entonces** el correo aparece en el buzón de prueba local y no sale a internet.
3. **Dado** el entorno levantado, **cuando** el desarrollador ejecuta las pruebas, el formato y el análisis estático, **entonces** las tres terminan sin errores sobre el código de la 001.
4. **Dado** un pull request hacia `main`, **cuando** se abre o se actualiza, **entonces** la integración continua ejecuta pruebas, formato y análisis estático, y marca el pull request como fallido si alguna falla.
5. **Dado** el entorno levantado, **cuando** el asistente de IA consulta la documentación de Laravel mediante el servidor de Boost, **entonces** obtiene resultados de las versiones instaladas en el proyecto.
6. **Dado** cualquier commit o pull request creado con Claude Code en este repositorio, **cuando** se revisa su mensaje o descripción, **entonces** no contiene líneas de coautoría ni menciones a Claude como autor.

---

### Historia de usuario 2 - Layout común con menú lateral por rol (Prioridad: P1)

Cualquier persona con sesión (administradora, staff o padre) ve el mismo esqueleto en todas las pantallas: en escritorio, un menú lateral verde siempre abierto a la izquierda con los logotipos, el nombre del programa, el subtítulo de su rol, las opciones de su rol, su avatar con iniciales y nombre, y "Cerrar sesión"; en el celular, un encabezado con el botón de menú, los logotipos, el nombre del programa y el avatar, y un menú que se desliza desde la izquierda.

**Por qué esta prioridad**: la constitución exige que todos los roles usen el mismo menú lateral y que el diseño se piense primero para celular; todas las funcionalidades posteriores solo agregan su opción al menú sobre este layout.

**Prueba independiente**: entrar con un usuario de cada rol (mediante el modo demo de la historia 4), ver su página provisional y comprobar en 360 px de ancho y en escritorio que el encabezado, el menú y sus opciones coinciden con los diseños de referencia de la sección 001.

**Escenarios de aceptación**:

1. **Dada** una persona con sesión en un ancho de escritorio, **cuando** abre cualquier pantalla del sistema, **entonces** ve el menú lateral abierto a la izquierda, como en los diseños de escritorio (por ejemplo `staff/S10_Mis-eventos-primera-vez.png`).
2. **Dada** una persona con sesión en un celular de 360 px, **cuando** abre cualquier pantalla, **entonces** ve el encabezado de `admin/M00_Encabezado-movil.png` (botón de menú, dos logotipos, "Explorando, creando e innovando" y avatar con sus iniciales) y el menú está oculto.
3. **Dado** el encabezado móvil, **cuando** la persona toca el botón de menú, **entonces** el menú se desliza desde la izquierda sobre el contenido, que queda oscurecido; **y cuando** toca la "X" o el área oscurecida, el menú se cierra.
4. **Dado** el menú abierto, **cuando** la persona lo recorre, **entonces** ve: logotipos, "Explorando, creando e innovando", el subtítulo de su rol ("FIAD · UABC" para la administradora, "Staff" para el staff y "Familias" para los padres), el título "MENÚ", las opciones de su rol con la opción actual resaltada, y abajo su avatar, su nombre, la descripción de su rol ("Encargada del programa", "Staff" o "Cuenta de familia") y "Cerrar sesión".
5. **Dada** una persona con un rol, **cuando** se muestra el menú, **entonces** solo aparecen las opciones permitidas a su rol; una opción de otro rol nunca se muestra, y además su ruta niega el acceso en el servidor aunque se escriba la dirección a mano.
6. **Dada** una funcionalidad posterior que necesita una opción en el menú, **cuando** el desarrollador la agrega, **entonces** lo hace declarando la opción y los roles que la ven, sin modificar el layout.
7. **Dada** una persona de cualquier rol en la 001, **cuando** entra al sistema, **entonces** ve la página provisional de su rol, con un estado vacío dentro del layout, y el menú muestra solo las opciones que ya existen.

---

### Historia de usuario 3 - Componentes comunes de la interfaz (Prioridad: P2)

Los desarrolladores construyen las pantallas de las funcionalidades 002 a 016 con un conjunto común de piezas visuales: botones, campos de formulario, etiquetas de estado, avisos breves, ventanas de confirmación y estados vacíos, todos con el aspecto de `admin/14_Avisos-y-confirmaciones.png` y `admin/M14_Avisos-y-confirmaciones.png`.

**Por qué esta prioridad**: evita que cada funcionalidad invente su propia versión y garantiza la fidelidad a los diseños, pero las historias 1 y 2 son necesarias antes.

**Prueba independiente**: renderizar cada componente con cada una de sus variantes en una página de prueba disponible solo en local y compararla con los diseños de referencia en escritorio y en 360 px.

**Escenarios de aceptación**:

1. **Dado** un aviso breve de tipo éxito, error, advertencia o informativo, **cuando** se muestra, **entonces** tiene título, texto, el ícono y el color de su tipo (verde con palomita, rojo con "X", ámbar con "!", azul con ícono), como en los diseños.
2. **Dado** un aviso breve en el celular, **cuando** aparece, **entonces** se muestra arriba de la pantalla y desaparece solo después de unos segundos.
3. **Dada** una ventana de confirmación en escritorio, **cuando** se abre, **entonces** aparece centrada con título en forma de pregunta, texto explicativo y los botones "Cancelar" (izquierda) y la acción (derecha).
4. **Dada** una ventana de confirmación en el celular, **cuando** se abre, **entonces** sube desde abajo, con el botón de la acción arriba, ocupando todo el ancho, y "Cancelar" debajo.
5. **Dada** una confirmación de una acción destructiva (por ejemplo, desactivar una cuenta), **cuando** se muestra, **entonces** el botón de la acción es rojo; en las demás, es verde.
6. **Dado** un estado vacío, **cuando** se muestra, **entonces** tiene un ícono dentro de un círculo, un título, un texto y, si se indica, un botón de acción.
7. **Dada** una etiqueta de estado, **cuando** se muestra, **entonces** usa una de las cinco familias de color del diseño: verde (en curso, entregado), ámbar (pendiente, atención), rojo (alergia, error), azul (informativo) y gris (neutro, borrador).
8. **Dado** un campo de formulario con un error de validación, **cuando** se muestra, **entonces** el mensaje de error aparece junto al campo y se conserva lo que la persona había escrito.
9. **Dada** una ventana de confirmación, **cuando** la persona presiona "Cancelar", **entonces** la ventana se cierra y no se ejecuta ninguna acción.

---

### Historia de usuario 4 - Modo demo base (Prioridad: P2)

Un desarrollador, en su entorno local con el modo demo activado, ejecuta un comando que borra la base de datos y la llena con un escenario de datos simulados. Después, desde un selector "Entrar como…", cambia de usuario sin contraseña, también desde un celular conectado a su entorno, para revisar el sistema con cada rol.

**Por qué esta prioridad**: permite probar el layout y las funcionalidades con cada rol antes de que exista el inicio de sesión (002), y es la base del escenario de demostración que cada funcionalidad amplía con su propio seeder.

**Prueba independiente**: en local con el modo demo activado, ejecutar el comando, abrir el selector, entrar como un usuario de cada rol y comprobar que el menú corresponde a ese rol; después, con el modo demo desactivado o en un entorno distinto de local, comprobar que ni el comando ni el selector existen.

**Escenarios de aceptación**:

1. **Dado** el entorno local con el modo demo activado, **cuando** el desarrollador ejecuta `demo:preparar`, **entonces** la base de datos se vacía y se llena con el escenario simulado (1 administradora, 4 staff y 20 padres), y el comando informa qué usuarios creó.
2. **Dado** el escenario preparado, **cuando** el desarrollador elige un usuario en "Entrar como…", **entonces** entra al sistema como ese usuario sin escribir contraseña y ve el layout de su rol.
3. **Dado** un celular en la misma red que el entorno local, **cuando** se abre el selector desde el celular, **entonces** funciona igual que en escritorio.
4. **Dado** el modo demo activo, **cuando** una persona abre cualquier pantalla con sesión, **entonces** ve un aviso "Modo demo" que lleva al selector "Entrar como…"; con el modo demo inactivo, el aviso no aparece.
5. **Dado** que el entorno no es local, o que el modo demo no está activado explícitamente, **cuando** alguien intenta ejecutar el comando o abrir el selector, **entonces** el comando no existe y la dirección del selector responde como una página inexistente.
6. **Dada** una funcionalidad posterior que agrega datos al escenario, **cuando** se ejecuta `demo:preparar`, **entonces** su seeder se ejecuta en el orden definido, después de los de la 001.
7. **Dado** el escenario simulado, **cuando** se revisan sus datos, **entonces** todos son inventados y los correos usan dominios de ejemplo que no pertenecen a personas reales.

---

### Historia de usuario 5 - Registro de auditoría disponible para todas las funcionalidades (Prioridad: P2)

Cada funcionalidad posterior registra quién hizo qué llamando a un único servicio de auditoría. El registro guarda usuario, rol efectivo, acción, entidad afectada y su identificador, campos modificados, IP y fecha y hora, y nadie puede editarlo ni borrarlo desde la aplicación.

**Por qué esta prioridad**: la constitución exige auditar sesiones, cambios en datos de menores, eventos e inscripciones desde la 002; el servicio debe existir antes.

**Prueba independiente**: con pruebas automáticas, escribir registros desde el servicio y comprobar su contenido, que los campos cifrados no guardan valores y que no existe ninguna forma en la aplicación de modificarlos o borrarlos.

**Escenarios de aceptación**:

1. **Dada** una acción con una persona con sesión, **cuando** se registra en la auditoría, **entonces** el registro guarda su usuario, su rol efectivo, la acción, la entidad y su identificador, los campos modificados, la IP y la fecha y hora.
2. **Dada** una acción sin persona identificada (por ejemplo, un intento fallido de inicio de sesión en la 002), **cuando** se registra, **entonces** el registro se guarda sin usuario.
3. **Dado** un cambio que incluye un campo cifrado (alergias, medicamento o condiciones), **cuando** se registra, **entonces** se guarda solo el nombre del campo, nunca su valor anterior ni el nuevo.
4. **Dado** un registro de auditoría existente, **cuando** cualquier parte de la aplicación intenta modificarlo o borrarlo, **entonces** la operación se rechaza.
5. **Dada** una acción auditada, **cuando** el registro de auditoría no se puede guardar, **entonces** la acción se cancela sin dejar cambios y la persona ve un aviso de error genérico.
6. **Dado** un cambio de usuario desde "Entrar como…", **cuando** ocurre, **entonces** queda registrado en la auditoría como un inicio de sesión hecho desde el modo demo.

---

### Historia de usuario 6 - Páginas de error propias (Prioridad: P2)

Cuando una persona intenta abrir algo que no le corresponde, una dirección que no existe, envía un formulario con la sesión vencida o el sistema tiene una falla, ve una página con el aspecto del sistema y un texto claro en español que le dice qué pasó y cómo seguir, sin ningún detalle interno.

**Por qué esta prioridad**: todas las funcionalidades niegan accesos con sus Policies desde la 002; la página de acceso denegado y las demás deben existir antes, y nunca deben exponer detalles internos ni datos de menores.

**Prueba independiente**: provocar cada uno de los cuatro errores (403, 404, 419 y 500) con y sin sesión, en escritorio y en 360 px, y comprobar el aspecto, el texto y la ausencia de detalles internos con la configuración de fuera de local.

**Escenarios de aceptación**:

1. **Dada** una persona con sesión, **cuando** intenta abrir una ruta que su rol no puede usar, **entonces** ve la página 403 dentro del layout con su menú, con un texto en español y un enlace para volver a su página inicial.
2. **Dada** cualquier persona, **cuando** abre una dirección que no existe, **entonces** ve la página 404 con un texto en español y un enlace para volver.
3. **Dada** una persona cuya sesión venció, **cuando** envía un formulario, **entonces** ve la página 419, que le explica que su sesión venció y le ofrece volver a entrar.
4. **Dada** una falla inesperada del sistema, **cuando** ocurre fuera del entorno local, **entonces** la persona ve la página 500 en español, sin rutas de archivos, consultas, trazas ni datos de la petición.
5. **Dada** una persona sin sesión, **cuando** ve cualquiera de estas páginas, **entonces** se muestra con los logotipos y el nombre del programa, pero sin menú lateral.
6. **Dada** cualquiera de las cuatro páginas, **cuando** se revisa su dirección y su contenido, **entonces** no contiene datos personales de menores ni de tutores.

---

### Historia de usuario 7 - Documentación y piezas disponibles (Prioridad: P3)

El otro desarrollador (y su Claude Code) encuentra en `docs/` los manuales de usuario y técnico con su índice, y en `CLAUDE.md` la tabla "Piezas ya disponibles" con todo lo que la 001 dejó listo para reutilizar.

**Por qué esta prioridad**: la constitución exige documentación continua y la tabla evita duplicar piezas entre las dos ramas paralelas; se completa al final de la funcionalidad.

**Prueba independiente**: revisar que existen los índices de ambos manuales, que el manual técnico permite instalar el entorno (historia 1) y que cada pieza creada en la 001 aparece en la tabla con su ruta y su propósito.

**Escenarios de aceptación**:

1. **Dado** el repositorio al terminar la 001, **cuando** se abre `docs/manual-tecnico/`, **entonces** contiene un índice y, al menos, las secciones de instalación local, arquitectura (layout, menú, componentes, auditoría, modo demo y páginas de error), pruebas y calidad, y dependencias.
2. **Dado** el repositorio al terminar la 001, **cuando** se abre `docs/manual-usuario/`, **entonces** contiene un índice con una sección por rol (administradora, staff y padres de familia) y la descripción del menú y de los avisos y confirmaciones comunes.
3. **Dado** `CLAUDE.md` al terminar la 001, **cuando** se lee la tabla "Piezas ya disponibles", **entonces** lista cada componente, servicio, enum y comando que creó la 001, con su ruta, para qué sirve y la funcionalidad "001".

---

### Casos límite

- **Nombre largo en el menú o el encabezado**: el nombre de la persona y el del programa se ajustan en varias líneas o se recortan sin romper el layout en 360 px.
- **Persona sin apellido materno**: las iniciales del avatar se calculan con el nombre y el apellido paterno.
- **Rol sin opciones adicionales en el menú todavía** (en la 001 ninguna funcionalidad de negocio existe): el menú se muestra igual, con su encabezado, su pie y "Cerrar sesión".
- **Varios avisos breves seguidos**: se apilan sin taparse entre sí y cada uno desaparece por su cuenta.
- **Ventana de confirmación abierta y la persona toca fuera de ella o presiona Escape**: se cierra sin ejecutar la acción.
- **`demo:preparar` ejecutado con el modo demo desactivado**: el comando no existe; no borra nada.
- **Selector "Entrar como…" con la base de datos vacía** (sin haber ejecutado el comando): muestra un estado vacío que indica ejecutar `demo:preparar`.
- **Usuario elegido en el selector que ya no existe** (por ejemplo, porque se volvió a preparar el escenario): se rechaza el cambio y se muestra un aviso de error.
- **El servicio de auditoría recibe datos personales de un menor en los campos modificados**: solo se guardan nombres de campos para los cifrados; los registros técnicos de la aplicación nunca contienen datos de menores ni de tutores.
- **Falla al escribir en la auditoría**: la acción que se estaba auditando se cancela por completo (no queda guardada ninguna parte) y la persona ve un aviso de error genérico, sin datos personales ni detalles internos.
- **Error 500 dentro de una página con sesión**: si no se puede armar el menú (por ejemplo, porque falla la base de datos), la página 500 se muestra con la versión sin menú.
- **Un color de los diseños no alcanza el contraste AA** (por ejemplo, el texto de una etiqueta de estado sobre su fondo): se oscurece el tono lo mínimo necesario para cumplir FR-054, y la diferencia se anota en el manual técnico como desviación justificada de los diseños.
- **Persona sin sesión que abre una pantalla con sesión**: llega a la entrada del sistema (FR-053), no a una página de error.
- **Ruta que no existe y además es del modo demo con el modo demo desactivado**: responde con la página 404, igual que cualquier otra dirección inexistente.

## Requisitos *(obligatorio)*

### Requisitos funcionales

**Entorno y calidad**

- **FR-001**: El proyecto DEBE poder levantarse en local con el stack de la constitución (aplicación, base de datos y buzón de correo de prueba) siguiendo únicamente los pasos del manual técnico.
- **FR-002**: El entorno local DEBE poder servirse por HTTPS con un certificado local de confianza en la máquina del desarrollador, para probar la cámara y los celulares.
- **FR-003**: En el entorno local, todo correo DEBE llegar al buzón de prueba y ninguno DEBE salir a internet.
- **FR-004**: El proyecto DEBE incluir pruebas automáticas, revisión de formato y análisis estático que se puedan ejecutar con un comando cada uno, y que terminen sin errores al cerrar la 001.
- **FR-005**: La integración continua DEBE ejecutar pruebas, formato y análisis estático en cada pull request hacia `main` y marcarlo como fallido si alguna verificación falla.
- **FR-006**: Las pruebas DEBEN ejecutarse contra el mismo motor de base de datos que usa la aplicación.
- **FR-007**: El servidor de documentación para agentes de IA (Laravel Boost) DEBE estar instalado como dependencia de desarrollo y ejecutarse a través del entorno local, y sus guías en `CLAUDE.md` DEBEN quedar dentro de su propio bloque, sin reemplazar las reglas del proyecto.
- **FR-008**: El repositorio DEBE conservar la configuración compartida de Claude Code que desactiva la atribución en commits y pull requests (ya existe en `.claude/settings.json`; la 001 verifica que se mantiene).
- **FR-009**: `APP_DEBUG` DEBE estar activo solo en el entorno local.

**Roles**

- **FR-010**: El sistema DEBE definir el catálogo de roles con exactamente tres valores: administradora, staff y padre. La suplencia NO es un rol (se calcula en la 003).
- **FR-011**: Cada usuario DEBE tener exactamente un rol, y el rol DEBE determinar las opciones del menú y el subtítulo y la descripción que se muestran en él.
- **FR-012**: La 001 DEBE agregar a la tabla `users` las columnas `nombre`, `apellido_paterno`, `apellido_materno` (opcional) y `rol`, y quitar la columna `name`. NO DEBE agregar ninguna otra columna de `users`: las demás las agregan las funcionalidades que les corresponden (002, 003, 004 y 005), según `docs/modelo-de-datos.md`.

**Layout y menú**

- **FR-013**: Todas las pantallas con sesión DEBEN usar el mismo layout, con el mismo menú lateral para los tres roles; solo cambian sus opciones.
- **FR-014**: En escritorio, el menú lateral DEBE mostrarse siempre abierto a la izquierda; en el celular, DEBE ocultarse detrás de un botón de menú en el encabezado y abrirse deslizándose desde la izquierda sobre el contenido oscurecido.
- **FR-015**: El encabezado móvil DEBE mostrar el botón de menú, los dos logotipos (UABC y FIAD, tomados de `docs/disenos/logos/uabc.png` y `docs/disenos/logos/fiad.png`), el texto "Explorando, creando e innovando" y un avatar con las iniciales de la persona.
- **FR-016**: El menú DEBE mostrar los dos logotipos, el nombre del programa, el subtítulo del rol ("FIAD · UABC", "Staff" o "Familias"), el título "MENÚ", las opciones del rol con la opción actual resaltada, y en el pie el avatar con iniciales, el nombre de la persona, la descripción del rol ("Encargada del programa", "Staff" o "Cuenta de familia") y "Cerrar sesión".
- **FR-017**: Las opciones del menú DEBEN declararse en un solo lugar, indicando para cada una su texto, su ícono, su destino y los roles que la ven, de modo que las funcionalidades posteriores agreguen su opción sin modificar el layout.
- **FR-018**: Al entrar, cada rol DEBE ver una página provisional propia con un estado vacío dentro del layout. El menú DEBE mostrar solo las opciones que ya existen; en la 001 no hay opciones de negocio, y cada funcionalidad agrega la suya. Las funcionalidades que crean la pantalla inicial de cada rol ("Inicio" en la 015, "Mis hijos" en la 005 y "Mis eventos" en la 007) reemplazan la página provisional de ese rol.
- **FR-019**: Que una opción no aparezca en el menú NO DEBE ser la única protección: toda ruta con sesión DEBE estar autorizada en el servidor según el rol, y cada ruta protegida que cree la 001 DEBE tener pruebas que demuestren que los roles sin permiso no pueden acceder.
- **FR-020**: El layout DEBE verse correctamente en un ancho de 360 px y en escritorio, en Chrome (Android y escritorio) y Safari en iOS.
- **FR-021**: "Cerrar sesión" DEBE aparecer en el menú de los tres roles. En la 001 DEBE terminar la sesión abierta con el modo demo (invalidarla y regenerar el token), registrar en la auditoría `sesion.cerrada` con `origen: modo_demo` mediante el mismo servicio de auditoría, y llevar a la entrada del sistema (FR-053). La 002 reemplaza este cierre por el cierre de sesión real, con su propia auditoría.

**Componentes comunes**

- **FR-022**: El sistema DEBE ofrecer botones en las variantes que aparecen en los diseños: principal (verde), destructivo (rojo) y secundario (borde, fondo blanco), con un estado deshabilitado.
- **FR-023**: El sistema DEBE ofrecer campos de formulario con etiqueta, el valor escrito por la persona y un mensaje de error junto al campo cuando la validación del servidor falla.
- **FR-024**: El sistema DEBE ofrecer etiquetas de estado en cinco familias de color: verde (en curso, entregado), ámbar (pendiente, atención), rojo (alergia, error), azul (informativo) y gris (neutro, borrador).
- **FR-025**: El sistema DEBE ofrecer avisos breves de cuatro tipos (éxito, error, advertencia e informativo), con título, texto e ícono; en el celular aparecen arriba de la pantalla y desaparecen solos.
- **FR-026**: El sistema DEBE ofrecer ventanas de confirmación con título en forma de pregunta, texto explicativo, botón "Cancelar" y botón de la acción (verde o rojo si es destructiva); en escritorio aparecen centradas y en el celular suben desde abajo, con la acción arriba y "Cancelar" debajo.
- **FR-027**: Cerrar una ventana de confirmación con "Cancelar", tocando fuera de ella o con Escape NO DEBE ejecutar la acción.
- **FR-028**: El sistema DEBE ofrecer un estado vacío con ícono en un círculo, título, texto y un botón de acción opcional.
- **FR-029**: Los componentes DEBEN imprimir siempre escapado el texto que proviene de las personas usuarias.
- **FR-030**: DEBE existir una página, disponible solo en el entorno local, que muestre todos los componentes con sus variantes, para compararlos con los diseños.

**Registro de auditoría**

- **FR-031**: El sistema DEBE guardar registros de auditoría con: usuario (opcional), rol efectivo, acción, tipo de entidad e identificador (opcionales), campos modificados (opcional), IP y fecha y hora, según la tabla `registros_auditoria` de `docs/modelo-de-datos.md`.
- **FR-032**: DEBE existir un único servicio para escribir en la auditoría, que usen todas las funcionalidades. Cada acción auditada y su registro DEBEN guardarse juntos: si el registro de auditoría no se puede guardar, la acción DEBE cancelarse sin dejar cambios y la persona DEBE ver un aviso de error genérico.
- **FR-033**: El rol efectivo que se guarda DEBE poder indicar que la persona actuó como suplente; en la 001 se guarda el rol del usuario, y la 003 añade el cálculo de la suplencia sin cambiar la forma de llamar al servicio.
- **FR-034**: Para los campos cifrados (alergias, medicamento y condiciones) el servicio DEBE guardar solo el nombre del campo, nunca su valor.
- **FR-035**: El registro de auditoría DEBE admitir solo inserciones: la aplicación NO DEBE ofrecer ninguna forma de editarlo ni de borrarlo, y cualquier intento DEBE rechazarse.
- **FR-036**: Las acciones DEBEN nombrarse con el formato `entidad.accion` en español (por ejemplo `menor.consultado`, `llegada.registrada`), y el catálogo de acciones registradas DEBE documentarse en el manual técnico.

**Modo demo**

- **FR-037**: El modo demo DEBE funcionar solo si el entorno es local y está activado explícitamente en la configuración; en cualquier otro caso, su comando y sus rutas NO DEBEN existir.
- **FR-038**: El comando `demo:preparar` DEBE borrar la base de datos y llenarla con el escenario simulado, ejecutando primero los datos de la 001 y después, en un orden definido, los seeders que agreguen las funcionalidades posteriores.
- **FR-039**: El escenario de la 001 DEBE incluir exactamente 1 administradora, 4 personas de staff y 20 padres, todos con datos inventados (nombre, apellidos y rol) y correos de dominios de ejemplo. Las funcionalidades posteriores completan los datos de sus columnas y sus entidades con sus propios seeders.
- **FR-040**: El selector "Entrar como…" DEBE listar los usuarios del escenario agrupados por rol y permitir entrar como cualquiera de ellos sin contraseña, desde escritorio y desde el celular.
- **FR-041**: El selector "Entrar como…" DEBE estar disponible en una página propia del modo demo. Además, cuando el modo demo está activo, todas las pantallas con sesión DEBEN mostrar un aviso visible "Modo demo" que lleve al selector. El aviso DEBE ser un componente reutilizable, para que la 002 lo incluya en la pantalla de iniciar sesión, y NO DEBE mostrarse cuando el modo demo está inactivo.
- **FR-042**: Cada entrada mediante "Entrar como…" DEBE registrarse en la auditoría como inicio de sesión hecho desde el modo demo, y DEBE regenerar el identificador de sesión.
- **FR-043**: DEBE existir una prueba automática que demuestre que el modo demo no está disponible fuera del entorno local ni con el modo demo desactivado.

**Documentación**

- **FR-044**: `docs/` DEBE contener `manual-usuario/` y `manual-tecnico/`, cada uno con un índice.
- **FR-045**: El manual técnico DEBE explicar la instalación local (incluido el HTTPS local y cómo abrir el sistema desde un celular), la arquitectura de la 001 (layout, menú, componentes, roles, auditoría, modo demo y páginas de error), cómo ejecutar las verificaciones de calidad y la lista de dependencias.
- **FR-046**: El manual de usuario DEBE tener una sección por rol y describir el menú, los avisos breves y las ventanas de confirmación comunes.
- **FR-047**: La tabla "Piezas ya disponibles" de `CLAUDE.md` DEBE listar cada pieza que la 001 deja para reutilizar, con su ruta, para qué sirve y la funcionalidad "001".

**Privacidad**

- **FR-048**: Ninguna pieza de la 001 DEBE escribir datos personales de menores o tutores en los registros técnicos de la aplicación, en mensajes de error ni en URLs.

**Páginas de error**

- **FR-049**: El sistema DEBE mostrar páginas propias para los errores 403 (acceso denegado), 404 (página inexistente), 419 (sesión vencida) y 500 (falla del sistema), con textos en español que digan qué pasó y cómo seguir.
- **FR-050**: Con sesión, las páginas 403 y 404 DEBEN mostrarse dentro del layout con el menú del rol; sin sesión, y siempre la 419 y la 500, DEBEN mostrarse con los logotipos y el nombre del programa, sin menú lateral.
- **FR-051**: Cada página de error DEBE ofrecer un enlace para seguir: a la página inicial del rol si hay sesión, o a la entrada del sistema (FR-053) si no la hay.
- **FR-052**: Fuera del entorno local, ninguna página de error DEBE mostrar rutas de archivos, consultas, trazas, datos de la petición ni datos personales.

**Entrada del sistema sin sesión**

- **FR-053**: Mientras no exista la pantalla de iniciar sesión (002), la entrada del sistema DEBE ser: con el modo demo activo, el selector "Entrar como…"; sin modo demo, una página provisional sin menú lateral, con los logotipos y el nombre del programa, que diga que el acceso aún no está disponible. Quien abra una pantalla con sesión sin tenerla, y quien cierre sesión, DEBE llegar a esa entrada. La 002 reemplaza ambos destinos por la pantalla de iniciar sesión.

**Accesibilidad**

- **FR-054**: Los textos y las etiquetas de estado del layout y de los componentes comunes DEBEN tener un contraste de nivel AA de WCAG 2.1 (4.5:1 para texto normal y 3:1 para texto grande) respecto a su fondo.
- **FR-055**: El menú lateral, las ventanas de confirmación y los avisos breves DEBEN poder usarse solo con el teclado, con un foco visible en todo momento. Escape DEBE cerrar el menú móvil y las confirmaciones, y al cerrarse el foco DEBE volver al elemento que los abrió. Los avisos breves NO DEBEN quitarle el foco a la persona, y los lectores de pantalla DEBEN anunciarlos al aparecer. Según la constitución (v1.4.0, "Pruebas y calidad"), estos comportamientos de JavaScript (animación del menú, foco, temporizador de los avisos, Escape) se cubren con pruebas automáticas de su HTML y atributos, y su interacción se verifica a mano con la lista de pasos de `quickstart.md`.
- **FR-056**: En el celular, los botones y las opciones del menú DEBEN tener un área táctil de al menos 44 × 44 px.
- **FR-057**: Cada campo de formulario DEBE tener su etiqueta y su mensaje de error asociados al campo, de modo que un lector de pantalla los anuncie al llegar a él.

### Entidades clave

- **Rol**: catálogo fijo de tres valores (administradora, staff, padre). Determina el menú y los permisos base. La suplencia no es un rol.
- **Usuario** (`users`): persona con acceso al sistema. Para la 001 importan su nombre, sus apellidos (para el nombre y las iniciales del avatar) y su rol. El resto de sus columnas lo definen otras funcionalidades (ver FR-012).
- **Registro de auditoría** (`registros_auditoria`): quién hizo qué y cuándo. Atributos: usuario (opcional), rol efectivo, acción, tipo e identificador de la entidad, campos modificados, IP y fecha y hora. Solo admite inserciones.
- **Opción del menú**: texto, ícono, destino y roles que la ven. No se guarda en la base de datos; se declara en el código.
- **Escenario demo**: conjunto de datos simulados que prepara `demo:preparar`; cada funcionalidad aporta su parte.

## Criterios de éxito *(obligatorio)*

### Resultados medibles

- **SC-001**: Un desarrollador que no participó en la configuración tiene el sistema funcionando en local por HTTPS en menos de 60 minutos, siguiendo solo el manual técnico.
- **SC-002**: El 100 % de los pull requests hacia `main` ejecutan las tres verificaciones de calidad, y ninguno con una verificación fallida aparece como aprobado por la integración continua.
- **SC-003**: Al cerrar la 001, las pruebas, el formato y el análisis estático pasan sin errores.
- **SC-004**: En 360 px y en escritorio, el encabezado, el menú de los tres roles y los componentes comunes coinciden con los diseños de la sección 001, sin diferencias que no estén justificadas en esta especificación.
- **SC-005**: Preparar el escenario demo y entrar como un usuario de cada rol toma menos de 2 minutos.
- **SC-006**: Ninguna ruta ni comando del modo demo responde fuera del entorno local o con el modo demo desactivado (verificado por prueba automática).
- **SC-007**: El 100 % de los intentos de editar o borrar un registro de auditoría desde la aplicación se rechazan, y ningún registro contiene el valor de un campo cifrado (verificado por pruebas automáticas).
- **SC-008**: El otro desarrollador puede crear una pantalla nueva con el layout, una opción de menú y al menos un componente común sin modificar ningún archivo de la 001 salvo la declaración de opciones del menú.
- **SC-009**: El 100 % de los errores 403, 404, 419 y 500 se muestran con su página propia en español y, fuera de local, sin detalles internos (verificado por pruebas automáticas).
- **SC-010**: En la página de componentes (FR-030), el 100 % de las combinaciones de texto y fondo cumplen el contraste AA, y una persona puede abrir y cerrar el menú móvil, y confirmar o cancelar una ventana de confirmación usando solo el teclado.

## Supuestos

- Los requisitos previos de cada máquina (WSL2, Docker Desktop y la herramienta para el certificado local) los instala cada desarrollador; el manual técnico los enumera.
- La configuración de atribución de Claude Code ya está en el repositorio (`.claude/settings.json`); la 001 solo verifica que se conserva.
- La duración exacta de los avisos breves no está en los diseños; se usa una duración de unos 5 segundos, suficiente para leerlos, y se documenta en el manual técnico.
- Los íconos del menú y de los componentes siguen el estilo de línea de los diseños; no se agrega ninguna dependencia para ellos.
- El punto verde junto a "Evento en curso" del menú del staff (`staff/MS01b_Menu-abierto.png`) y la propia opción pertenecen a las funcionalidades 007 y 009; la 001 solo permite que una opción del menú muestre un indicador.
- La opción del menú para consultar la auditoría la agrega la 016; la 001 no crea la pantalla de consulta.
- El texto del pie del menú para una persona que actúa como suplente lo define la 003.
- Las sesiones en base de datos, su vencimiento por inactividad, las cookies seguras y el límite de intentos son parte de la 002; la 001 no los configura más allá de lo que trae el proyecto nuevo.
- Las páginas de error no tienen diseño propio; se arman con el layout, el estado vacío y los botones de la 001, por lo que su aspecto es una adaptación justificada de los diseños existentes (constitución, principio VII).
- La página provisional de cada rol no tiene diseño; se arma con el layout y el componente de estado vacío. Lo mismo vale para la página provisional de "acceso aún no disponible" (FR-053), que no lleva menú.
- El aviso "Modo demo" no tiene diseño; se arma con los colores de los avisos informativos o de advertencia de `admin/14_Avisos-y-confirmaciones.png`.
- Los criterios de aceptación que dependen de JavaScript en el navegador (historia 2, escenario 3; historia 3, escenarios 2, 3, 4 y 9; FR-027 y FR-055) se verifican con pruebas automáticas del HTML y los atributos de los componentes, más la lista de pasos manual de `quickstart.md`, como permite la constitución v1.4.0. La 001 no usa pruebas con navegador.
- El escenario completo de demostración ("unas 20 familias, eventos en cada estado, lista de espera y asistencias") se construye por partes: cada funcionalidad agrega su seeder.

## Dependencias

- **Logotipos de la UABC y de la FIAD**: los proporciona el equipo en `docs/disenos/logos/uabc.png` y `docs/disenos/logos/fiad.png`. El plan decide a dónde se copian dentro del proyecto. Sin ellos no se puede dar por terminada la historia 2.
- **002 · Acceso y cuentas**: depende de esta funcionalidad. Parte de la tabla `users` con las columnas de FR-012, incluye el aviso "Modo demo" (FR-041) en la pantalla de iniciar sesión y reemplaza la entrada provisional del sistema (FR-053) por esa pantalla.
