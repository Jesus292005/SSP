# Contrato: rutas

Todas van en el grupo con sesión (`auth` y `cache.headers:private;no_store`) y llevan `can:acceder-como-rol,rol`. Sin sesión llevan a `login`.

## Administración (rol `administradora`; entra la suplente vigente)

| Método y dirección | Nombre | Policy | Respuesta |
|---|---|---|---|
| GET `/administracion/eventos?filtro=` | `administracion.eventos` | `verLista` | Lista. `filtro`: `proximos` (por defecto o si no es válido), `finalizados`, `todos`. |
| GET `/administracion/eventos/crear` | `.crear` | `crear` | Formulario. |
| POST `/administracion/eventos` | `.guardar` | `crear` | Va al detalle con aviso. |
| GET `/administracion/eventos/{evento}` | `.ver` | `ver` | Detalle. |
| GET `/administracion/eventos/{evento}/editar` | `.editar` | `editar` | Formulario. |
| PUT `/administracion/eventos/{evento}` | `.actualizar` | `editar` | Va al detalle con aviso. |
| DELETE `/administracion/eventos/{evento}` | `.eliminar` | `eliminar` | Va a la lista con aviso. |
| POST `/administracion/eventos/{evento}/abrir-inscripciones` | `.abrir` | `abrirInscripciones` | Regresa con aviso; si faltan datos, va a editar con los errores. |
| GET y PUT `/administracion/eventos/{evento}/cancelar` | `.cancelar` y `.cancelar.guardar` | `cancelar` | Página con el mensaje opcional; al guardar va al detalle. |
| GET y PUT `/administracion/eventos/{evento}/staff` | `.staff` y `.staff.guardar` | `asignarStaff` | Página con las casillas; al guardar va al detalle. |

`EventoPolicy` exige rol efectivo `Administradora` o `Suplente` y este estado:

| Método | Estados |
|---|---|
| `verLista`, `crear`, `ver` | Cualquiera |
| `editar` | `borrador`, `inscripciones_abiertas` |
| `eliminar`, `abrirInscripciones` | `borrador` |
| `cancelar` | `inscripciones_abiertas` |
| `asignarStaff` | `borrador`, `inscripciones_abiertas`, `en_curso` |

En otro estado o con otro rol: 403.

**Campos del formulario**: `nombre`, `tematica`, `que_llevar`, `fecha` (`AAAA-MM-DD`), `hora_inicio` y `hora_fin` (`HH:MM`), `lugar`, `cupo`, `staff[]` y `abrir` (solo en borrador). `staff[]` admite solo cuentas de staff activas o invitadas.

## Staff y padres

| Método y dirección | Nombre | Rol | Respuesta |
|---|---|---|---|
| GET `/staff` | `staff.inicio` | `staff` (también la suplente) | "Mis eventos". Reemplaza la página provisional. |
| GET `/familias/eventos` | `familias.eventos` | `padre`, con `verified` | Lista de eventos. |

## Cambios en rutas de la 003

- `administracion.staff.invitar` acepta `eventos[]` (borrador o inscripciones abiertas), en la bolsa `invitar`.
- `administracion.staff.desactivar` quita las asignaciones de FR-026.

## Menú

| Opción | Ruta | Roles efectivos |
|---|---|---|
| Eventos | `administracion.eventos` | `administradora`, `suplente` |
| Mis eventos | `staff.inicio` | `staff`, `suplente` |
| Eventos | `familias.eventos` | `padre` |
