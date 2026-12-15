# Modelo de datos: Base del proyecto

**Funcionalidad**: `001-base-del-proyecto` · **Fecha**: 2026-12-14 · Fuente global: `docs/modelo-de-datos.md`

La 001 solo crea o modifica lo que se describe aquí. Las demás columnas y tablas las agrega la funcionalidad que les corresponde (ver `docs/funcionalidades.md`).

## Enum `Rol` (`app/Enums/Rol.php`)

Enum respaldado por texto. Es el único catálogo de roles (FR-010).

| Caso | Valor | Subtítulo del menú | Descripción en el pie del menú | Ruta inicial (001) |
|---|---|---|---|---|
| `Administradora` | `administradora` | FIAD · UABC | Encargada del programa | `administracion.inicio` |
| `Staff` | `staff` | Staff | Staff | `staff.inicio` |
| `Padre` | `padre` | Familias | Cuenta de familia | `familias.inicio` |

- Métodos: `subtituloMenu()`, `descripcion()` y `rutaInicio()`. Son textos de presentación y la ruta inicial; no contienen reglas de negocio.
- La suplencia **no** es un caso del enum (la calcula la 003).
- Las funcionalidades 005, 007 y 015 cambian `rutaInicio()` cuando reemplazan la página provisional de su rol (FR-018).

## Enum `TipoAviso` (`app/Enums/TipoAviso.php`)

Enum respaldado por texto con los tipos de aviso breve de los diseños (constitución: catálogos como enum).

| Caso | Valor | Color e ícono |
|---|---|---|
| `Exito` | `exito` | Verde, palomita |
| `Error` | `error` | Rojo, "X" |
| `Advertencia` | `advertencia` | Ámbar, "!" |
| `Informativo` | `informativo` | Azul, ícono de información |

- Métodos de presentación: `icono()` (nombre del ícono de `<x-icono>`), `clases()` (colores del círculo del ícono) y `borde()` (color del borde de la tarjeta; en los diseños solo el error y la advertencia lo colorean).

## Tabla `users` (cambios de la 001)

Es la tabla de Laravel. Como el proyecto es nuevo y no tiene datos, la 001 ajusta directamente la migración `create_users_table` del esqueleto, en lugar de crear una migración adicional.

| Columna | Tipo | Nulo | Cambio | Notas |
|---|---|---|---|---|
| `name` | string | — | **se quita** | |
| `nombre` | string(100) | no | **nueva** | Nombre(s). |
| `apellido_paterno` | string(100) | no | **nueva** | |
| `apellido_materno` | string(100) | sí | **nueva** | Opcional. |
| `rol` | string(20) | no | **nueva** | Cast al enum `Rol`. Índice simple (para filtrar por rol en el selector y en la 003). |
| `email`, `password`, `email_verified_at`, `remember_token`, `created_at`, `updated_at` | — | — | sin cambio | Columnas de Laravel. `password` sigue sin aceptar nulo; la 004 la vuelve opcional. |

**Modelo `User`**:
- Declara `$table = 'users'` y `$fillable` explícito: `nombre`, `apellido_paterno`, `apellido_materno`, `rol`, `email` y `password`.
- *Casts*: `rol => Rol::class`, `password => 'hashed'` y `email_verified_at => 'datetime'`.
- `nombreCompleto(): string`: nombre y apellidos, sin dobles espacios si no hay apellido materno.
- `iniciales(): string`: primera letra de `nombre` y de `apellido_paterno`, en mayúsculas y segura con acentos (`mb_`). Cubre el caso límite "sin apellido materno".
- `rolEfectivo(): string`: en la 001 devuelve `$this->rol->value`. La 003 lo cambia para devolver `suplente` durante una suplencia vigente; nadie más guarda este valor.

**Validación** (para el factory y los seeders; los formularios de cuentas son de la 002): `nombre` y `apellido_paterno` son obligatorios, con un máximo de 100 caracteres; `rol` debe ser uno de los valores del enum.

**`UserFactory`**: genera `nombre`, `apellido_paterno` y `apellido_materno` con el *faker* `es_ES` (FakerPHP no trae `es_MX`; comprobado al implementar), y `email` con `safeEmail()` (dominios de ejemplo). Tiene un estado por rol: `administradora()`, `staff()` y `padre()`.

## Tabla `registros_auditoria` (nueva)

Solo admite inserciones. No tiene `updated_at`.

| Columna | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | bigint, autoincremental | no | |
| `user_id` | FK `users`, `nullOnDelete` | sí | Nulo para intentos fallidos sin usuario (002). Si una cuenta se borra, el registro se conserva sin usuario. |
| `rol_efectivo` | string(20) | sí | `administradora`, `staff`, `padre` o `suplente` (este último desde la 003). |
| `accion` | string(100) | no | Formato `entidad.accion` en español. Índice. |
| `entidad_tipo` | string(100) | sí | Nombre corto del modelo afectado (por ejemplo `Menor`). |
| `entidad_id` | unsigned bigint | sí | |
| `campos` | json | sí | Nombres y valores modificados. De los campos cifrados, solo el nombre (con valor nulo). |
| `ip` | string(45) | sí | IPv4 o IPv6. |
| `created_at` | timestamp | no | Índice (para la consulta por fecha de la 016). |

Índice compuesto: `entidad_tipo` + `entidad_id`.

**Modelo `RegistroAuditoria`**:
- Declara `$table = 'registros_auditoria'`, `const UPDATED_AT = null` y `$fillable` con las columnas anteriores salvo `id` y `created_at`.
- *Cast*: `campos => 'array'`. Relación `usuario()` (`belongsTo User`, por `user_id`).
- **Inmutabilidad**: en `booted()`, los eventos `updating` y `deleting` lanzan `App\Excepciones\RegistroAuditoriaInmutable`.
- **Reglas de escritura**, aplicadas por `RegistrarEnAuditoria`:
  - `accion` es obligatoria y debe cumplir `^[a-z_]+\.[a-z_]+$`.
  - Si se pasa una entidad, `entidad_tipo` y `entidad_id` salen de ella.
  - Cada campo cuyo *cast* en la entidad sea `encrypted` (o empiece con `encrypted:`) se guarda como `nombre_del_campo => null`.
  - `user_id` y `rol_efectivo` salen del usuario indicado o del usuario con sesión; si no hay ninguno, quedan nulos.
  - `ip` sale de la petición actual (nula en consola).

## Entidades sin tabla

| Entidad | Dónde vive | Atributos |
|---|---|---|
| Opción del menú | `config/menu.php` | `texto`, `icono`, `ruta` (nombre de ruta), `roles` (valores de `Rol`) e `indicador` (opcional). |
| Escenario demo | `config/demo.php` → `seeders` | Lista ordenada de seeders. La 001 aporta `DemoUsuariosSeeder`: 1 administradora, 4 staff y 20 padres. |
| Aviso breve | Sesión flash `aviso` | `tipo` (valor de `TipoAviso`), `titulo` y `texto`. |

## Estados y transiciones

La 001 no introduce entidades con estados. El enum `Rol` no tiene transiciones: un usuario no cambia de rol dentro de la aplicación.
