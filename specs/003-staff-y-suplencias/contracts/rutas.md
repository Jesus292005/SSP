# Contrato: rutas HTTP de la 003

Todas pasan por el grupo `web` (sesión y CSRF) y se declaran en `routes/web.php`, antes de la ruta *fallback*. Las direcciones y los nombres van en español. Ninguna dirección lleva correo ni nombre; el único dato que viaja en ellas es el token firmado de la invitación (FR-035).

## Activación de la cuenta (sin `auth` ni `guest`)

No usan `guest` a propósito: con una sesión iniciada, el controlador redirige a `$usuario->rutaInicio()` con el aviso informativo "Cierra sesión para activar otra cuenta" y no toca la invitación (S-16; research §5). Llevan `throttle:10,1` por IP.

| Método | Dirección | Nombre | Atiende | Respuesta |
|---|---|---|---|---|
| GET | `/activar-cuenta/{token}` | `staff.activar` | `Staff\ActivarCuentaController@mostrar` | Firma, token, vencimiento y estado válidos: vista `staff/activar-cuenta` (diseño `S07`, sin Google) con el correo fijo. Cualquier falla: vista `staff/enlace-no-valido` (diseño `S09`), con código 200. |
| POST | `/activar-cuenta/{token}` | `staff.activar.guardar` | `Staff\ActivarCuentaController@guardar` (`ActivarCuentaRequest` → `ActivarCuentaDeStaff`) | Correcto: inicia sesión (regenera la sesión) y redirige a `staff.cuenta-activada`. Error de validación: regresa con los errores. Enlace no válido o usado mientras tanto: vista `staff/enlace-no-valido`. |

La dirección se genera con `URL::temporarySignedRoute('staff.activar', $expiraEn, ['token' => $token])`, así que lleva `expires` y `signature`. El formulario se envía a la misma dirección firmada.

## Con sesión

Todo va dentro del grupo `Route::middleware(['auth', 'cache.headers:private;no_store'])` (aviso de la 002).

| Método | Dirección | Nombre | Autorización | Atiende | Respuesta |
|---|---|---|---|---|---|
| GET | `/staff/cuenta-activada` | `staff.cuenta-activada` | `can:acceder-como-rol,rol` (`rol = staff`) | `Staff\CuentaActivadaController` | Con el valor *flash* `cuenta_activada`: vista `staff/cuenta-activada` (diseño `S08`, sin "Te asignaron a") con el botón "Ir a mis eventos" (→ `rutaInicio()`). Sin él: redirige a `rutaInicio()`. |
| GET | `/administracion/staff` | `administracion.staff` | `can:acceder-como-rol,rol` (`rol = administradora`) y `can:verLista,App\Models\User` | `Administracion\StaffController@index` | Vista `administracion/staff/index`: apartado de suplencias, lista ordenada (FR-011) y ventana "Invitar staff". |
| POST | `/administracion/staff` | `administracion.staff.invitar` | igual y `can:invitar,App\Models\User` | `StaffController@invitar` (`InvitarStaffRequest`, bolsa de errores `invitar` → `InvitarStaff`) | `redirect()->route('administracion.staff')` con un aviso de éxito. Error de validación: regresa con la ventana abierta. |
| GET | `/administracion/staff/{cuenta}/editar` | `administracion.staff.editar` | `can:editar,cuenta` | `StaffController@editar` | Vista `administracion/staff/editar`, con el correo editable solo si la invitación no se aceptó y "Enviar correo para restablecer la contraseña" si la cuenta está activa. |
| PUT | `/administracion/staff/{cuenta}` | `administracion.staff.actualizar` | `can:editar,cuenta` | `StaffController@actualizar` (`EditarCuentaDeStaffRequest` → `EditarCuentaDeStaff`) | A `administracion.staff` con un aviso de éxito. Si cambió el correo de una invitación: aviso "Enviamos la invitación al correo nuevo". El correo de una cuenta activa o desactivada se ignora (FR-014a). |
| POST | `/administracion/staff/{cuenta}/reenviar-invitacion` | `administracion.staff.reenviar-invitacion` | `can:reenviarInvitacion,cuenta` | `StaffController@reenviarInvitacion` → `ReenviarInvitacion` | `back()` con un aviso de éxito. Al superar el límite: `back()` con el aviso de advertencia de la 002, sin enviar nada. |
| DELETE | `/administracion/staff/{cuenta}/invitacion` | `administracion.staff.cancelar-invitacion` | `can:cancelarInvitacion,cuenta` | `StaffController@cancelarInvitacion` → `CancelarInvitacion` | A `administracion.staff` con un aviso de éxito. |
| PUT | `/administracion/staff/{cuenta}/desactivar` | `administracion.staff.desactivar` | `can:desactivar,cuenta` | `StaffController@desactivar` → `DesactivarCuentaDeStaff` | `back()` con un aviso de éxito. |
| PUT | `/administracion/staff/{cuenta}/reactivar` | `administracion.staff.reactivar` | `can:reactivar,cuenta` | `StaffController@reactivar` → `ReactivarCuentaDeStaff` | `back()` con un aviso de éxito. |
| POST | `/administracion/staff/{cuenta}/restablecer-contrasena` | `administracion.staff.restablecer-contrasena` | `can:enviarRestablecimiento,cuenta` | `StaffController@enviarRestablecimiento` → `EnviarRestablecimientoDeContrasena` | `back()` con un aviso de éxito. Al superar el límite: `back()` con el aviso de advertencia de la 002, sin enviar nada. |
| GET | `/administracion/staff/{cuenta}/permisos-de-administradora` | `administracion.staff.suplencias.crear` | `can:darPermisosDeAdministradora,cuenta` | `Administracion\SuplenciaController@crear` | Vista `administracion/staff/dar-permisos`, con los campos de inicio y fin (`datetime-local`). |
| POST | `/administracion/staff/{cuenta}/permisos-de-administradora` | `administracion.staff.suplencias.guardar` | igual | `SuplenciaController@guardar` (`DarPermisosDeAdministradoraRequest` → `DarPermisosDeAdministradora`) | A `administracion.staff` con un aviso de éxito. Error o cruce de periodos: regresa con el error junto al campo. |
| DELETE | `/administracion/suplencias/{suplencia}` | `administracion.suplencias.quitar` | `can:quitar,suplencia` | `SuplenciaController@quitar` → `QuitarSuplencia` | `back()` con un aviso de éxito. |

