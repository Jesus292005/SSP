# Modelo de datos (fase 1): Staff y suplencias

**Fecha**: 2026-12-17 · Fuente: `docs/modelo-de-datos.md` (ya incluye `desactivada_en` y la convención de zona horaria) y [research.md](research.md).

Todas las fechas se guardan y se muestran en `America/Tijuana`; la aplicación siempre las envía (research §8). Ninguna columna nueva usa valores por defecto de la base para fechas.

## `users` (columnas nuevas)

Migración nueva: `agregar_cuenta_de_staff_a_users_table`. No se modifican las migraciones de la 001 ni de la 002.

| Columna | Tipo | Nulo | Cast | Notas |
|---|---|---|---|---|
| `estado_staff` | string(20) | sí | `EstadoCuentaStaff` | Solo staff. Nulo para administradora y padres. La migración deja en `activa` las filas de staff que ya existan. |
| `activada_en` | timestamp | sí | `datetime` | Cuándo aceptó la invitación. Se conserva al reactivar. |
| `metodo_activacion` | string(20) | sí | `MetodoActivacion` | `contrasena` en la 003; `google` en la 004. Se conserva al reactivar. |
| `desactivada_en` | timestamp | sí | `datetime` | Cuándo se desactivó. Se borra al reactivar. |

`$fillable` agrega las cuatro columnas.

**Métodos nuevos o cambiados de `User`:**

| Método | Devuelve | Regla |
|---|---|---|
| `rolEfectivo()` | `RolEfectivo` | Antes devolvía un texto. Devuelve `Suplente` si es staff activa con una suplencia vigente; si no, el equivalente de `rol` (research §1). |
| `rutaInicio()` | string | `rolEfectivo()->rutaInicio()`. |
| `suplencias()` | `HasMany<Suplencia>` | Por `user_id`. |
| `invitacionVigente()` | `HasOne<InvitacionStaff>` | La invitación sin usar más reciente (`latestOfMany`). |
| `esStaffActiva()` | bool | `rol === Staff && estado_staff === Activa`. |
| `sendPasswordResetNotification()` | void | No envía nada a staff no activa (research §4). |
| `fechaDeEstadoParaMostrar()` | string | Texto de la fila: "Activada el 12 ago 2026, 18:40 · con contraseña", "Enviada el 28 oct 2026 · aún sin activar" (con "· venció" si aplica) o "Desactivada el 3 sep 2026". Así la vista no tiene lógica. |

## `invitaciones_staff` (tabla nueva)

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | bigint | no | |
| `user_id` | FK `users` | no | `cascadeOnDelete`: al cancelar la invitación se borra con la cuenta. |
| `token_hash` | string(64), único | no | `hash('sha256', $token)`. El token nunca se guarda. |
| `expira_en` | timestamp | no | 7 días después de crearse. |
| `usada_en` | timestamp | sí | Se llena al activar; un solo uso. |
| `enviada_por` | FK `users` | no | La administradora. `restrictOnDelete`. |
| `created_at`, `updated_at` | timestamp | sí | `created_at` es la fecha "Enviada el…" de la lista. |

Modelo `App\Models\InvitacionStaff` (`$table = 'invitaciones_staff'`). Método `estaVencida()` (`expira_en <= now()`).

**Reglas:**
- Cada cuenta tiene como máximo una invitación sin usar: al reenviar o cambiar el correo se borran las anteriores sin usar (research §5).
- Una invitación sirve si su firma es válida, `usada_en` es nulo, `expira_en > now()` y la cuenta sigue en `invitacion_enviada`.

## `suplencias` (tabla nueva)

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | bigint | no | |
| `user_id` | FK `users` | no | Staff activa al otorgarse. `restrictOnDelete`. |
| `inicio` | datetime | no | Mayor o igual que el inicio del minuto actual al guardarse. |
| `fin` | datetime | no | Posterior a `inicio`. Exclusivo: en ese instante ya venció. |
| `otorgada_por` | FK `users` | no | La administradora. |
| `revocada_en` | datetime | sí | |
| `revocada_por` | FK `users` | sí | La administradora (con "Quitar" o al desactivar la cuenta). |
| `created_at`, `updated_at` | timestamp | sí | |

