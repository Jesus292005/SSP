<!--
Informe de impacto de sincronización (Sync Impact Report)
- Cambio de versión: 1.4.0 → 1.4.1 (PATCH: aclaración de redacción en "Convenciones de código >
  Nombres", acordada en la revisión del PR #7)
- Principios modificados: ninguno
- Secciones agregadas: ninguna
- Secciones aclaradas: "Convenciones de código > Nombres" (las columnas booleanas también pueden
  nombrarse con un verbo o participio que se lea como sí o no, como `recibe_avisos`)
- Secciones eliminadas: ninguna
- TODO pendientes: ninguno
-->
# Constitución del sistema "Explorando, creando e innovando en la FIAD"

Este documento define las reglas no negociables del proyecto. Toda especificación, plan, tarea y línea de código debe cumplirlas. Si otro documento las contradice, esta constitución prevalece.

## Contexto

Web app responsiva que sustituye el proceso en papel del programa "Explorando, creando e innovando en la FIAD" (FIAD, UABC Ensenada): eventos mensuales para niñas y niños, con tres roles (administradora, staff y padres de familia). El sistema guarda datos personales y de salud de menores de edad; su protección es la prioridad del proyecto.

Equipo: dos desarrolladores que trabajan con Claude Code y la metodología Spec-Driven Development (GitHub Spec Kit).

## Principios fundamentales

### I. Protección de los datos de menores (no negociable)

- Cada rol ve solo los datos que necesita: la administradora, todos; el staff, solo los menores del evento al que está asignado y solo mientras el evento está en curso; los padres, solo a sus hijos.
- Estas restricciones se verifican **en el servidor** en cada petición, nunca solo ocultando elementos en la interfaz.
- Los datos de salud de los menores (alergias, medicamentos y condiciones preexistentes) se guardan cifrados en la base de datos. La lista exacta de campos cifrados vive en `docs/modelo-de-datos.md`.
- Los datos personales de menores y tutores nunca se escriben en los logs de la aplicación, en mensajes de error ni en URLs.
- Las fotos de tutores y personas autorizadas siguen las mismas reglas de acceso que los datos de los menores.
- Cuando un padre elimina su cuenta o el perfil de un hijo, sus datos personales, fotos y consentimientos se borran de forma definitiva. Las asistencias de eventos pasados se conservan sin datos que identifiquen al menor.
- Las demos y pruebas usan solo datos simulados.

### II. Seguridad por defecto

- Todo formulario tiene protección CSRF y su entrada se valida en el servidor.
- Toda ruta protegida tiene una Policy o Gate que autoriza la acción.
- Ninguna funcionalidad se considera terminada sin pruebas que demuestren que los roles sin permiso **no** pueden acceder.
- Los requisitos concretos están en la sección "Seguridad".

### III. Especificación antes que código

- Ninguna funcionalidad se implementa sin su especificación (`spec.md`), plan (`plan.md`) y tareas (`tasks.md`) generados con Spec Kit.
- Si durante la implementación aparece un hueco o una contradicción en la especificación, se detiene el trabajo y se actualiza la especificación antes de continuar. El código nunca decide en silencio algo que la especificación no dice.
- Todos los artefactos de Spec Kit se escriben en español.

### IV. Código en español, claro y mantenible

- El código debe poder leerlo y modificarlo una persona que no lo escribió, con ayuda del manual técnico.
- Se prefiere la solución más simple que cumpla la especificación. No se agregan abstracciones, capas ni patrones que la funcionalidad actual no necesite.
- Las convenciones obligatorias están en la sección "Convenciones de código".

### V. Laravel primero, dependencias mínimas

- La base es Laravel y sus herramientas oficiales. Antes de agregar un paquete externo se verifica que Laravel no resuelva ya la necesidad.
- Ninguna dependencia nueva (Composer o npm) se agrega sin aprobación explícita del equipo y sin registrarla en el manual técnico.

### VI. Pruebas obligatorias

- Cada criterio de aceptación de una especificación tiene al menos una prueba automática.
- Se escriben pruebas unitarias para las reglas de negocio y pruebas de integración para los flujos HTTP completos.
- Una tarea no está terminada si las pruebas, el formato o el análisis estático fallan.

### VII. Fiel a los diseños y pensado para el celular

- La interfaz implementa los diseños aprobados en `docs/disenos/`. Cualquier diferencia se justifica en la especificación.
- El diseño se piensa primero para celular y después para escritorio.
- Todos los roles usan el mismo menú lateral; solo cambian sus opciones.

### VIII. Documentación continua

- Cada funcionalidad actualiza el manual de usuario y el manual técnico antes de integrarse a `main`.

## Stack tecnológico

| Pieza | Elección |
|---|---|
| Lenguaje | PHP 8.5 |
| Framework | Laravel 13 |
| Autenticación | Laravel Fortify, con vistas propias en Blade |
| Inicio con Google | Laravel Socialite |
| Base de datos | MySQL 8.4 |
| Frontend | Blade + Tailwind CSS + Alpine.js, compilados con Vite |
| Permisos | Policies y Gates de Laravel (sin paquetes de roles) |
| Correo | Laravel Mail por SMTP; Mailpit en desarrollo |
| PDF del consentimiento | FPDI + FPDF o laravel-dompdf (se decide en la especificación del formato, según el documento oficial) |
| Excel | PhpSpreadsheet |
| Generar QR | endroid/qr-code |
| Leer QR | barcode-detector (lectura nativa del navegador con respaldo en ZXing) |
| Procesar fotos | Extensión GD de PHP (sin paquetes) |
| Pruebas | Pest |
| Calidad | Laravel Pint (formato) y Larastan (análisis estático) |
| Entorno local | Laravel Sail (Docker Desktop + WSL2 en Windows) |
| Integración continua | GitHub Actions |
| Asistencia para agentes de IA | Laravel Boost (dependencia de desarrollo): servidor MCP con documentación de las versiones instaladas y guías de Laravel |

Cambiar cualquier pieza de esta tabla requiere una enmienda a esta constitución.

Laravel Boost escribe sus guías dentro de su propio bloque en CLAUDE.md. Estas guías ayudan con el uso de Laravel, pero no reemplazan esta constitución: si una guía de Boost contradice una regla de aquí, manda esta constitución.

**Despliegue:** publicar el sistema no forma parte del alcance actual. Aun así, no se agregan dependencias que exijan procesos permanentes en el servidor (por ejemplo, Redis o workers de colas siempre activos). Si se usan colas, se usa el driver `database`.

## Convenciones de código

### Idioma

- **En español:** modelos, tablas, columnas, variables, métodos de negocio, clases de acción, mensajes al usuario, comentarios, nombres de rutas propias, URLs, pruebas y documentación.
- **En inglés:** lo que crea o exige el framework: la tabla `users` y el modelo `User`, las columnas de autenticación (`email`, `password`, `email_verified_at`, `remember_token`), las tablas de Laravel (`sessions`, `password_reset_tokens`, `cache`, `jobs`), los sufijos `Controller`, `Request` y `Policy`, los métodos y carpetas de Laravel, y las columnas `created_at`, `updated_at` y `deleted_at`.
- Sin `ñ` ni acentos en identificadores, nombres de archivos ni nombres de carpetas (`disenos`, `anio`).

Ejemplos: `Menor`, `Evento`, `EventoController`, `RegistrarLlegadaRequest`, `EventoPolicy`, `registrarLlegada()`, tabla `menores`, columna `fecha_nacimiento`.

### Nombres

- Clases en `PascalCase`; métodos y variables en `camelCase`; tablas y columnas en `snake_case`.
- Tablas en plural español (`menores`, `eventos`, `inscripciones`).
- Cada modelo declara explícitamente su tabla, porque Laravel pluraliza en inglés (`Menor` → `menors`).
- Columnas booleanas con un nombre que se lea como sí o no: con prefijo `es_` o `tiene_`, o con un verbo o participio (`recibe_avisos`, `autoriza_imagen`, `registrado_en_puerta`).
- Nombres que expliquen la intención; sin abreviaturas salvo las de uso común (`id`, `url`, `qr`, `pdf`).

### Estructura

- **Controladores delgados:** reciben la petición, autorizan, llaman a una acción y devuelven la respuesta.
- **Validación:** siempre en un Form Request.
- **Autorización:** siempre en una Policy o Gate.
- **Reglas de negocio:** en clases de acción dentro de `app/Acciones/`, una por operación (`RegistrarLlegada`, `PromoverDeListaDeEspera`), con un único método público.
- **Vistas:** sin lógica de negocio ni consultas a la base de datos; solo presentan datos.
- **Consultas:** con Eloquent o el query builder; nunca SQL armado concatenando texto.
- **Asignación masiva:** cada modelo define `$fillable` explícitamente.
- **Estados y catálogos:** como `enum` de PHP (`EstadoEvento`, `Rol`), no como textos sueltos.
- Un método hace una sola cosa. Si supera unas 30 líneas, se divide.

### Comentarios

- Se explica el **porqué**, no el qué. No se comenta lo obvio.
- Las clases de acción, Policies y métodos públicos con reglas no evidentes llevan un bloque PHPDoc en español.

## Seguridad

### Sesiones

- Sesiones guardadas en la base de datos.
- La sesión vence tras **60 minutos de inactividad** para todos los roles.
- El identificador de sesión se regenera al iniciar sesión y la sesión se invalida al cerrarla.
- Cookies con `Secure`, `HttpOnly` y `SameSite=Lax`.

### Cuentas y contraseñas

- Contraseñas con el hashing por defecto de Laravel; mínimo 8 caracteres.
- Límite de intentos en el inicio de sesión, la recuperación de contraseña y el reenvío de correos.
- Las respuestas de recuperación de contraseña no revelan si un correo está registrado.
- Los enlaces de invitación, verificación de correo y recuperación de contraseña son de un solo uso, van firmados y vencen. Sus duraciones se definen en las especificaciones.

### Datos y transporte

- Toda la aplicación funciona solo por HTTPS, también en desarrollo (certificado local con mkcert) cuando se prueban la cámara o los celulares.
- Los campos cifrados usan el cast `encrypted` de Laravel. La `APP_KEY` se respalda fuera del repositorio; si se pierde, los datos cifrados no se pueden recuperar.
- Las columnas cifradas no se usan para buscar, filtrar ni ordenar.
- `.env` y cualquier credencial nunca se suben al repositorio.
- `APP_DEBUG` solo está activo en el entorno local; las páginas de error no muestran detalles internos.
- En Blade, los datos de usuario se imprimen siempre escapados (`{{ }}`); `{!! !!}` está prohibido para datos que vengan del usuario.
- El código QR de salida va firmado y vence; el de entrada solo sirve para el evento al que pertenece.

### Archivos subidos

- El único archivo que se sube al sistema son fotos de tutores y personas autorizadas. Son opcionales.
- Se aceptan solo JPG, PNG y WEBP, con un máximo de 5 MB. El tipo se valida por el contenido del archivo, no por su extensión.
- Cada foto se redimensiona y se vuelve a codificar con GD antes de guardarse, lo que elimina sus metadatos (incluida la ubicación GPS).
- Se guardan con un nombre aleatorio en un disco privado, fuera de la carpeta pública, y se entregan solo mediante una ruta que verifica permisos.
- Se borran del disco cuando se elimina la persona, el perfil o la cuenta a la que pertenecen.

### Modo demo

- El sistema incluye un comando que borra la base de datos y la llena con un escenario de datos simulados, y un selector "Entrar como…" para cambiar de usuario sin contraseña.
- El modo demo solo funciona cuando `APP_ENV=local` y está activado explícitamente en `.env`. En cualquier otro caso, sus rutas y comandos no existen.
- Una prueba automática verifica que el modo demo esté desactivado fuera del entorno local.

### Permisos efectivos

- El rol efectivo de un usuario se calcula en cada petición. Una persona de staff con un periodo de suplencia vigente tiene los permisos de suplente solo dentro de ese periodo; al vencer, pierde el acceso sin intervención manual.
- La suplente tiene los permisos operativos de la administradora, pero no puede nombrar ni quitar suplentes, gestionar cuentas de staff ni consultar el registro de auditoría. La lista exacta está en `docs/permisos.md`.
- El acceso del staff a datos de menores depende del estado del evento ("en curso") y se comprueba en el servidor.

## Registro de auditoría

- El sistema guarda un registro de auditoría con: usuario, rol efectivo (indicando si actuó como suplente), acción, entidad afectada y su identificador, campos modificados, IP y fecha y hora.
- Se registran como mínimo:
  - inicios y cierres de sesión, e intentos fallidos;
  - creación, edición y eliminación de perfiles de menores, consentimientos, llegadas, salidas, eventos, inscripciones y cuentas de staff;
  - otorgar y quitar permisos de administradora;
  - consultas al expediente de un menor.
- Para los campos cifrados se registra solo el nombre del campo modificado, nunca su valor.
- El registro solo admite inserciones: nadie puede editarlo ni borrarlo desde la aplicación.
- Quién puede consultarlo y cuánto tiempo se conserva se define en su especificación, junto con el aviso de privacidad.

## Pruebas y calidad

- **Unitarias:** clases de acción, enums y reglas de negocio.
- **Integración (Feature):** cada flujo HTTP de cada historia de usuario, incluyendo los casos de error y de acceso denegado por rol.
- Las pruebas usan MySQL (el mismo motor que la aplicación) y datos generados con factories.
- Antes de cerrar una tarea deben pasar: `pest`, `pint --test` y `larastan`.
- GitHub Actions ejecuta las tres en cada pull request.
- Los comportamientos que solo ocurren con JavaScript en el navegador (animaciones, foco, temporizadores, teclas) se cubren con pruebas automáticas de su HTML y atributos, y su interacción se verifica a mano con una lista de pasos documentada en el quickstart.md de la funcionalidad. Si una funcionalidad necesita pruebas con navegador, se propone como enmienda.

## Compatibilidad

- **Navegadores mínimos:** Google Chrome (Android y escritorio) y Safari en iOS, en sus versiones actuales.
- Las pantallas se prueban en celulares Android y iPhone reales, sobre todo la lectura de QR con la cámara.
- El diseño se revisa en un ancho de 360 px y en escritorio.

## Flujo de trabajo

### Git y GitHub

- `main` siempre debe estar estable; no se trabaja directamente sobre ella.
- Cada funcionalidad se desarrolla en su propia rama, con el nombre que genera Spec Kit (`NNN-nombre-corto`).
- Los números de las funcionalidades se reservan en `docs/funcionalidades.md` antes de crear la especificación, para que los dos desarrolladores no repitan números.
- Todo cambio entra a `main` mediante pull request. No requiere aprobación del otro desarrollador, pero sí que GitHub Actions termine sin errores.
- Commits pequeños, con el formato `tipo: descripción en español` (`feat`, `fix`, `test`, `docs`, `refactor`, `chore`).
- **Autoría:** ningún commit, pull request, comentario de código ni documento menciona a Claude o a Claude Code como autor o coautor (sin líneas `Co-Authored-By` ni "Generated with Claude Code"). Se garantiza con la clave `attribution` en el `.claude/settings.json` del repositorio, que se sube a GitHub para que aplique a los dos desarrolladores.

### Reglas para Claude Code

- Trabaja solo en las tareas de la funcionalidad actual; no modifica código ajeno a ellas.
- No agrega dependencias ni cambia el stack.
- Si la especificación no cubre un caso, se detiene y lo señala en lugar de suponer.
- Al terminar cada tarea ejecuta las pruebas, Pint y Larastan, y corrige lo que falle.
- Actualiza los manuales cuando la tarea cambia el comportamiento o la estructura del sistema.
- Nunca se agrega a sí mismo como autor o coautor en commits, pull requests ni archivos.

## Documentación

| Documento | Ubicación | Contenido |
|---|---|---|
| Manual de usuario | `docs/manual-usuario/` | Cómo usar el sistema, con una sección por rol: administradora, staff y padres de familia. |
| Manual técnico | `docs/manual-tecnico/` | Instalación local, arquitectura, módulos, modelo de datos, seguridad, pruebas y dependencias. |
| Documentos globales | `docs/` | `glosario.md`, `permisos.md`, `modelo-de-datos.md`, `correos.md`, `estados-del-evento.md`, `funcionalidades.md`. |
| Diseños | `docs/disenos/` | Una imagen por pantalla y estado, organizadas por rol, con un `indice.md` que relaciona cada imagen con su funcionalidad. |

Todos los documentos se escriben en Markdown y en español.

## Gobernanza

- Esta constitución prevalece sobre especificaciones, planes, tareas y cualquier otro documento.
- Una enmienda requiere el acuerdo de los dos desarrolladores. Si cambia una regla de negocio, también el visto bueno de la encargada del programa.
- Cada enmienda actualiza la versión con versionado semántico:
  - **mayor:** se elimina o redefine un principio;
  - **menor:** se agrega un principio o sección;
  - **parche:** aclaraciones de redacción.
- `/speckit.analyze` se ejecuta antes de implementar cada funcionalidad para detectar contradicciones con esta constitución.

**Versión**: 1.4.1 | **Ratificada**: 2026-12-05 | **Última enmienda**: 2026-12-17
