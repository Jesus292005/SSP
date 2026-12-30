# Modelo de datos: Acceso y cuentas

**Fecha**: 2026-12-17 · Fuente global: `docs/modelo-de-datos.md` (tabla `users`).

La 002 no crea tablas propias. Cambia `users` y usa dos tablas de Laravel que ya existen desde la migración base (`sessions` y `password_reset_tokens`).

## `users` (cambios de la 002)

Migración nueva: `database/migrations/2026_12_17_000000_agregar_contacto_y_avisos_a_users_table.php`. No se modifica la migración de la 001.

| Columna | Cambio | Tipo | Nulo | Por defecto | Notas |
|---|---|---|---|---|---|
| `telefono` | se agrega, después de `apellido_materno` | string(20) | sí | — | Obligatorio para padres; se valida en el Form Request, no en la base. Se guardan solo dígitos (10). Administradora y staff pueden no tenerlo. |
| `recibe_avisos` | se agrega, después de `telefono` | boolean | no | `true` | Avisos de nuevos eventos. Solo tiene efecto para padres; la 007 lo lee. |
| `password` | pasa a admitir nulos | string | **sí** | — | Nula en la cuenta recién creada de la administradora (research §11). La 003 y la 004 también la necesitan nula. |

`down()` quita las dos columnas y devuelve `password` a no nula. Si existen filas con `password` nula, `down()` falla con un error claro en lugar de inventar contraseñas.

### `correo_pendiente` (issue #11)

Migración nueva: `database/migrations/2026_12_30_000000_agregar_correo_pendiente_a_users_table.php`.

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `correo_pendiente` | string(255), después de `email` | sí | Correo nuevo que falta verificar. **No es único**: así no impide que su dueño lo registre. Fuera de `$fillable` y en `$hidden`; lo escriben solo las acciones. |

### Columnas que la 002 usa sin cambiarlas

- **De Laravel**: `email` (único, guardado en minúsculas), `email_verified_at` y `remember_token`. Este último no se usa, porque no hay "Recordarme" (FR-005).
- **De la 001**: `nombre`, `apellido_paterno`, `apellido_materno` y `rol`.

### Modelo `User`

- Implementa `Illuminate\Contracts\Auth\MustVerifyEmail`.
- `$fillable` agrega `telefono` y `recibe_avisos`.
- `casts()` agrega `'recibe_avisos' => 'boolean'`.
- El PHPDoc agrega `@property string|null $telefono`, `@property bool $recibe_avisos`, `@property string|null $password` y `@property Carbon|null $email_verified_at`.
- Método nuevo `tieneContrasena(): bool`, que usan `IniciarSesion` y los casos límite.

### Reglas de validación

| Campo | Registro (`CrearCuentaRequest`) | "Mi cuenta" (`ActualizarDatosDeContactoRequest`) | "Corregir mi correo" (`CorregirCorreoRequest`) | Comando `administradora:crear` |
|---|---|---|---|---|
| `nombre` | obligatorio, texto, máx. 100 | igual | no se pide | igual |
| `apellido_paterno` | obligatorio, texto, máx. 100 | igual | no se pide | igual |
| `apellido_materno` | opcional, texto, máx. 100 | igual | no se pide | igual |
| `email` | obligatorio, formato de correo, máx. 255, único en `users`; se guarda en minúsculas y sin espacios | igual, único sin contar la propia cuenta | igual que en "Mi cuenta" | igual |
| `telefono` | obligatorio; sin espacios ni guiones debe tener exactamente 10 dígitos | igual | no se pide | no se pide |
| `password` | obligatorio, mín. 8, `confirmed` | — (formulario aparte) | no se pide | no se pide |
| `contrasena_actual` | — | obligatorio y correcto solo si cambia `email` | siempre obligatorio y correcto | — |

"Cambiar contraseña" (`CambiarContrasenaRequest`): `contrasena_actual` obligatoria y correcta (`current_password`); `password` obligatoria, mín. 8, `confirmed`.

"Crear nueva contraseña" (`CrearNuevaContrasenaRequest`): `token` obligatorio; `email` obligatorio (campo oculto); `password` obligatoria, mín. 8, `confirmed`.

"Avisos" (`CambiarAvisosRequest`): `recibe_avisos` obligatorio y booleano.

### Estados de una cuenta de padre (verificación)

```
[crear cuenta] ──► sin verificar ──(abre el enlace vigente)──► verificada
                                                                   │
              (cambia su correo en "Mi cuenta": sigue verificada    │
               y guarda correo_pendiente hasta abrir el enlace) ◄──┘
  (sin verificar: "Corregir mi correo" cambia el correo y sigue sin verificar)
```

- **Sin verificar** (`email_verified_at` nulo): puede iniciar sesión, pero las rutas con `verified` lo llevan a "Revisa tu correo".
- **Verificada**: acceso normal a las páginas de padres.

No es un `enum`: es la columna de Laravel `email_verified_at`, como pide el framework.

## `sessions` (de Laravel, sin cambios de esquema)

- La usa el *driver* `database`. `user_id` permite cerrar las demás sesiones de una cuenta (acción `CerrarOtrasSesiones`, research §8).
- La vigencia es de 60 minutos de inactividad (`SESSION_LIFETIME=60`).

## `password_reset_tokens` (de Laravel, sin cambios)

- Una fila por correo, con el token en hash y su `created_at`.
- Vigencia de 60 minutos (`config/auth.php`: `passwords.users.expire`) y espera de 60 segundos entre envíos (`throttle`).
- El broker borra la fila al usarla y la reemplaza al pedir un enlace nuevo, así que cada enlace sirve una vez y el anterior deja de servir.

## `registros_auditoria` (de la 001, sin cambios de esquema)

La 002 agrega las acciones de [contracts/auditoria.md](contracts/auditoria.md).
