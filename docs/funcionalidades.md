# Funcionalidades del sistema

**Actualizado:** 2026-12-14 · **Estado:** propuesta para revisar en equipo.

Este documento divide el sistema en funcionalidades para trabajarlas con Spec Kit. Cada número se reserva aquí **antes** de ejecutar `/speckit.specify`, para que los dos desarrolladores no repitan números. La rama de cada funcionalidad se llama igual que su clave (`001-base-del-proyecto`).

La columna "Responsable" es una propuesta para repartir el trabajo; el equipo la confirma.

## Resumen por entregable

| # | Funcionalidad | Entregable (semana) | Responsable | Depende de |
|---|---|---|---|---|
| 001 | Base del proyecto | 1 (14–18 dic) | A | — |
| 002 | Acceso y cuentas | 1 (14–18 dic) | B | 001 |
| 003 | Staff y suplencias | 2 (4–8 ene) | A | 002 |
| 004 | Inicio con Google | 2 (4–8 ene) | A | 002, 003 |
| 005 | Perfiles de menores (padres) | 2 (4–8 ene) | B | 002 |
| 006 | Directorio de menores | 2 (4–8 ene) | B | 005 |
| 007 | Eventos | 2 (4–8 ene) | A | 003 |
| 008 | Inscripciones y lista de espera | 2 (4–8 ene) | B | 005, 007 |
| 009 | Día del evento | 3 (11–15 ene) | A | 007, 008 |
| 010 | Vínculo de menores | 3 (11–15 ene) | B | 006 |
| 011 | Lista de asistencia | 3 (11–15 ene) | B | 009 |
| 012 | Códigos QR | 4 (18–22 ene) | A | 009 |
| 013 | Formato prellenado | 4 (18–22 ene) | B | 005 |
| 014 | Reportes | 4 (18–22 ene) | B | 009 |
| 015 | Panel de inicio | 4 (18–22 ene) | B | 006, 008, 009, 010 |
| 016 | Consulta de auditoría | 4 (18–22 ene) | A | 001 |
| — | Simulación, correcciones y entrega | 5 (25–29 ene) | Ambos | Todas |

Las funcionalidades 004–008 se desarrollan durante las vacaciones (21 de diciembre al 1 de enero), sin revisiones con la encargada.

## Orden de trabajo

```
001 ─► 002 ─┬─► 003 ─┬─► 004
            │        └─► 007 ─┐
            └─► 005 ─┬─► 006 ─┼─► 010
                     │        │
                     └────────┴─► 008 ─► 009 ─┬─► 011
                                              ├─► 012
                                              └─► 014
005 ─► 013          006, 008, 009, 010 ─► 015          001 ─► 016
```

Mientras una funcionalidad espera a otra, su responsable puede adelantar la especificación, la aclaración y el plan, que no dependen del código.

## Reglas para trabajar en paralelo

- Cada funcionalidad crea sus propias migraciones, factories y clases de prueba; no modifica las de otra funcionalidad sin avisar.
- El menú lateral y el layout los crea 001; las demás solo agregan su opción del menú.
- Cada funcionalidad agrega sus datos al escenario de demo en su propio seeder (por ejemplo `DemoEventosSeeder`), que el comando `demo:preparar` ejecuta en orden.
- Antes de abrir el pull request se actualiza la rama con `main` y se vuelven a correr las pruebas.

---

## Detalle de cada funcionalidad

Las imágenes de referencia de cada funcionalidad están listadas en `docs/disenos/indice.md`.

### 001 · Base del proyecto

**Incluye:**
- Proyecto Laravel 13 con Sail (PHP 8.5, MySQL 8.4, Mailpit), Tailwind, Alpine y Vite.
- HTTPS local con mkcert.
- Pest, Pint, Larastan y GitHub Actions.
- Laravel Boost (`boost:install`) con su servidor MCP corriendo a través de Sail.
- `.claude/settings.json` con la atribución desactivada.
- Layout común: menú lateral con opciones por rol, encabezado con logotipos, versión móvil del menú.
- Componentes comunes: botones, campos de formulario, etiquetas de estado, avisos breves, ventanas de confirmación y estados vacíos.
- Enum `Rol` y el registro de auditoría (tabla y servicio para escribir en él).
- Columnas de `users` que le tocan: `nombre`, `apellido_paterno`, `apellido_materno` y `rol`; y quitar `name`. Las demás columnas de `users` las agrega la funcionalidad que les corresponde (002, 003, 004 y 005), según `docs/modelo-de-datos.md`.
- Modo demo base: comando `demo:preparar`, selector "Entrar como…" y aviso "Modo demo" reutilizable, solo en local.
- Páginas de error 403, 404, 419 (sesión vencida) y 500, con el layout del sistema, textos en español y sin detalles internos.
- Página provisional por rol con un estado vacío, hasta que cada funcionalidad cree la pantalla inicial de su rol.
- Estructura de `docs/`, incluidos los manuales de usuario y técnico con su índice.
- Primera versión de la tabla "Piezas ya disponibles" en `CLAUDE.md`.

