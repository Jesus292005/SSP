# Modelo de datos

**Actualizado:** 2026-12-29

Fuentes: constitución, "Decisiones funcionales" y los campos de los diseños (formato de consentimiento).

## Convenciones

- Lo que crea Laravel se queda en inglés: la tabla `users`, el modelo `User`, las columnas de autenticación (`email`, `password`, `email_verified_at`, `remember_token`) y las tablas `sessions`, `password_reset_tokens`, `cache`, `jobs` y `failed_jobs`.
- Lo que crea el equipo va en español: tablas en plural y columnas en `snake_case`. Cada modelo propio declara su tabla.
- Todas las tablas tienen `id`, `created_at` y `updated_at`, salvo donde se indica.
- (cifrado) = columna cifrada con el cast `encrypted`. No se usa para buscar, filtrar ni ordenar.
- Los nombres de personas se guardan en tres columnas: `nombre`, `apellido_paterno` y `apellido_materno` (este último opcional). El contacto de emergencia es la excepción: un solo campo de nombre completo.
- La edad no se guarda; se calcula a partir de la fecha de nacimiento.
- **Zona horaria:** la aplicación usa `America/Tijuana` (variable `APP_TIMEZONE`). Todas las fechas y horas se guardan y se muestran en esa zona, sin convertir a UTC. Decisión global del 2026-12-17, configurada por la 003.

## Relaciones

```
users ─┬─< menores (Tutor 1: cuenta dueña del menor; opcional)
       ├─< suplencias (staff)
       ├─< evento_staff >── eventos
       ├─< solicitudes_vinculo
       └─< registros_auditoria

menores ─┬─< personas_recogida (Tutor 2 y hasta 2 personas autorizadas)
         └─< inscripciones >── eventos
```

## Tablas

### `users`

Tabla de Laravel. Guarda a la administradora, al staff y a los padres (Tutor 1). Se quita la columna `name` y se agregan las columnas propias.

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `email` | string, único | no | Columna de Laravel. |
| `correo_pendiente` | string | sí | Correo nuevo de un padre que falta verificar; `email` no cambia hasta entonces. No es único. |
| `password` | string | sí | Nulo si la cuenta solo usa Google, y en la cuenta de la administradora recién creada con `administradora:crear` hasta que crea su contraseña con el correo 2. |
| `email_verified_at` | timestamp | sí | Columna de Laravel. |
| `remember_token` | string | sí | Columna de Laravel. |
| `nombre`, `apellido_paterno`, `apellido_materno` | string | apellido materno sí | |
| `google_id` | string, único | sí | Identificador de la cuenta de Google vinculada (004). Nunca se muestra ni se registra. |
| `telefono` | string | sí | Obligatorio para padres. |
| `rol` | enum `Rol` | no | `administradora`, `staff`, `padre`. La suplencia no es un rol; se calcula desde `suplencias`. |
| `estado_staff` | enum `EstadoCuentaStaff` | sí | Solo staff: `invitacion_enviada`, `activa`, `desactivada`. |
| `activada_en` | timestamp | sí | Solo staff. |
| `metodo_activacion` | enum | sí | Solo staff: `contrasena`, `google`. |
| `desactivada_en` | timestamp | sí | Solo staff: cuándo se desactivó la cuenta; se borra al reactivarla. Lo agrega la 003. |
| `recibe_avisos` | boolean | no | Padres; por defecto `true`. Controla el correo "Nuevo evento". |
| `foto_ruta` | string | sí | Foto del Tutor 1, en el disco privado. |

### `invitaciones_staff`

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `user_id` | FK `users` | no | |
| `token_hash` | string | no | Se guarda solo el hash del token. |
| `expira_en` | timestamp | no | 7 días después de enviarse. |
| `usada_en` | timestamp | sí | Un solo uso. |
| `enviada_por` | FK `users` | no | |

### `suplencias`

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `user_id` | FK `users` | no | Debe ser staff activo. |
| `inicio`, `fin` | datetime | no | `fin` posterior a `inicio`. |
| `otorgada_por` | FK `users` | no | Siempre la administradora. |
| `revocada_en` | datetime | sí | |
| `revocada_por` | FK `users` | sí | |

### `menores`

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `cuenta_id` | FK `users` | sí | Tutor 1: la única cuenta vinculada. Nulo si se registró sin cuenta. |
| `nombre`, `apellido_paterno`, `apellido_materno` | string | apellido materno sí | |
| `fecha_nacimiento` | date | no | |
| `escuela` | string | sí | |
| `direccion` | string | sí | |
| `alergias` (cifrado) | text | sí | "Ninguna" si no tiene. |
| `medicamento` (cifrado) | text | sí | |
| `condiciones` (cifrado) | text | sí | |
| `contacto_emergencia_nombre` | string | sí | Nombre completo, en un solo campo. |
| `contacto_emergencia_telefono` | string | sí | |
| `autoriza_imagen` | boolean | sí | Uso de imagen en redes sociales de la FIAD. |
| `acepta_atencion_medica` | boolean | sí | Acuerdo de atención médica de emergencia. |
| `tutor_sin_cuenta_nombre`, `tutor_sin_cuenta_apellido_paterno`, `tutor_sin_cuenta_apellido_materno` | string | sí | Solo si `cuenta_id` es nulo: quien registró al menor. Se borran al vincularlo. |
| `tutor_sin_cuenta_telefono` | string | sí | Igual que el anterior. |
| `tutor_sin_cuenta_email` | string | sí | Igual que el anterior; ayuda a la administradora a revisar las solicitudes de vínculo. |
| `registrado_en_puerta` | boolean | no | |
| `registrado_por` | FK `users` | sí | Quién creó el perfil. |