Todas las rutas de `/administracion/...` llevan además `->defaults('rol', 'administradora')` y `can:acceder-como-rol,rol`, como `administracion.inicio`. Ese Gate deja pasar a la suplente (research §2), y la Policy de cada acción decide si la acción es exclusiva de la administradora.

**Parámetro `{cuenta}`**: se resuelve como `User`. Si no es staff, la Policy responde 404 (research §9).

## Falla de un correo

Si falla el envío del correo 2, 3 o 10 en una ruta `administracion.staff.*` o `administracion.suplencias.*`, el `render` de `TransportExceptionInterface` en `bootstrap/app.php` responde `back()->withInput()` con el aviso de error "No pudimos enviar el correo. No se guardó ningún cambio; inténtalo de nuevo." La acción ya revirtió todo (research §6). En `administracion.staff.invitar` agrega el valor *flash* `abrir_invitar`, y la ventana "Invitar staff" se vuelve a abrir con lo escrito.

## Límite de envíos de la administradora

`administracion.staff.reenviar-invitacion`, `administracion.staff.restablecer-contrasena` y `administracion.staff.actualizar` cuando cambia el correo de una invitación comparten un contador de 30 envíos por hora por administradora (S-04 cambiado el 2026-12-18; research §4). Al superarlo, la ruta responde `back()->withInput()` con el aviso de advertencia de la 002 y no guarda ni envía nada, tampoco los cambios de nombre de "Editar". Un cambio solo de nombre no cuenta. El límite lo aplican las acciones con `LimitarEnviosDeLaAdministradora`, no un `throttle` de ruta.

## Menú (`config/menu.php`)

```php
['texto' => 'Staff', 'icono' => 'insignia', 'ruta' => 'administracion.staff', 'roles' => ['administradora', 'suplente']],
```

Desde la 003, `roles` usa los valores de `RolEfectivo` (`administradora`, `suplente`, `staff` y `padre`).

## Accesos que deben tener prueba de rechazo

| Ruta | Suplente vigente | Staff | Padre | Sin sesión |
|---|---|---|---|---|
| `administracion.staff` | ✅ entra (sin acciones) | 403 | 403 | → `login` |
| `administracion.staff.invitar` | 403 | 403 | 403 | → `login` |
| `administracion.staff.editar` y `.actualizar` | 403 | 403 | 403 | → `login` |
| `administracion.staff.reenviar-invitacion` | 403 | 403 | 403 | → `login` |
| `administracion.staff.cancelar-invitacion` | 403 | 403 | 403 | → `login` |
| `administracion.staff.desactivar` y `.reactivar` | 403 | 403 | 403 | → `login` |
| `administracion.staff.restablecer-contrasena` | 403 | 403 | 403 | → `login` |
| `administracion.staff.suplencias.crear` y `.guardar` | 403 | 403 | 403 | → `login` |
| `administracion.suplencias.quitar` | 403 | 403 | 403 | → `login` |
| `staff.cuenta-activada` | ✅ (sigue siendo staff) | ✅ | 403 | → `login` |

Hay otros rechazos por estado que también llevan prueba, todos de la administradora: reenviar o cancelar la invitación de una cuenta activa (403), desactivar una desactivada (403), reactivar una activa (403), restablecer la contraseña de una invitación sin aceptar (403), quitar una suplencia vencida o revocada (403) y usar `{cuenta}` de una administradora o un padre (404).
