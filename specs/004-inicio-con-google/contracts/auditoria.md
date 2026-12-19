# Contrato: acciones de auditoría de la 004

Se escriben con `RegistrarEnAuditoria`, en la misma transacción que el cambio. Ningún registro guarda el correo, el nombre, el `google_id` ni los tokens (FR-029).

| Acción | Cuándo (acción) | Entidad | `campos` |
|---|---|---|---|
| `sesion.iniciada` | Entrar con Google (`EntrarConGoogle`) | — | `{"origen": "google"}` |
| `google.vinculado` | Primera vez con una cuenta existente (`EntrarConGoogle`), registro (`CrearCuentaDePadreConGoogle`) o activación (`ActivarCuentaDeStaff`) | `User` | `null` |
| `contrasena.anulada` | Vincular una cuenta nunca verificada (`EntrarConGoogle`) | `User` | `{"motivo": "correo_sin_verificar", "sesiones_cerradas": <n>}` |
| `correo.verificado` | Google confirma el correo de una cuenta sin verificar (`EntrarConGoogle`) | `User` | `{"origen": "google"}` |
| `cuenta.creada` | Registro con Google (`CrearCuentaDePadreConGoogle`) | `User` | `{"rol": "padre", "origen": "google"}` |
| `sesion.iniciada` | Al crear la cuenta con Google | — | `{"origen": "registro"}` |
| `cuenta.activada` | Activar con Google (`ActivarCuentaDeStaff`) | `User` | `{"metodo": "google"}` |
| `sesion.iniciada` | Al activar, igual que en la 003 | — | `{"origen": "activacion"}` |
| `sesion.cerrada` | Guardar la contraseña con la sesión de **otra** cuenta abierta (`RestablecerContrasena`), a nombre de esa otra cuenta | — | `{"motivo": "enlace_de_otra_cuenta"}` |
| `sesion.fallida` | Rechazo al entrar (`EntrarConGoogle`) | — | `{"origen": "google", "motivo": "<motivo>"}` |

Motivos de `sesion.fallida`: `cuenta_desactivada`, `invitacion_sin_aceptar`, `sin_cuenta` (sin usuario), `otra_cuenta_de_google` y `correo_sin_verificar`.

**No se auditan**: cancelar, los errores de Google, un regreso con `state` no válido, un correo que Google no confirma ni los intentos de activar con otra cuenta de Google (FR-028a).

**Operaciones con más de un registro**: vincular y entrar (2), vincular una cuenta nunca verificada (4), registrarse (3) y activar (3).

Al terminar, estas filas se agregan al catálogo de `docs/manual-tecnico/auditoria.md`.
