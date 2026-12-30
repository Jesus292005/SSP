# Contrato: rutas HTTP de la 004

Todas pasan por el grupo `web` y se declaran en `routes/web.php`. Sin credenciales de Google, las que dicen "404" no existen para la persona (FR-002c). Ninguna dirección propia lleva correo, nombre ni `google_id`.

## Rutas nuevas

| Método | Dirección | Nombre | Middleware | Atiende | Respuesta |
|---|---|---|---|---|---|
| POST | `/continuar-con-google` | `google.continuar` | `guest`, `throttle:google` | `Acceso\GoogleController@continuar` (`ContinuarConGoogleRequest`: `origen` = `iniciar_sesion` o `registro`) | Redirige a Google con `Referrer-Policy: no-referrer`. Sin configurar: 404. |
| GET | `/google/regreso` | `google.regreso` | `guest` | `Acceso\GoogleController@regresar` | Ver "Regreso". Sin configurar: 404. |
| GET | `/crear-cuenta/completar-datos` | `registro.completar` | `guest` | `Acceso\CompletarRegistroController@mostrar` | Vista `acceso/completar-datos`. Sin registro pendiente: redirige a `registro`. |
| POST | `/crear-cuenta/completar-datos` | `registro.completar.guardar` | `guest`, `throttle:crear-cuenta` (compartido) | `@guardar` (`CompletarDatosRequest` → `CrearCuentaDePadreConGoogle`) | Correcto: `familias.inicio` con aviso de éxito. Error de validación: regresa con lo escrito. Correo o cuenta de Google ya registrados: `login` con un aviso. Sin registro pendiente: `registro`. |
| POST | `/activar-cuenta/{token}/google` | `staff.activar.google` | `throttle:activar-cuenta`, `throttle:google` | `Staff\ActivarCuentaController@continuarConGoogle` | Enlace válido: redirige a Google. No válido: vista `staff/enlace-no-valido`. Con sesión: inicio con el aviso de la 003. Sin configurar: 404. |
| POST | `/familias/mi-cuenta/crear-contrasena` | `familias.mi-cuenta.crear-contrasena` | Los del grupo de "Mi cuenta" y `throttle:recuperar-contrasena` | `MiCuentaController@enviarEnlaceParaCrearContrasena` | Sin contraseña: envía el correo 2 y `back()` con aviso. Con contraseña: 403. Límite: aviso de advertencia. Falla de envío: aviso de error. |

`staff.activar.google` conserva la firma de la invitación: el formulario se envía a una dirección firmada con `URL::temporarySignedRoute`, con el mismo vencimiento que la invitación, generada al mostrar "Activa tu cuenta".

## Rutas que cambian

| Ruta | Cambio |
|---|---|
| `password.reset` y `password.update` (002) | Salen del grupo `guest`, llevan `no_store` y rechazan a quien no `puedeEntrar()`. Con la sesión de la misma cuenta, al guardar se cierra también la del navegador; con la de otra, redirigen a su inicio con el aviso "Cierra sesión para crear la contraseña de otra cuenta" (FR-019a). |
| `staff.activar*` (003) | Llevan `cache.headers:private;no_store` (FR-035). |
| `familias.mi-cuenta.datos` (002) | Rechaza cambiar el correo si la cuenta no tiene contraseña. |

## Regreso (`google.regreso`)

| Orden | Situación | Respuesta |
|---|---|---|
| 1 | No hay proceso en la sesión | `login` con el aviso "No pudimos continuar con Google" |
| 2 | La persona canceló | Pantalla de origen con el aviso informativo "No continuaste con Google" |
| 3 | `state` no válido | `login` con el aviso de 1 |
| 4 | Google falla | Pantalla de origen con el aviso de error "Google no está disponible" |
| 5 | Google no confirma el correo | Pantalla de origen con `CorreoNoConfirmadoPorGoogle` |
| 6 | Origen `activacion` | Activa → `staff.cuenta-activada`. Correo distinto o cuenta de Google en uso → "Activa tu cuenta" con el motivo. Invitación no válida → vista `staff/enlace-no-valido` |
| 7 | Hay cuenta | `EntrarConGoogle` → `RespuestaInicioDeSesion`; o `login` con el motivo del rechazo |
| 8 | Sin cuenta, origen `iniciar_sesion` | `login` con `SinCuenta` |
| 9 | Sin cuenta, origen `registro` | Guarda el registro pendiente → `registro.completar` |

Si se anuló la contraseña (FR-014a), la persona entra con el aviso "Vinculamos tu cuenta con Google · Por seguridad quitamos la contraseña anterior. Puedes crear otra en Mi cuenta."

## Mensajes de rechazo (`<x-rechazo-google>`)

| Motivo | Mensaje |
|---|---|
| `SinCuenta` | No hay una cuenta con ese correo. Si eres madre, padre o tutor, **crea tu cuenta**. Si eres staff, espera la invitación de la administradora. |
| `InvitacionSinAceptar` | Tu cuenta todavía no está activa. Abre el enlace de la invitación que te llegó por correo. |
| `CuentaDesactivada` | Tu cuenta está desactivada. Comunícate con la administradora del programa. |
| `OtraCuentaDeGoogle` | Tu cuenta ya está vinculada a otra cuenta de Google. Entra con esa cuenta o con tu contraseña. |
| `CorreoNoConfirmadoPorGoogle` | Google no ha confirmado ese correo. Verifícalo en tu cuenta de Google o usa otra. |
| `CorreoDistintoAlDeLaInvitacion` | Usa la cuenta de Google del correo con el que te invitaron. |
| `CuentaDeGoogleEnUso` | Esa cuenta de Google ya está vinculada a otra cuenta. Activa tu cuenta creando una contraseña. |

## Limitadores

| Nombre | Límite | Rutas |
|---|---|---|
| `google` (nuevo) | 30 por minuto por IP | `google.continuar` y `staff.activar.google` |
| `crear-cuenta` (002) | 10 por hora por IP, **contado junto** | `registro.guardar` y `registro.completar.guardar` |
| `recuperar-contrasena` (002) | 6 por hora por IP | `password.email` y `familias.mi-cuenta.crear-contrasena` |

`staff.activar.google` tiene además el límite de la 003 (10 por minuto por IP), porque recibe un token que se podría intentar adivinar.

## Accesos que deben tener prueba de rechazo

| Ruta | Con sesión | Sin sesión | Otros |
|---|---|---|---|
| `google.continuar`, `google.regreso`, `registro.completar*` | Página inicial del rol | Permitido | Sin credenciales de Google: 404 en las dos primeras |
| `staff.activar.google` | Inicio con aviso; no consume | Solo con enlace válido | Token o firma alterados: no válido |
| `familias.mi-cuenta.crear-contrasena` | 403 a administradora, staff, suplente y padre con contraseña; sin verificar → "Revisa tu correo" | `login` | — |
| `password.reset`, `password.update` | Permitido con un enlace válido de su cuenta | Permitido con un enlace válido | Con sesión de otra cuenta, aviso para cerrar sesión, sin cambios |
