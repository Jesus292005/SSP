# Contrato: rutas HTTP de la 002

Todas pasan por el grupo `web` (sesión y CSRF) y se declaran en `routes/web.php`. Fortify no registra rutas propias (`Fortify::ignoreRoutes()`, research §2).

Las direcciones van en español. Los nombres de Laravel y Fortify se conservan porque el framework los exige; los propios van en español. Ninguna dirección lleva correo, nombre ni teléfono.

## Rutas sin sesión (`guest`)

Con sesión, el middleware `guest` redirige a `Rol::rutaInicio()` (FR-009).

| Método | Dirección | Nombre | Atiende | Respuesta |
|---|---|---|---|---|
| GET | `/iniciar-sesion` | `login` | Fortify `AuthenticatedSessionController@create` → `Fortify::loginView` | Vista `acceso/iniciar-sesion` (layout de acceso con la franja "Modo demo"). |
| POST | `/iniciar-sesion` | `login.store` | Fortify `AuthenticatedSessionController@store` (Form Request `LoginRequest` de Fortify; limitador `login`; `authenticateUsing` → `IniciarSesion`) | Correcto: `RespuestaInicioDeSesion` (research §9). Incorrecto: regresa con el error `auth.failed` en `email` y el correo conservado. Bloqueado: error `auth.throttle` con los segundos de espera (el bloqueo se registra una vez como `sesion.bloqueada`). El campo `remember` se ignora. |
| GET | `/crear-cuenta` | `registro` | `RegistroController@mostrar` | Vista `acceso/crear-cuenta`. |
| POST | `/crear-cuenta` | `registro.guardar` | `RegistroController@guardar` (`CrearCuentaRequest` → `CrearCuentaDePadre`); limitador `crear-cuenta` | Correcto: inicia sesión, envía el correo 1 y redirige a `verification.notice` con un aviso de éxito. Error de validación: regresa con los errores y los datos (sin contraseñas). Si se rebasa el límite por IP: `back()` con un aviso de advertencia. |
| GET | `/recuperar-contrasena` | `password.request` | Fortify `PasswordResetLinkController@create` → `Fortify::requestPasswordResetLinkView` | Vista `acceso/recuperar-contrasena`. Con `enlace_enviado` en la sesión, muestra la caja "Revisa tu correo" y "Enviar de nuevo". |
| POST | `/recuperar-contrasena` | `password.email` | Fortify `PasswordResetLinkController@store`; limitador `recuperar-contrasena` | **Siempre** `back()->withInput(['email'])->with('enlace_enviado', true)`, exista o no el correo (research §5). Si se rebasa el límite por IP: `back()` con un aviso de advertencia. |
| GET | `/restablecer-contrasena/{token}` | `password.reset` | `NuevaContrasenaController@mostrar` | Parámetro `cuenta` (correo cifrado) en la consulta. Válido y vigente: vista `acceso/nueva-contrasena`. Vencido, usado o alterado: vista `acceso/enlace-no-valido` con el botón "Pedir un enlace nuevo" (→ `password.request`). Desde la 004 también se abre con sesión (004, FR-019a). |
| POST | `/restablecer-contrasena` | `password.update` | `NuevaContrasenaController@guardar` (`CrearNuevaContrasenaRequest` → `RestablecerContrasena`) | Correcto: redirige a `login` con un aviso de éxito. Token no válido: vista `acceso/enlace-no-valido`. Error de validación: regresa con los errores. Con la sesión de la misma cuenta, la cierra; con la de otra, no cambia nada y pide cerrarla (004, FR-019a). |

## Rutas con sesión

Todo el grupo lleva `auth` y `cache.headers:private;no_store` (research §8).