Índice `(user_id, fin)`. Modelo `App\Models\Suplencia` (`$table = 'suplencias'`).

**Estado calculado** (`Suplencia::estado(): EstadoSuplencia`), evaluado en este orden:

| Estado | Condición |
|---|---|
| `revocada` | `revocada_en` no es nulo |
| `vencida` | `fin <= now()` |
| `programada` | `inicio > now()` |
| `vigente` | en otro caso (`inicio <= now() < fin`) |

*Scopes*: `vigentes()` (sin revocar, `inicio <= now()` y `fin > now()`) y `programadasOVigentes()` (sin revocar y `fin > now()`).

**Reglas:**
- Una persona no tiene dos suplencias programadas o vigentes que se crucen (`inicio < otro.fin` y `fin > otro.inicio`). Lo revisa `DarPermisosDeAdministradora` con la cuenta bloqueada (research §7).
- Ninguna suplencia se edita. Solo se revoca si está programada o vigente.
- Desactivar la cuenta revoca sus suplencias programadas y vigentes. Reactivarla no las restaura.

## Enums nuevos (`app/Enums/`)

| Enum | Casos | Métodos |
|---|---|---|
| `EstadoCuentaStaff` | `InvitacionEnviada = 'invitacion_enviada'`, `Activa = 'activa'`, `Desactivada = 'desactivada'` | `etiqueta()` ("Invitación enviada", "Activa", "Desactivada"), `color()` para `<x-etiqueta-estado>` (`azul`, `verde`, `gris`), `orden()` para la lista (1, 2, 3 en el orden activa, invitación, desactivada) |
| `MetodoActivacion` | `Contrasena = 'contrasena'`, `Google = 'google'` | `texto()` ("con contraseña", "con Google") |
| `EstadoSuplencia` | `Programada`, `Vigente`, `Vencida`, `Revocada` | `etiqueta()`, `color()` (`azul`, `verde`, `gris`, `gris`) |
| `RolEfectivo` | `Administradora`, `Suplente = 'suplente'`, `Staff`, `Padre` | `desde(Rol)`, `subtituloMenu()`, `descripcion()` ("Suplente" para la suplente), `rutaInicio()` (la suplente va a `administracion.inicio`) |

## Transiciones de la cuenta de staff

| Desde | Hacia | Acción | Efectos |
|---|---|---|---|
| — | `invitacion_enviada` | `InvitarStaff` | Crea la cuenta sin contraseña ni verificación, crea la invitación y envía el correo 3. |
| `invitacion_enviada` | `invitacion_enviada` | `ReenviarInvitacion`, o `EditarCuentaDeStaff` con correo nuevo | Borra las invitaciones sin usar, crea una nueva y envía el correo 3. |
| `invitacion_enviada` | (se elimina) | `CancelarInvitacion` | Borra la cuenta y sus invitaciones. |
| `invitacion_enviada` | `activa` | `ActivarCuentaDeStaff` | Guarda la contraseña, `activada_en`, `metodo_activacion = contrasena`, `email_verified_at` y `usada_en`, e inicia sesión. |
| `activa` | `desactivada` | `DesactivarCuentaDeStaff` | Guarda `desactivada_en`, revoca las suplencias, borra los tokens de recuperación y cierra las sesiones. |
| `desactivada` | `activa` | `ReactivarCuentaDeStaff` | Borra `desactivada_en`. |

## *Factory*

`UserFactory` (pieza de la 001 y la 002, se avisa en el pull request):

- `staff()` agrega `estado_staff = activa`, `activada_en = now()` y `metodo_activacion = contrasena`.
- Estados nuevos: `invitado()` (invitación enviada, `password` y `email_verified_at` nulos, sin `activada_en`) y `desactivado()` (`desactivada_en = now()`).

*Factories* nuevas:
- `InvitacionStaffFactory`, con estados `vencida()` y `usada()`. Su `definition` guarda la huella de un token conocido para las pruebas.
- `SuplenciaFactory`, con estados `programada()`, `vigente()`, `vencida()` y `revocada()`.