**No incluye:** pantallas de negocio.
**Diseños:** ver la sección 001 de `docs/disenos/indice.md`.

### 002 · Acceso y cuentas

**Incluye:**
- Inicio y cierre de sesión con correo y contraseña (Fortify).
- Recuperación de contraseña (enlace de 60 minutos).
- Registro de padres y verificación de correo (enlace de 24 horas).
- Sesiones en base de datos con vencimiento por 60 minutos de inactividad y límite de intentos.
- Cuenta de la administradora creada al instalar.
- Redirección según el rol al iniciar sesión.
- "Mi cuenta" para padres: datos de contacto, contraseña y activar o desactivar los avisos.
- Correos 1 y 2.
- Columnas de `users` que le tocan: solo `telefono` y `recibe_avisos`. `nombre`, `apellido_paterno`, `apellido_materno` y `rol` ya vienen de la 001, y las columnas de autenticación (`email`, `password`, `email_verified_at`, `remember_token`) ya vienen de Laravel. `google_id` es de la 004; `estado_staff`, `activada_en` y `metodo_activacion` son de la 003; `foto_ruta` es de la 005.
- La pantalla de iniciar sesión incluye el componente del aviso "Modo demo" que crea la 001.

**No incluye:** Google (004), foto del Tutor 1 (005), eliminar cuenta (005).
**Diseños:** ver la sección 002 de `docs/disenos/indice.md`.

### 003 · Staff y suplencias

**Incluye:**
- Invitar staff (enlace de un solo uso, 7 días) y reenviar invitaciones.
- Activar la cuenta con contraseña.
- Lista de staff con el estado y el método de activación.
- Editar, desactivar y reactivar cuentas, y enviar el correo para restablecer contraseña.
- Nombrar y quitar suplentes; cálculo del rol efectivo en cada petición.
- Correos 3 y 10.

**No incluye:** asignar staff a eventos (007), activar con Google (004).
**Diseños:** ver la sección 003 de `docs/disenos/indice.md`.

### 004 · Inicio con Google

**Incluye:**
- "Continuar con Google" para los tres roles (Socialite; proyecto de Google Cloud tipo Externo).
- Registro de padres con Google.
- Activar la cuenta de staff con Google desde la invitación.
- Vincular Google a una cuenta existente con el mismo correo.

**Diseños:** ver la sección 004 de `docs/disenos/indice.md`.

### 005 · Perfiles de menores (padres)

**Incluye:**
- "Mis hijos": agregar y editar hijos, con los campos del formato.
- Tutor 2 y personas autorizadas.
- Fotos del Tutor 1, el Tutor 2 y las personas autorizadas (disco privado, procesadas con GD).
- Campos de salud cifrados y cálculo de "perfil completo".
- Eliminar el perfil de un hijo y eliminar la cuenta completa (borrado y anonimización), con el correo 12.

**No incluye:** descargar el formato prellenado (013) ni el vínculo (010).
**Diseños:** ver la sección 005 de `docs/disenos/indice.md`.

### 006 · Directorio de menores

**Incluye:**
- Directorio con búsqueda por menor o tutor y filtros (todos, sin cuenta de padre, perfil incompleto).
- Expediente del menor con su historial de eventos y consentimientos.
- Registrar un menor con cuenta o sin cuenta, y editar su perfil.
- Registro en la auditoría de las consultas al expediente.

**No incluye:** solicitudes de vínculo (010).
**Diseños:** ver la sección 006 de `docs/disenos/indice.md`.

### 007 · Eventos

**Incluye:**
- Crear, editar, eliminar y cancelar eventos (con mensaje opcional), con las reglas de edición por estado.
- Abrir inscripciones.
- Asignar staff a los eventos.
- Lista de eventos de la administradora con filtros.
- "Mis eventos" del staff, sin datos de menores.
- Lista de eventos para padres.
- Correos 4, 6, 8 y 9.

