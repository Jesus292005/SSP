# Contrato: acciones de la 002 y su auditoría

Todas las acciones están en `app/Acciones/`, tienen un único método público `ejecutar` y escriben en la auditoría con `RegistrarEnAuditoria` **dentro** de la misma `DB::transaction` que el cambio (contrato de la 001). Los correos se envían después de la transacción.

## Catálogo de acciones registradas

| Acción de auditoría | Acción que la escribe | Usuario | Entidad | `campos` |
|---|---|---|---|---|
| `sesion.iniciada` | `IniciarSesion` | la cuenta | — | `{"origen": "contrasena"}` |
| `sesion.iniciada` | `CrearCuentaDePadre` (inicia sesión al crear la cuenta) | la cuenta | — | `{"origen": "registro"}` |
| `sesion.iniciada` | `IniciarSesionDemo` (001, se conserva) | la cuenta | — | `{"origen": "modo_demo"}` |
| `sesion.fallida` | `IniciarSesion` | la cuenta si el correo existe; si no, ninguno | — | `null` (nunca el correo escrito ni la contraseña) |
| `sesion.bloqueada` | `RegistrarBloqueoDeInicioDeSesion` (desde el *listener* `AuditarBloqueoDeInicioDeSesion` del evento `Lockout`; una vez por bloqueo) | la cuenta si el correo existe; si no, ninguno | — | `null` (nunca el correo escrito) |
| `sesion.cerrada` | `CerrarSesion` (reemplaza a `CerrarSesionDemo`) | la cuenta | — | `null` |
| `cuenta.creada` | `CrearCuentaDePadre` | la cuenta nueva | `User` | `{"rol": "padre"}` |
| `cuenta.creada` | `CrearCuentaDeAdministradora` | ninguno (consola) | `User` | `{"rol": "administradora"}` |
| `correo.verificado` | `VerificarCorreo` | la cuenta | `User` | `null` |
| `contrasena.restablecida` | `RestablecerContrasena` | la cuenta | `User` | `null` |
| `contrasena.cambiada` | `CambiarContrasena` | la cuenta | `User` | `null` |
| `cuenta.editada` | `ActualizarDatosDeContacto` (solo si cambió nombre, apellidos o teléfono) | la cuenta | `User` | Nombres de esos campos, con valor `null` (p. ej. `{"telefono": null}`); nunca incluye `email` |
| `correo.cambiado` | `VerificarCorreo` (al confirmar el correo pendiente) y `ActualizarDatosDeContacto` (solo desde "Corregir mi correo") | la cuenta | `User` | `null` (ni el correo anterior ni el nuevo) |
| `correo.cambio_solicitado` | `ActualizarDatosDeContacto` (cambio desde "Mi cuenta"; issue #11) | la cuenta | `User` | `null` |
| `correo.cambio_cancelado` | `CancelarCambioDeCorreo`; también `VerificarCorreo` si otra cuenta ya usa el correo y `RestablecerContrasena` si había uno pendiente | la cuenta | `User` | `{"motivo": "cancelado"\|"correo_en_uso"\|"contrasena_restablecida"}` |
| `avisos.cambiados` | `CambiarAvisos` | la cuenta | `User` | `{"recibe_avisos": true\|false}` |

Ningún registro guarda contraseñas, correos, nombres ni teléfonos como valores (FR-032 a FR-034). Si se guarda sin cambios (por ejemplo, "Guardar cambios" con los mismos datos), no se registra `cuenta.editada`.

## Firmas

```php
// Devuelve la cuenta si las credenciales son correctas, o null. Registra sesion.iniciada o sesion.fallida.
IniciarSesion::ejecutar(string $correo, string $contrasena): ?User

// Registra sesion.bloqueada la primera vez que Fortify dispara Lockout para un correo e IP; los
// demás intentos rechazados del mismo bloqueo no se registran (marca en la caché con su duración).
RegistrarBloqueoDeInicioDeSesion::ejecutar(Request $request): void

// Registra sesion.cerrada y después cierra, invalida la sesión y regenera el token.
CerrarSesion::ejecutar(User $cuenta, Session $sesion): void

// Crea la cuenta (rol padre, avisos activados, sin verificar), inicia sesión y regenera la sesión.
// Después de la transacción dispara Registered, que envía el correo 1.
CrearCuentaDePadre::ejecutar(array $datos, Session $sesion): User

// Lanza AdministradoraYaExiste si ya hay una. Crea la cuenta verificada y sin contraseña,
// y después envía el correo 2.
CrearCuentaDeAdministradora::ejecutar(array $datos): User

// Marca el correo como verificado y dispara Verified después de la transacción.
VerificarCorreo::ejecutar(User $cuenta): void

// Usa el broker: guarda la contraseña, registra y cierra todas las sesiones de la cuenta.
// Devuelve el estado del broker (PASSWORD_RESET, INVALID_TOKEN, INVALID_USER).
RestablecerContrasena::ejecutar(array $credenciales): string

// Guarda la contraseña nueva y un remember_token nuevo, registra y cierra las demás sesiones
// (conserva $sesionActual).
CambiarContrasena::ejecutar(User $cuenta, string $nueva, string $sesionActual): void

// Guarda los datos; si cambió el correo, lo deja sin verificar y después envía el correo 1.
// Devuelve true si cambió el correo.
ActualizarDatosDeContacto::ejecutar(User $cuenta, array $datos): bool

CambiarAvisos::ejecutar(User $cuenta, bool $recibeAvisos): void

// Borra de sessions las filas de la cuenta, salvo $sesionActual. No escribe en la auditoría:
// la registra la acción que la llama.
CerrarOtrasSesiones::ejecutar(User $cuenta, ?string $sesionActual = null): int
```

`$datos` lleva siempre un PHPDoc con la forma del arreglo (`array{nombre: string, apellido_paterno: string, …}`).

## Excepción nueva

`App\Excepciones\AdministradoraYaExiste`. La captura el comando `administradora:crear` y muestra un mensaje claro; no llega a HTTP.

## Documentación

El catálogo se copia a `docs/manual-tecnico/auditoria.md`. La fila de `sesion.cerrada` con `origen: modo_demo` de la 001 se reemplaza por la de esta tabla.
