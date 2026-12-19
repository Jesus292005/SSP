# Modelo de datos: Inicio con Google

## `users` (cambia)

Una migración nueva: `2026_12_19_000000_agregar_google_a_users_table.php`. La fecha se ajusta para que quede después de las de la 003.

| Columna | Tipo | Nulo | Por defecto | Notas |
|---|---|---|---|---|
| `google_id` | string, **único** | sí | — | El `sub` de Google. Ya está en `docs/modelo-de-datos.md`. |
| `tuvo_correo_verificado` | boolean | no | `false` | **Descartada**: no se agrega (research §5). Se quita de aquí al ajustar el plan, con el issue #11 resuelto. |

- `google_id` va en `$hidden` y fuera de `$fillable`: solo lo escriben las acciones con `forceFill()`.
- `User::tieneGoogle(): bool`, junto a `tieneContrasena()`.
- `UserFactory`: estados `conGoogle()` (con `google_id`) y `soloGoogle()` (además sin contraseña).

## Combinaciones válidas

| Cuenta | `password` | `google_id` | `email_verified_at` |
|---|---|---|---|
| Solo contraseña | sí | — | sí, o nulo en padres |
| Las dos formas | sí | sí | sí, o nulo si cambió su correo |
| Solo Google | — | sí | sí |
| Staff invitada | — | — | nulo |
| Administradora recién instalada | — | — | sí |

## Cambios de la cuenta

| Situación al entrar con Google | `google_id` | `password` | `email_verified_at` | Sesiones |
|---|---|---|---|---|
| Ya vinculada | igual | igual | igual; si estaba nulo y el correo coincide, se verifica | Nueva |
| Sin vincular y verificada | se guarda | igual | igual | Nueva |
| Sin vincular y nunca verificada | se guarda | **nula** | ahora | Se cierran todas; nueva |
| Sin vincular, cambió su correo y no lo verificó | no | no | no | No entra |
| Staff desactivada o sin activar | no | no | no | No entra |
| Vinculada a otra cuenta de Google | no | no | no | No entra |

## Validación de "Completa tus datos" (`CompletarDatosRequest`)

| Campo | Reglas |
|---|---|
| `nombre` | requerido, texto, máximo 100 |
| `apellido_paterno` | requerido, texto, máximo 100 |
| `apellido_materno` | opcional, texto, máximo 100 |
| `telefono` | requerido, 10 dígitos, normalizado con `NormalizaContacto` |

El correo y el `google_id` se leen de la sesión; si llegan en la petición, se ignoran.

## Catálogos y objetos nuevos

| Pieza | Contenido |
|---|---|
| `App\Enums\OrigenConGoogle` | `IniciarSesion = 'iniciar_sesion'`, `Registro = 'registro'`, `Activacion = 'activacion'` |
| `App\Enums\MotivoDeRechazoConGoogle` | `CuentaDesactivada`, `InvitacionSinAceptar`, `SinCuenta`, `OtraCuentaDeGoogle`, `CorreoSinVerificar`; y, sin auditoría, `CorreoNoConfirmadoPorGoogle`, `CorreoDistintoAlDeLaInvitacion`, `CuentaDeGoogleEnUso`. Métodos `seAudita()` y `mensaje()` |
| `App\Google\CuentaDeGoogle` | Objeto de solo lectura: `id`, `correo` (normalizado), `correoVerificado`, `nombre`, `apellidos` |
| `App\Google\ProcesoConGoogle` | Lee y escribe las claves de sesión de research §3 |
| `App\Google\Google` | `estaConfigurado()` |

## Documentos globales

Al implementar, `docs/modelo-de-datos.md` agrega la nota de `google_id` y, si se aprueba, `tuvo_correo_verificado`. `docs/glosario.md` agrega "Vínculo con Google", para no confundirlo con "Vínculo" (entre un menor y una cuenta).