**No incluye:** comenzar y finalizar (009) ni inscripciones (008).
**Diseños:** ver la sección 007 de `docs/disenos/indice.md`.

### 008 · Inscripciones y lista de espera

**Incluye:**
- Confirmar, desconfirmar y volver a confirmar.
- Lista de espera por orden de llegada, con su posición visible para el padre.
- Promover antes del evento.
- Bloqueo de confirmaciones al comenzar el evento.
- Detalle del evento para padres.
- Correos 5 y 7.

**Diseños:** ver la sección 008 de `docs/disenos/indice.md`.

### 009 · Día del evento

**Incluye:**
- Comenzar evento (solo el día del evento) y finalizar evento (con la lista de menores sin salida).
- Acceso del staff a los datos solo mientras el evento está en curso, y la pantalla "El evento terminó".
- Lista del evento en curso para staff y administradora, con la ficha de cada menor.
- Validar el consentimiento.
- Registrar llegada y salida de forma manual, con las fotos de quienes pueden recoger.
- Registrar en la puerta.
- "Agregar menor registrado" y el botón "Llegó" de la lista de espera.
- Estado "No asistió" al finalizar.
- Corrección de datos de eventos finalizados.

**No incluye:** QR (012) ni lista de asistencia (011).
**Diseños:** ver la sección 009 de `docs/disenos/indice.md`.

### 010 · Vínculo de menores

**Incluye:**
- Solicitud del padre desde "Mis hijos", siempre con el mismo mensaje de respuesta.
- Revisión de la administradora o la suplente con los perfiles sin cuenta que coinciden.
- Aprobar o rechazar.
- Correo 11.

**Diseños:** ver la sección 010 de `docs/disenos/indice.md`.

### 011 · Lista de asistencia

**Incluye:**
- Botón "Lista de asistencia" en cada evento.
- Versión imprimible y descargable desde antes de comenzar, con el encabezado y las columnas acordadas, ordenada por apellido paterno.
- Vista en pantalla para el staff (nombre y si está o no), solo con el evento en curso.

**Diseños:** ver la sección 011 de `docs/disenos/indice.md`.

### 012 · Códigos QR

**Incluye:**
- QR de entrada fijo por evento (para imprimir).
- QR de salida que cambia cada 5 minutos y se actualiza solo en la pantalla del staff.
- Escaneo con la cámara desde el celular del padre (barcode-detector).
- Validaciones: consentimiento validado para la llegada; menor vinculado a la cuenta de quien escanea para la salida; código vigente.

**Diseños:** ver la sección 012 de `docs/disenos/indice.md`.

### 013 · Formato prellenado

**Incluye:**
- Generar el PDF del consentimiento con los datos del menor (laravel-dompdf).
- Descargarlo desde "Mis hijos" y desde el expediente, solo con el perfil completo.

**Pendiente:** copia del formato oficial para reproducir su texto fijo. Se puede avanzar con un texto provisional.
**Diseños:** ver la sección 013 de `docs/disenos/indice.md`.

### 014 · Reportes

**Incluye:**
- Sección de reportes con la lista de eventos, filtro por mes y descarga en Excel completo (PhpSpreadsheet).
- Vista previa.

**Diseños:** ver la sección 014 de `docs/disenos/indice.md`.

### 015 · Panel de inicio

**Incluye:**
- Inicio de la administradora y la suplente: evento en curso con conteos, próximos eventos, pendientes (vínculos por aprobar, perfiles incompletos, invitaciones sin aceptar) y accesos rápidos.

**Diseños:** ver la sección 015 de `docs/disenos/indice.md`.

### 016 · Consulta de auditoría

**Incluye:**
- Pantalla, solo para la administradora, para consultar el registro de auditoría con filtros por usuario, acción y fecha.
- Ver todos los registros de un mismo elemento (evento, cuenta o menor).
- La auditoría no guarda valores de datos personales, solo qué campos cambiaron.

**Diseños:** ver la sección 016 de `docs/disenos/indice.md`.

### Entregable 5 · Simulación y entrega

No es una funcionalidad de Spec Kit. Incluye:
- Escenario de demo completo.
- Simulación de un evento de principio a fin con celulares reales (Android y iPhone).
- Corrección de errores.
- Revisión final de los manuales.
- Entrega a la encargada.