| Método | Dirección | Nombre | Middleware extra | Atiende | Respuesta |
|---|---|---|---|---|---|
| POST | `/cerrar-sesion` | `cerrar-sesion` | — | `CerrarSesionController` → `CerrarSesion` | Redirige a `login`. (La ruta es de la 001; cambia su destino y su acción.) |
| GET | `/verificar-correo` | `verification.notice` | `can:verificar-correo-propio` | Fortify `EmailVerificationPromptController` → `Fortify::verifyEmailView` | Verificada: redirige a la página inicial del rol. Sin verificar: vista `acceso/verificar-correo` con el correo de la cuenta. |
| GET | `/verificar-correo/comprobar` | `verification.comprobar` | `can:verificar-correo-propio` | `ComprobarVerificacionController` | Verificada: página inicial con un aviso de éxito. Sin verificar: `back()` con el aviso informativo "Aún no verificamos tu correo". |
| POST | `/verificar-correo/reenviar` | `verification.send` | `can:verificar-correo-propio`, limitador `reenviar-verificacion` | Fortify `EmailVerificationNotificationController@store` | `back()` con el aviso "Te enviamos un correo nuevo". Si se rebasa el límite: aviso de advertencia. Si falla el envío: `back()` con un aviso de error (`bootstrap/app.php`). |
| GET | `/verificar-correo/{id}/{hash}` | `verification.verify` | `can:verificar-correo-propio`, `throttle:6,1` | `VerificarCorreoController` (firma, `id` y `hash` revisados dentro del controlador; acción `VerificarCorreo`) | Válido: página inicial de padres con un aviso de éxito. Ya verificada: página inicial sin aviso. Vencido, alterado o de otra cuenta: `verification.notice` con un aviso de error que invita a reenviar. **Con un correo pendiente (issue #11)**: si el `hash` es el del pendiente, lo confirma y lleva a "Mi cuenta"; si no coincide, lleva a "Mi cuenta" con el aviso de enlace no válido. |
| GET | `/verificar-correo/corregir` | `verification.corregir` | `can:verificar-correo-propio` | `CorregirCorreoController@mostrar` | Sin verificar: vista `acceso/corregir-correo`. Verificada: redirige a `familias.mi-cuenta`. |
| PUT | `/verificar-correo/corregir` | `verification.corregir.guardar` | `can:verificar-correo-propio`, limitador `corregir-correo` | `CorregirCorreoController@guardar` (`CorregirCorreoRequest` → `ActualizarDatosDeContacto`) | Correcto: envía el correo 1 a la nueva dirección y redirige a `verification.notice` con un aviso. Contraseña incorrecta o correo repetido: regresa con el error en el campo. Si se rebasa el límite: aviso de advertencia. |
| GET | `/familias/mi-cuenta` | `familias.mi-cuenta` | `verified`, `can:acceder-como-rol,rol` con `->defaults('rol', 'padre')` | `MiCuentaController@mostrar` | Vista `familias/mi-cuenta`. |
| PUT | `/familias/mi-cuenta/datos` | `familias.mi-cuenta.datos` | igual, y limitador `cambiar-correo` (6 por hora por cuenta, solo si cambia el correo) | `MiCuentaController@actualizarDatos` (`ActualizarDatosDeContactoRequest` → `ActualizarDatosDeContacto`) | Sin cambio de correo: `back()` con un aviso de éxito. Con cambio de correo: guarda el correo pendiente, envía el correo 1 a esa dirección y regresa con un aviso (issue #11). |
| POST | `/familias/mi-cuenta/correo/reenviar` | `familias.mi-cuenta.correo.reenviar` | igual, y limitador `reenviar-verificacion` | `MiCuentaController@reenviarCorreoPendiente` | Envía otra vez el correo 1 a la dirección pendiente. Sin correo pendiente: regresa sin enviar. |
| DELETE | `/familias/mi-cuenta/correo` | `familias.mi-cuenta.correo.cancelar` | igual | `MiCuentaController@cancelarCambioDeCorreo` (→ `CancelarCambioDeCorreo`) | Descarta el correo pendiente y regresa con un aviso. |
| PUT | `/familias/mi-cuenta/contrasena` | `familias.mi-cuenta.contrasena` | igual | `MiCuentaController@cambiarContrasena` (`CambiarContrasenaRequest` → `CambiarContrasena`) | `back()` con un aviso de éxito; la sesión actual sigue abierta. |
| PUT | `/familias/mi-cuenta/avisos` | `familias.mi-cuenta.avisos` | igual | `MiCuentaController@cambiarAvisos` (`CambiarAvisosRequest` → `CambiarAvisos`) | `back()` con un aviso de éxito. |

La 001 ya declara las rutas `administracion.inicio`, `staff.inicio` y `familias.inicio`. La 002 agrega `verified` solo a `familias.inicio`.

**Autorización de las rutas de la cuenta propia.** Las rutas de verificación y "Corregir mi correo" usan el Gate `verificar-correo-propio` (`$usuario->rol === Rol::Padre`), porque solo los padres verifican su correo (FR-018). `cerrar-sesion` usa solo `auth` a propósito: es la única acción que cualquier persona con sesión hace sobre su propia sesión y no recibe ningún identificador que se pueda cambiar. Es la decisión de la 001 y cumple la constitución II.

## Cambios a rutas de la 001

- Se elimina `entrada` (`/acceso`).
- `raiz` sin sesión lleva a `login`.
- En `bootstrap/app.php`, `redirectGuestsTo` pasa a `login` y agrega el aviso de sesión vencida cuando existe la cookie `sesion_previa` (research §8).
- Las páginas 403, 404 y 419 enlazan a `login` en lugar de `entrada`.

## Menú (`config/menu.php`)

```php
['texto' => 'Mi cuenta', 'icono' => 'usuario', 'ruta' => 'familias.mi-cuenta', 'roles' => ['padre']],
```

## Accesos que deben tener prueba de rechazo

| Ruta | Administradora | Staff | Padre sin verificar | Sin sesión |
|---|---|---|---|---|
| `familias.mi-cuenta` y sus tres PUT | 403 | 403 | Redirige a `verification.notice` | Redirige a `login` |
| `familias.inicio` | 403 (001) | 403 (001) | Redirige a `verification.notice` | Redirige a `login` |
| `verification.notice`, `verification.comprobar`, `verification.send`, `verification.verify`, `verification.corregir` y `verification.corregir.guardar` | 403 | 403 | Permitido | Redirige a `login` |
| `verification.verify` con la firma vencida o alterada | — | — | `verification.notice` con un aviso de error; el correo no se verifica | Redirige a `login` |
| `verification.verify` con el `id` de otra cuenta | — | — | Ninguna de las dos cuentas cambia | — |
| `login`, `registro` y `password.request` con sesión | Redirige a su inicio | Redirige a su inicio | Redirige a `verification.notice` | — |
| `cerrar-sesion` por GET | 404 o 405 (solo se acepta POST) | — | — | — |
