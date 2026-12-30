# Modelo de datos (fase 1): Consulta de auditoría

**Sin tablas, columnas ni migraciones nuevas.** Se lee `registros_auditoria` (001).

## Enum `AccionAuditada`

Valor: el código guardado en `accion`. Métodos `etiqueta()` y `grupo()`.

| Grupo (`GrupoDeAcciones`) | Acciones |
|---|---|
| `sesiones` "Sesiones" | `sesion.iniciada`, `sesion.fallida`, `sesion.bloqueada`, `sesion.cerrada` |
| `cuentas` "Cuentas" | `cuenta.creada`, `cuenta.editada`, `cuenta.activada`, `cuenta.desactivada`, `cuenta.reactivada`, `correo.verificado`, `correo.cambiado`, `correo.cambio_solicitado`, `correo.cambio_cancelado`, `contrasena.restablecida`, `contrasena.cambiada`, `contrasena.anulada`, `contrasena.restablecimiento_enviado`, `google.vinculado`, `avisos.cambiados` |
| `staff` "Staff y suplencias" | `invitacion.enviada`, `invitacion.reenviada`, `invitacion.cancelada`, `suplencia.otorgada`, `suplencia.revocada` |
| `eventos` "Eventos" | `evento.creado`, `evento.editado`, `evento.eliminado`, `evento.inscripciones_abiertas`, `evento.cancelado`, `evento.staff_asignado`, `evento.staff_quitado` |

## Enum `ElementoAuditado`

| Valor (`entidad_tipo`) | `nombre()` | `textoSiNoExiste()` | `guardaValores()` |
|---|---|---|---|
| `User` | cuenta | Cuenta eliminada | no |
| `Evento` | evento | Evento eliminado | sí |
| `Suplencia` | suplencia | Suplencia eliminada | no |

Una suplencia se muestra como "Suplencia de <persona>". Un tipo desconocido se muestra con su código.

## Interfaz `ConDatosPersonales`

`App\Models\ConDatosPersonales::camposPersonales(): list<string>`. En `User`: `nombre`, `apellido_paterno`, `apellido_materno`, `telefono`, `email`, `correo_pendiente`, `google_id` y `foto_ruta`. `RegistrarEnAuditoria` guarda esos campos con valor nulo.

## Modelo `RegistroAuditoria`

Agrega `HasFactory` (`RegistroAuditoriaFactory`, solo para pruebas y demo). Sigue siendo inmutable.

## Filtros (`ConsultarAuditoriaRequest`)

| Parámetro | Regla |
|---|---|
| `persona` | Identificador de una cuenta existente, `eliminada` o `sin_cuenta`. |
| `accion` | Un código de `AccionAuditada` o `grupo:<GrupoDeAcciones>`. |
| `desde`, `hasta` | `AAAA-MM-DD`; `hasta` igual o posterior a `desde`. |
| `elemento`, `elemento_id` | Valor de `ElementoAuditado` y entero positivo; van juntos. No exige que el elemento exista. |
| `page` | Página; una que no existe muestra el estado vacío. |

Todos son opcionales. Un parámetro vacío equivale a no enviarlo.

## Textos

`lang/es/auditoria.php`: nombres de los campos (`hora_inicio` → "Hora de inicio") y de los valores conocidos (`modo_demo` → "Modo demo", `cuenta_desactivada` → "La cuenta estaba desactivada"). Lo que no esté ahí se muestra como se guardó. Las fechas se muestran como "3 sep 2026, 18:40" y los sí o no, como "Sí" y "No".