"Perfil completo" se calcula: escuela, dirección, Tutor 1 con teléfono (de la cuenta o, si no tiene, el tutor sin cuenta), contacto de emergencia con teléfono, y los tres campos de salud llenos.

### `personas_recogida`

Personas que pueden recoger al menor además del Tutor 1.

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `menor_id` | FK `menores` | no | |
| `tipo` | enum `TipoPersonaRecogida` | no | `tutor_2` (máximo uno por menor) o `autorizada` (máximo dos por menor). |
| `nombre`, `apellido_paterno`, `apellido_materno` | string | apellido materno sí | |
| `parentesco` | string | sí | Obligatorio para `autorizada`. |
| `telefono` | string | no | |
| `email` | string | sí | Solo `tutor_2`. |
| `foto_ruta` | string | sí | La sube el Tutor 1. Disco privado. |

### `solicitudes_vinculo`

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `user_id` | FK `users` | no | Padre que la pide. |
| `nombre`, `apellido_paterno`, `apellido_materno` | string | apellido materno sí | Del menor, como los escribió el padre. |
| `fecha_nacimiento` | date | no | Del menor. |
| `estado` | enum `EstadoSolicitudVinculo` | no | `pendiente`, `aprobada`, `rechazada`. |
| `menor_id` | FK `menores` | sí | El perfil que eligió la administradora al aprobar. |
| `resuelta_por`, `resuelta_en` | FK `users`, datetime | sí | |

### `eventos`

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `nombre` | string | no | "Evento del <día> de <mes>". |
| `fecha` | date | no | |
| `hora_inicio`, `hora_fin` | time | sí en borrador | |
| `lugar` | string | sí en borrador | |
| `tematica` | text | sí | Temática y actividades. |
| `que_llevar` | text | sí | |
| `cupo` | unsigned int | no | |
| `estado` | enum `EstadoEvento` | no | Ver `estados-del-evento.md`. |
| `inscripciones_abiertas_en`, `comenzado_en`, `finalizado_en`, `cancelado_en` | datetime | sí | Momento de cada transición. |
| `mensaje_cancelacion` | text | sí | Mensaje opcional de la administradora para los padres. |
| `token_entrada` | string, único | no | Contenido del QR de entrada (fijo por evento). |
| `secreto_salida` | string | no | Genera el QR de salida, que cambia cada 5 minutos. |
| `creado_por` | FK `users` | no | |

### `evento_staff`

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `evento_id` | FK `eventos` | no | Único junto con `user_id`. |
| `user_id` | FK `users` | no | Debe ser staff. |

### `inscripciones`

Una fila por menor y evento. Guarda la inscripción, el consentimiento y la asistencia.

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `evento_id` | FK `eventos` | no | |
| `menor_id` | FK `menores` | sí | Queda nulo si el padre elimina el perfil (el registro se conserva sin nombre). |
| `estado` | enum `EstadoInscripcion` | no | `confirmado`, `lista_espera`, `desconfirmado`. |
| `origen` | enum | no | `padre`, `administracion`, `evento_en_curso` (registro en la puerta o agregado durante el evento). |
| `en_espera_desde` | datetime | sí | Define la posición en la lista de espera. |
| `promovido_en`, `promovido_por` | datetime, FK | sí | Incluye el botón "Llegó" durante el evento. |
| `desconfirmado_en` | datetime | sí | |
| `consentimiento_entregado` | boolean | no | Por defecto `false`. |
| `consentimiento_validado_por`, `consentimiento_validado_en` | FK, datetime | sí | |
| `asistencia` | enum `EstadoAsistencia` | sí | Solo para confirmados. |
| `llegada_en` | datetime | sí | |
| `llegada_persona` | string | sí | Quién lo trajo (nombre y parentesco). Se borra si se elimina el perfil. |
| `llegada_metodo` | enum | sí | `qr`, `manual`. |
| `llegada_registrada_por` | FK `users` | sí | |
| `salida_en`, `salida_persona`, `salida_metodo`, `salida_registrada_por` | igual que la llegada | sí | |

Índice único: `evento_id` + `menor_id`.

### `registros_auditoria`

Solo admite inserciones. Sin `updated_at`.

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `user_id` | FK `users` | sí | Nulo en los intentos de iniciar sesión sin una cuenta, en lo que hace el sistema y al eliminar la cuenta. |
| `rol_efectivo` | string | sí | Incluye `suplente`. |
| `accion` | string | no | Por ejemplo `menor.consultado` o `llegada.registrada`. |
| `entidad_tipo`, `entidad_id` | string, bigint | sí | |
| `campos` | json | sí | Nombres de los campos modificados. El valor se guarda solo si no es un dato personal (como los de los eventos). De los datos personales de menores, tutores, personas autorizadas y cuentas, cifrados o no, se guarda solo el nombre del campo. Decisión del 2026-12-29 (016, FR-019). |
| `ip` | string | sí | |
| `created_at` | timestamp | no | |
