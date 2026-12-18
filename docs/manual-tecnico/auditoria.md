# Auditoría

La bitácora de auditoría guarda quién hizo qué, sobre qué y cuándo. Es la manera de responder "¿quién vio o cambió los datos de este menor?" (constitución, sección "Seguridad"). El contrato completo está en `specs/001-base-del-proyecto/contracts/auditoria.md`.

## Piezas

| Pieza | Ruta | Qué hace |
|---|---|---|
| Acción `RegistrarEnAuditoria` | `app/Acciones/RegistrarEnAuditoria.php` | **Única** forma de escribir en la bitácora. |
| Modelo `RegistroAuditoria` | `app/Models/RegistroAuditoria.php` | Un registro. Inmutable: `update` y `delete` lanzan `RegistroAuditoriaInmutable`. |
| Tabla `registros_auditoria` | migración `2026_12_15_000000_crear_registros_auditoria_table.php` | `user_id`, `rol_efectivo`, `accion`, `entidad_tipo`, `entidad_id`, `campos` (JSON), `ip` y `created_at`. Sin `updated_at`. |
| Excepción `AuditoriaNoRegistrada` | `app/Excepciones/AuditoriaNoRegistrada.php` | Se lanza si el registro no se pudo guardar. |

## Cómo registrar una acción

Inyecta la acción y llámala **dentro de la misma `DB::transaction`** que el cambio. Así, si la auditoría falla, el cambio también se revierte y nunca queda un cambio sin registro (FR-032, FR-033).

```php
use App\Acciones\RegistrarEnAuditoria;
use Illuminate\Support\Facades\DB;

class EditarMenor
{
    public function __construct(private readonly RegistrarEnAuditoria $registrarEnAuditoria) {}

    public function ejecutar(Menor $menor, array $datos): void
    {
        DB::transaction(function () use ($menor, $datos): void {
            $menor->update($datos);
            $this->registrarEnAuditoria->ejecutar('menor.editado', $menor, $menor->getChanges());
        });
    }
}
```

Parámetros de `ejecutar(string $accion, ?Model $entidad = null, array $campos = [], ?User $usuario = null)`:

| Parámetro | Para qué |
|---|---|
| `$accion` | Qué pasó, con el formato `entidad.accion` (ver abajo). |
| `$entidad` | El modelo afectado. De él salen `entidad_tipo` (nombre corto de la clase), `entidad_id` y la lista de campos cifrados. Puede ser nulo. |
| `$campos` | Los campos que cambiaron (`$modelo->getChanges()`) o datos de contexto, como `['origen' => 'modo_demo']`. |
| `$usuario` | Quién actúa. Si es nulo, se usa la persona con sesión; si no hay sesión, queda nulo. |

La IP sale de la petición; en un comando de consola queda nula.

## Formato de las acciones

`entidad.accion`, en español, con minúsculas y guion bajo: `^[a-z_]+\.[a-z_]+$`. Ejemplos: `menor.consultado`, `evento.comenzado`, `cuenta.desactivada`, `ficha_medica.editada`.

Usa los nombres del glosario (`docs/glosario.md`). Una acción con otro formato lanza `InvalidArgumentException`: es un error de programación y lo detectan las pruebas.

## Campos cifrados

Si una clave de `$campos` tiene en `$entidad` un *cast* `encrypted` (o `encrypted:array`, `AsEncryptedCollection`…), se guarda solo su **nombre**, con el valor `null`. El dato sensible nunca llega a la bitácora (FR-034):

```json
{"nombre": "Sofía", "alergias": null}
```

Por eso siempre conviene pasar `$entidad`: sin ella, la acción no sabe qué campos son cifrados.

## Rol efectivo

`rol_efectivo` guarda el rol con el que actuó la persona en ese momento (`$usuario->rolEfectivo()`), no solo su rol de cuenta. En la 001 es siempre el rol de la cuenta. **La 003 (suplencias)** cambia `User::rolEfectivo()` para que, durante una suplencia, devuelva el rol que se está supliendo; la auditoría no necesita cambios.

## Qué pasa si falla

