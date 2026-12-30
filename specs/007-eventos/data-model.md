# Modelo de datos (fase 1): Eventos

Tablas de `docs/modelo-de-datos.md`, sin cambios en sus columnas. Ninguna fecha tiene valor por defecto en la base.

## `eventos` (migración `2026_12_29_000000_crear_eventos_table`)

| Columna | Tipo | Nulo | Regla en la 007 |
|---|---|---|---|
| `nombre` | string(120) | no | Vacío en el formulario → automático (FR-003). |
| `fecha` | date | no | Hoy o posterior al crear, al cambiarla y al abrir. |
| `hora_inicio`, `hora_fin` | time | sí | Las dos o ninguna; fin posterior a inicio. |
| `lugar` | string(255) | sí | |
| `tematica`, `que_llevar` | text | sí | Hasta 2,000 caracteres. |
| `cupo` | unsigned int | no | De 1 a 999 y no menor que los confirmados. |
| `estado` | string, `EstadoEvento` | no | `borrador` al crear. Con índice junto a `fecha`. |
| `inscripciones_abiertas_en`, `comenzado_en`, `finalizado_en`, `cancelado_en` | datetime | sí | La 007 guarda el primero y el último. |
| `mensaje_cancelacion` | text | sí | Hasta 1,000 caracteres. |
| `token_entrada` | string(64), único | no | Aleatorio al crear. Oculto (`$hidden`). |
| `secreto_salida` | string(64) | no | Aleatorio al crear. Oculto. |
| `creado_por` | FK `users` | no | |

## `evento_staff` (migración `2026_12_29_000001_crear_evento_staff_table`)

`evento_id` y `user_id`, únicos juntos, los dos con borrado en cascada, más `created_at` y `updated_at`.

## Enum `EstadoEvento`

`borrador` (gris), `inscripciones_abiertas` (azul), `en_curso` (verde), `finalizado` (gris), `cancelado` (rojo). Métodos `etiqueta()`, `color()` y `tono()` (color del bloque de la fecha).

| Desde | Hacia | Acción | Condición |
|---|---|---|---|
| — | `borrador` | `CrearEvento` | Fecha y cupo válidos |
| `borrador` | (se borra) | `EliminarEvento` | — |
| `borrador` | `inscripciones_abiertas` | `AbrirInscripciones` | Fecha no pasada, horario, lugar y cupo |
| `inscripciones_abiertas` | `cancelado` | `CancelarEvento` | — |

## Modelo `Evento`

- `staff()`: relación con `users` por `evento_staff`. `creadoPor()`.
- `nombrePorFecha(CarbonInterface)`, `datosQueFaltanParaAbrir()`, `lugaresDisponibles(int $confirmados)` y `estaLleno(int $confirmados)`.
- Textos para las vistas y los correos: `fechaParaMostrar()` ("Viernes 27 de noviembre de 2026"), `horarioParaMostrar()` ("09:00 – 13:00" o "Horario por definir") y `lugarParaMostrar()`.
- *Scopes*: `finalizados()`, `visiblesParaPadres()` (en curso, o abiertas con fecha de hoy en adelante), `visiblesParaStaff()` (todos menos borrador), `sinTerminar()` (borrador, abiertas y en curso; es también el filtro "Próximos y en curso"), `porComenzar()` (borrador y abiertas) y `ordenados()` (FR-014).

`User` agrega `eventosAsignados()`.

`EventoFactory`: borrador completo por defecto, con los estados `incompleto()`, `inscripcionesAbiertas()`, `enCurso()`, `finalizado()` y `cancelado()`.
