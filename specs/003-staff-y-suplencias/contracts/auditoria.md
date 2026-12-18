# Contrato: acciones de auditoría de la 003

Todas se escriben con `RegistrarEnAuditoria` (001), dentro de la misma `DB::transaction` que el cambio (y que el envío del correo, research §6). Siguen el formato `entidad.accion`. `rol_efectivo` sale de `rolEfectivo()->value`, así que vale `suplente` cuando actúa una persona con suplencia vigente (FR-033).

Ningún registro guarda correos, nombres, contraseñas ni tokens. En `entidad_tipo` va el `class_basename` del modelo.

| Acción | Cuándo (acción) | Quién | Entidad | `campos` |
|---|---|---|---|---|
| `cuenta.creada` | Invitar staff (`InvitarStaff`) | Administradora | `User` (staff) | `{"rol": "staff"}` |
| `invitacion.enviada` | Invitar staff (`InvitarStaff`) | Administradora | `User` (staff) | `{"expira_en": "<fecha>"}` |
| `invitacion.reenviada` | "Reenviar invitación" (`ReenviarInvitacion`), o cambiar el correo de una invitación (`EditarCuentaDeStaff`) | Administradora | `User` | `{"expira_en": "<fecha>"}` |
| `invitacion.cancelada` | "Cancelar invitación" (`CancelarInvitacion`) | Administradora | `User` (id de la cuenta eliminada) | `null` |
| `cuenta.activada` | "Crear contraseña y entrar" (`ActivarCuentaDeStaff`) | La persona de staff | `User` | `{"metodo": "contrasena"}` |
| `sesion.iniciada` | Igual, al iniciar la sesión | La persona de staff | — | `{"origen": "activacion"}` |
| `cuenta.editada` | "Editar" con cambios de nombre o apellidos (`EditarCuentaDeStaff`); sin cambios no se registra | Administradora | `User` | Nombres de los campos que cambiaron, con valor `null` |
| `correo.cambiado` | "Editar" con correo nuevo en una invitación sin aceptar (`EditarCuentaDeStaff`) | Administradora | `User` | `null` (ni el correo anterior ni el nuevo) |
| `contrasena.restablecimiento_enviado` | "Enviar correo para restablecer la contraseña" (`EnviarRestablecimientoDeContrasena`) | Administradora | `User` | `null` |
| `cuenta.desactivada` | "Desactivar" (`DesactivarCuentaDeStaff`) | Administradora | `User` | `{"sesiones_cerradas": <n>}` |
| `cuenta.reactivada` | "Reactivar" (`ReactivarCuentaDeStaff`) | Administradora | `User` | `null` |
| `suplencia.otorgada` | "Dar permisos de administradora" (`DarPermisosDeAdministradora`) | Administradora | `Suplencia` | `{"user_id": <id>, "inicio": "<fecha>", "fin": "<fecha>"}` |
| `suplencia.revocada` | "Quitar" (`QuitarSuplencia`) | Administradora | `Suplencia` | `{"motivo": "quitada"}` |
| `suplencia.revocada` | Al desactivar la cuenta, una por cada suplencia programada o vigente (`DesactivarCuentaDeStaff`) | Administradora | `Suplencia` | `{"motivo": "cuenta_desactivada"}` |
| `sesion.fallida` | Contraseña correcta con la cuenta desactivada (`IniciarSesion`) | Ligado a la cuenta | — | `{"motivo": "cuenta_desactivada"}` |

Las fechas de `campos` se guardan como texto `Y-m-d H:i:s` en `America/Tijuana`.

**Operaciones con más de un registro** (SC-006 cuenta uno propio por acción): invitar (`cuenta.creada` e `invitacion.enviada`), activar (`cuenta.activada` y `sesion.iniciada`), cambiar el correo de una invitación (`correo.cambiado` e `invitacion.reenviada`, más `cuenta.editada` si también cambió el nombre) y desactivar (`cuenta.desactivada` más un `suplencia.revocada` por suplencia).

**Al terminar**: estas filas se agregan al catálogo de `docs/manual-tecnico/auditoria.md`, con la funcionalidad `003`.
