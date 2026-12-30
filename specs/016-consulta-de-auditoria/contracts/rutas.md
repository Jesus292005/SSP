# Contrato: rutas

| Método y dirección | Nombre | Autorización | Respuesta |
|---|---|---|---|
| GET `/administracion/auditoria` | `administracion.auditoria` | Gate `acceder-como-rol` (`administradora`) y `RegistroAuditoriaPolicy::verLista` | Lista con filtros, 25 por página. |

Va en el grupo con sesión (`auth` y `cache.headers:private;no_store`). Sin sesión lleva a `login`.

`verLista` exige `rolEfectivo() === RolEfectivo::Administradora`. El Gate deja pasar a la suplente; la Policy responde 403.

No hay rutas para crear, editar, borrar ni descargar.

**Parámetros**: ver "Filtros" en [data-model.md](../data-model.md). Con un parámetro no válido redirige a `administracion.auditoria` sin filtros, con los errores y lo elegido.

## Menú

| Opción | Ruta | Ícono | Roles efectivos |
|---|---|---|---|
| Auditoría | `administracion.auditoria` | `documento` | `administradora` |