1. `RegistrarEnAuditoria` envuelve el error en `AuditoriaNoRegistrada` y lo relanza.
2. La transacción se revierte: el cambio no se guarda.
3. `bootstrap/app.php`:
   - deja en `storage/logs` solo "No se pudo registrar una acción en la auditoría." y la **clase** de la causa, nunca su mensaje (podría traer datos);
   - responde con `back()` y el aviso breve "No se pudo guardar · Ocurrió un error y no se guardó ningún cambio. Inténtalo de nuevo.", o con un 500 con ese texto si la petición espera JSON.

No atrapes `AuditoriaNoRegistrada` en tu código: deja que llegue a ese manejador.

## Reglas

- No escribas en `registros_auditoria` con `DB::table()` ni con `RegistroAuditoria::create()`: usa siempre la acción.
- No escribas datos personales ni de menores en `Log` (las pruebas de arquitectura prohíben `Log` en `app/`).
- No modifiques ni borres registros. Si algún día hay que depurar la bitácora, será con una decisión documentada.

## Catálogo de acciones

Cada funcionalidad agrega aquí las acciones que registra.

| Acción | Funcionalidad | Cuándo | `campos` |
|---|---|---|---|
| `sesion.iniciada` | 001 | Entrar con "Entrar como…" (`IniciarSesionDemo`) | `{"origen": "modo_demo"}` |
| `sesion.iniciada` | 002 | Iniciar sesión con correo y contraseña (`IniciarSesion`) | `{"origen": "contrasena"}` |
| `sesion.iniciada` | 002 | Al crear la cuenta de padre (`CrearCuentaDePadre`) | `{"origen": "registro"}` |
| `sesion.fallida` | 002 | Correo o contraseña incorrectos (`IniciarSesion`). Ligado a la cuenta si el correo existe; si no, sin usuario. | `null` (nunca el correo escrito ni la contraseña) |
| `sesion.bloqueada` | 002 | El límite de intentos de "Iniciar sesión" bloquea un correo e IP (evento `Lockout`; *listener* `AuditarBloqueoDeInicioDeSesion` → `RegistrarBloqueoDeInicioDeSesion`). Una vez por bloqueo. Ligado a la cuenta si el correo existe; si no, sin usuario. | `null` (nunca el correo escrito) |
| `sesion.cerrada` | 002 | "Cerrar sesión" (`CerrarSesion`; reemplaza a `CerrarSesionDemo` de la 001, también en el modo demo) | `null` |
| `cuenta.creada` | 002 | Crear cuenta de padre (`CrearCuentaDePadre`) | `{"rol": "padre"}` |
| `cuenta.creada` | 002 | Comando `administradora:crear` (`CrearCuentaDeAdministradora`), sin usuario | `{"rol": "administradora"}` |
| `correo.verificado` | 002 | Abrir el enlace del correo 1 (`VerificarCorreo`) | `null` |
| `contrasena.restablecida` | 002 | Crear la nueva contraseña con el correo 2 (`RestablecerContrasena`) | `null` |
| `contrasena.cambiada` | 002 | "Cambiar contraseña" en "Mi cuenta" (`CambiarContrasena`) | `null` |
| `cuenta.editada` | 002 | Cambiar nombre, apellidos o teléfono (`ActualizarDatosDeContacto`); sin cambios no se registra | Nombres de los campos que cambiaron, con valor `null`; nunca `email` |
| `correo.cambiado` | 002 | Cambiar el correo en "Mi cuenta" o en "Corregir mi correo" (`ActualizarDatosDeContacto`) | `null` (ni el correo anterior ni el nuevo) |
| `avisos.cambiados` | 002 | Activar o desactivar los avisos de nuevos eventos (`CambiarAvisos`) | `{"recibe_avisos": true\|false}` |

Ningún registro guarda contraseñas, correos, nombres ni teléfonos como valores.

## Cómo se prueba

- `tests/Feature/Auditoria/RegistrarEnAuditoriaTest.php`: datos guardados, campos cifrados (con `tests/Fixtures/ModeloConCifrado.php` y una tabla temporal), inmutabilidad y formato de la acción.
- `tests/Feature/Auditoria/AtomicidadTest.php`: con una falla forzada, el cambio se revierte, la persona ve el aviso genérico y el registro técnico no trae detalles.

Cuando una prueba necesite crear una tabla, usa `$table->temporary()`: en MySQL, un `CREATE TABLE` normal confirma la transacción con la que `RefreshDatabase` aísla cada prueba.
