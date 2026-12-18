# Contrato: rol efectivo

Lo usan las funcionalidades 004 a 016 para autorizar a la suplente. Ver research §1 y §2.

## API

```php
$usuario->rolEfectivo();   // RolEfectivo::Administradora | Suplente | Staff | Padre
$usuario->rutaInicio();    // nombre de la ruta inicial según el rol efectivo
```

- Se calcula en cada llamada, sin memoria: una suplencia empieza y termina sola en la petición siguiente.
- Es `Suplente` solo si la cuenta es staff, está `activa` y tiene una suplencia sin revocar con `inicio <= now() < fin`.
- `Rol` (el rol de la cuenta) no cambia. Para preguntar "¿es staff?" (por ejemplo, "Mis eventos" de la 007), se usa `$usuario->rol === Rol::Staff`: la suplente sigue siendo staff.

## Cómo autorizar en las funcionalidades siguientes

| Caso | Cómo |
|---|---|
| Página o acción que la columna "Suplente" de `docs/permisos.md` marca con "Sí" | Ruta con `->defaults('rol', 'administradora')` y `can:acceder-como-rol,rol`, más la Policy de la acción, que acepta `RolEfectivo::Administradora` y `RolEfectivo::Suplente`. |
| Acción exclusiva de la administradora (nombrar o quitar suplentes, gestionar cuentas de staff, consultar la auditoría) | La Policy exige `rolEfectivo() === RolEfectivo::Administradora`. El Gate de la ruta por sí solo **no** basta, porque deja pasar a la suplente. |
| Página de staff | `->defaults('rol', 'staff')`: entran las cuentas con `rol` staff, también durante una suplencia. |
| Página de padres | `->defaults('rol', 'padre')` y `verified`, sin cambios. |

## Presentación

- **Menú**: `config/menu.php` filtra por `rolEfectivo()->value`. Para que una opción aparezca a la suplente, se agrega `'suplente'` a sus `roles`.
- **Pie del menú**: `rolEfectivo()->descripcion()` ("Encargada del programa", "Suplente", "Staff" o "Cuenta de familia").
- **Subtítulo del menú**: `rolEfectivo()->subtituloMenu()`; la suplente usa el de la administradora ("FIAD · UABC").
- **Auditoría**: `RegistrarEnAuditoria` guarda `rolEfectivo()->value`.

## Pruebas de no regresión (001 y 002)

Se ejecutan sin cambios:
- `tests/Feature/Acceso/PaginasProvisionalesTest.php`
- `tests/Feature/Interfaz/LayoutYMenuTest.php`
- `tests/Feature/Acceso/IniciarSesionTest.php` (página intentada)
- `tests/Feature/Acceso/VerificarCorreoTest.php`
- `tests/Feature/Errores/PaginasDeErrorTest.php`
- `tests/Feature/Demo/EntrarComoTest.php`
- `tests/Feature/Auditoria/RegistrarEnAuditoriaTest.php`

`tests/Unit/UserTest.php` cambia la expectativa de `rolEfectivo()` de texto a enum.

Pruebas nuevas en `tests/Feature/Staff/RolEfectivoTest.php` (suplencia programada, vigente, vencida y revocada):

- La suplente vigente entra a `administracion.inicio` y a `staff.inicio`, y no a `familias.inicio`.
- Al iniciar sesión, la suplente vigente va a `administracion.inicio`, y a la página intentada si es de administración.
- La página intentada `administracion.*` se rechaza para staff sin suplencia, que va a `staff.inicio`.
- El menú muestra "Staff" y el pie "Suplente" solo durante la suplencia vigente.
- Con `travel()` más allá de `fin`, la petición siguiente ya no entra a `administracion.inicio` (403), con la misma sesión.
- Un registro de auditoría hecho durante la suplencia guarda `rol_efectivo = 'suplente'`, y uno hecho después guarda `'staff'`.
- Una cuenta desactivada con una suplencia vigente en la base, por ejemplo por datos sembrados a mano, no es suplente.
