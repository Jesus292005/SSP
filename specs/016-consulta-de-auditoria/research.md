# Investigación (fase 0): Consulta de auditoría

**Fecha**: 2026-12-29 · **Especificación**: [spec.md](spec.md) · **Plan**: [plan.md](plan.md)

No quedan puntos por aclarar.

## §1. Nombres en español de las acciones

**Decisión**: un enum `AccionAuditada` con el código de cada acción (`evento.cancelado`), su `etiqueta()` ("Evento cancelado") y su `grupo()` (enum `GrupoDeAcciones`). Quien registra sigue pasando el código como texto: no cambia ninguna acción existente.

- Un código que no está en el enum se muestra tal cual y la pantalla no falla.
- `CatalogoDeAccionesTest` busca los códigos en los archivos de `app/` que usan `RegistrarEnAuditoria` y en la tabla de `docs/manual-tecnico/auditoria.md`. Si alguno no está en el enum, la prueba falla y dice cuál (SC-004).

**Alternativas descartadas**: que `RegistrarEnAuditoria` rechace los códigos desconocidos (un olvido impediría a la persona guardar su cambio); un archivo de traducción (la constitución pide enums para los catálogos).

## §2. Elementos afectados

**Decisión**: un enum `ElementoAuditado` con los valores que ya guarda `entidad_tipo` (`User`, `Evento` y `Suplencia`), su nombre ("cuenta", "evento", "suplencia"), su modelo y su texto cuando ya no existe ("Evento eliminado"). La 005 agrega `Menor`.

Los nombres se buscan en bloque para la página que se muestra: una consulta por tipo de elemento, no una por registro. Lo mismo para las personas mencionadas en `campos.user_id`.

"Ver todo lo de este elemento" filtra por `entidad_tipo` y `entidad_id`. Lo que **hizo** una persona se ve con el filtro de persona; lo que **le hicieron** a su cuenta, con esta vista.

## §3. Quién actuó cuando no hay cuenta

La columna `user_id` queda nula al borrar una cuenta. El registro permite distinguir tres casos sin guardar nada nuevo:

| `user_id` | `rol_efectivo` | `ip` | Se muestra |
|---|---|---|---|
| nulo | con valor | — | "Cuenta eliminada" y el rol |
| nulo | nulo | con valor | "Sin cuenta" |
| nulo | nulo | nulo | "Sistema" |

El filtro "Sin cuenta" incluye los dos últimos.

## §4. Un campo sin valor

En la base, `null` significa dos cosas: en una cuenta, que el valor no se guarda por privacidad; en un evento, que el dato estaba vacío (un borrador sin lugar). `ElementoAuditado::guardaValores()` las distingue: es verdadero solo para `Evento`. En los demás se muestra "El valor no se guarda por privacidad"; en los eventos, "Vacío".

## §5. Que la auditoría no guarde datos personales (FR-019)

**Decisión**: la regla se cumple en `RegistrarEnAuditoria`, no solo en la documentación. Un modelo con datos personales implementa la interfaz `ConDatosPersonales`, cuyo método `camposPersonales()` devuelve sus columnas; la acción guarda esos campos solo con su nombre, igual que ya hace con los cifrados. `User` la implementa en la 016 y `Menor` y `PersonaRecogida`, en la 005.

**Por qué**: así, aunque alguien pase todos los cambios de un menor, sus datos no llegan a la auditoría, que después no se puede corregir. Es un cambio pequeño en una pieza de la 001 y no altera lo que ya se registra, porque las cuentas ya se guardaban sin valores.

**Alternativa descartada**: confiar solo en la documentación. Un descuido dejaría datos de menores en un registro que no se puede borrar.

## §6. Filtros en la dirección

**Decisión**: el formulario usa GET. La dirección lleva identificadores y códigos (`persona=12&accion=evento.cancelado`), nunca nombres ni correos (FR-014). Así funcionan "atrás", recargar y las páginas.

- La persona se elige de una lista desplegable agrupada por rol. Un buscador por nombre pondría el nombre en la dirección.
- `ConsultarAuditoriaRequest` valida. Si hay un error, regresa a la pantalla sin filtros, con el error junto al campo y lo que se había elegido (`$redirectRoute`): regresar a la misma dirección inválida causaría un ciclo.

## §7. Rendimiento

El orden es por `id` descendente, que coincide con la fecha y ya está indexado. `accion`, `created_at`, `user_id` y `entidad_tipo` + `entidad_id` tienen índice desde la 001: no hace falta ninguna migración. Se comprueba con 100,000 registros (SC-002; quickstart).

Las fechas "Desde" y "Hasta" se comparan como `created_at >= inicio del día` y `< día siguiente`, que sí usa el índice, en la hora de Tijuana.

## §8. Pantalla

Cada registro es un `<details>` nativo: la fila visible resume y al abrirla muestra el detalle. Funciona con teclado y sin JavaScript, y no necesita otra página. En escritorio, la fila se ve como una tabla con encabezados; en el celular, como una tarjeta.

`<x-campo>` no tiene listas desplegables, así que se crea `<x-seleccion>`, con opciones agrupadas y el mismo aspecto y manejo de errores.
