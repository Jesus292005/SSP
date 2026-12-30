# Auditoría

La bitácora de auditoría guarda quién hizo qué, sobre qué y cuándo. Es la manera de responder "¿quién vio o cambió los datos de este menor?" (constitución, sección "Seguridad"). El contrato completo está en `specs/001-base-del-proyecto/contracts/auditoria.md`.

## Piezas

| Pieza | Ruta | Qué hace |
|---|---|---|
| Acción `RegistrarEnAuditoria` | `app/Acciones/RegistrarEnAuditoria.php` | **Única** forma de escribir en la bitácora. |
| Modelo `RegistroAuditoria` | `app/Models/RegistroAuditoria.php` | Un registro. Inmutable: `update` y `delete` lanzan `RegistroAuditoriaInmutable`. |
| Tabla `registros_auditoria` | migración `2026_12_15_000000_crear_registros_auditoria_table.php` | `user_id`, `rol_efectivo`, `accion`, `entidad_tipo`, `entidad_id`, `campos` (JSON), `ip` y `created_at`. Sin `updated_at`. |
| Enum `AccionAuditada` | `app/Enums/AccionAuditada.php` | Catálogo de acciones, con su nombre en español y su grupo (`GrupoDeAcciones`). 016. |
| Enum `ElementoAuditado` | `app/Enums/ElementoAuditado.php` | Tipos de elemento afectado y su texto cuando ya no existen. 016. |
| Interfaz `ConDatosPersonales` | `app/Models/ConDatosPersonales.php` | La implementan los modelos con datos personales. 016. |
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
| `$campos` | Los campos que cambiaron (`$modelo->getChanges()`; los personales se guardan sin valor) o datos de contexto, como `['origen' => 'modo_demo']`. |
| `$usuario` | Quién actúa. Si es nulo, se usa la persona con sesión; si no hay sesión, queda nulo. |

La IP sale de la petición; en un comando de consola queda nula.

## Formato de las acciones

`entidad.accion`, en español, con minúsculas y guion bajo: `^[a-z_]+\.[a-z_]+$`. Ejemplos: `menor.consultado`, `evento.comenzado`, `cuenta.desactivada`, `ficha_medica.editada`.

Usa los nombres del glosario (`docs/glosario.md`). Una acción con otro formato lanza `InvalidArgumentException`: es un error de programación y lo detectan las pruebas.

## Datos personales

La auditoría no se puede corregir ni borrar, y los datos personales sí deben poder borrarse. Por eso **nunca guarda el valor de un dato personal**, esté cifrado o no: solo el nombre del campo (016, FR-019).

`RegistrarEnAuditoria` lo hace por ti si el modelo implementa `ConDatosPersonales`:

```php
class Menor extends Model implements ConDatosPersonales
{
    public function camposPersonales(): array
    {
        return ['nombre', 'apellido_paterno', 'apellido_materno', 'fecha_nacimiento', 'escuela', 'direccion', /* … */];
    }
}
```

Así, el ejemplo de arriba guarda `{"nombre": null, "escuela": null}` aunque reciba los valores. **Todo modelo con datos personales debe implementarla**: ninguna prueba detecta si falta. Tampoco pases datos personales con una clave propia (`'quien_lo_trajo' => 'Ana Robles'`): la acción no puede reconocerlos.

## Campos cifrados

Si una clave de `$campos` tiene en `$entidad` un *cast* `encrypted` (o `encrypted:array`, `AsEncryptedCollection`…), se guarda solo su **nombre**, con el valor `null`. El dato sensible nunca llega a la bitácora (FR-034):

```json
{"autoriza_imagen": true, "alergias": null}
```

Por eso siempre conviene pasar `$entidad`: sin ella, la acción no sabe qué campos son cifrados.

## Rol efectivo

`rol_efectivo` guarda el rol con el que actuó la persona en ese momento (`$usuario->rolEfectivo()->value`), no solo su rol de cuenta. Desde la 003 vale `suplente` cuando actúa una persona de staff con una suplencia vigente (FR-033).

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

## La pantalla "Auditoría" (016)

`administracion.auditoria`, solo para la administradora (`RegistroAuditoriaPolicy`; la suplente recibe 403). Es de solo lectura y consultarla no deja registro.

- `ConsultarAuditoria` aplica los filtros y pagina; `DescribirRegistrosDeAuditoria` convierte cada registro en textos, y `NombrarElementosAuditados` busca los nombres con una consulta por tipo.
- Los filtros van en la dirección como identificadores y códigos, nunca como nombres.
- Sin `user_id`: con `rol_efectivo` es una cuenta eliminada; sin él y con IP, un intento sin cuenta; sin los dos, el sistema.

**Al agregar acciones nuevas:**

1. Agrega cada una a `AccionAuditada`, con su etiqueta y su grupo.
2. Si afecta a un modelo nuevo, agrégalo a `ElementoAuditado` y a `NombrarElementosAuditados::nombre()`.
3. Agrega a `lang/es/auditoria.php` los nombres de los campos y los valores fijos que guardes.

Los registros se conservan sin límite hasta que el aviso de privacidad defina un plazo.

## Catálogo de acciones

Cada funcionalidad agrega aquí las acciones que registra, y también a `AccionAuditada`: `CatalogoDeAccionesTest` falla si falta en uno de los dos lugares.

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
| `correo.cambiado` | 002 | Confirmar el correo pendiente (`ConfirmarCorreoPendiente`) o "Corregir mi correo" (`ActualizarDatosDeContacto`) | `null` (ni el correo anterior ni el nuevo) |
| `correo.cambio_solicitado` | 002 | Cambiar el correo en "Mi cuenta" (`ActualizarDatosDeContacto`); falta verificarlo | `null` |
| `correo.cambio_cancelado` | 002 | Descartar el correo pendiente (`CancelarCambioDeCorreo`): la persona lo cancela, otra cuenta ya lo usa o se restablece la contraseña | `{"motivo": "cancelado"\|"correo_en_uso"\|"contrasena_restablecida"}` |
| `avisos.cambiados` | 002 | Activar o desactivar los avisos de nuevos eventos (`CambiarAvisos`) | `{"recibe_avisos": true\|false}` |
| `cuenta.creada` | 003 | Invitar staff (`InvitarStaff`) | `{"rol": "staff"}` |
| `invitacion.enviada` | 003 | Invitar staff (`InvitarStaff`) | `{"expira_en": "<fecha>"}` |
| `invitacion.reenviada` | 003 | "Reenviar invitación" (`ReenviarInvitacion`) o cambiar el correo de una invitación (`EditarCuentaDeStaff`) | `{"expira_en": "<fecha>"}` |
| `invitacion.cancelada` | 003 | "Cancelar invitación" (`CancelarInvitacion`), con el id de la cuenta eliminada | `null` |
| `cuenta.activada` | 003 | "Crear contraseña y entrar" (`ActivarCuentaDeStaff`), por la persona de staff | `{"metodo": "contrasena"}` |
| `sesion.iniciada` | 003 | Al activar la cuenta (`ActivarCuentaDeStaff`) | `{"origen": "activacion"}` |
| `sesion.fallida` | 003 | Contraseña correcta con la cuenta de staff desactivada (`IniciarSesion`) | `{"motivo": "cuenta_desactivada"}` |
| `cuenta.editada` | 003 | "Editar" una cuenta de staff con cambios de nombre (`EditarCuentaDeStaff`); sin cambios no se registra | Nombres de los campos que cambiaron, con valor `null` |
| `correo.cambiado` | 003 | "Editar" con correo nuevo en una invitación sin aceptar (`EditarCuentaDeStaff`) | `null` |
| `contrasena.restablecimiento_enviado` | 003 | "Enviar correo para restablecer la contraseña" (`EnviarRestablecimientoDeContrasena`) | `null` |
| `cuenta.desactivada` | 003 | "Desactivar" (`DesactivarCuentaDeStaff`) | `{"sesiones_cerradas": <n>}` |
| `cuenta.reactivada` | 003 | "Reactivar" (`ReactivarCuentaDeStaff`) | `null` |
| `suplencia.otorgada` | 003 | "Dar permisos de administradora" (`DarPermisosDeAdministradora`) | `{"user_id": <id>, "inicio": "<fecha>", "fin": "<fecha>"}` |
| `suplencia.revocada` | 003 | "Quitar" (`QuitarSuplencia`) | `{"motivo": "quitada"}` |
| `suplencia.revocada` | 003 | Al desactivar la cuenta, una por cada suplencia programada o vigente (`DesactivarCuentaDeStaff`) | `{"motivo": "cuenta_desactivada"}` |
| `sesion.iniciada` | 004 | Entrar con Google (`EntrarConGoogle`) | `{"origen": "google"}` |
| `google.vinculado` | 004 | Primera entrada con Google de una cuenta existente (`EntrarConGoogle`), registro (`CrearCuentaDePadreConGoogle`) o activación (`ActivarCuentaDeStaff`) | `null` |
| `contrasena.anulada` | 004 | Vincular una cuenta cuyo correo nunca se verificó (`EntrarConGoogle`) | `{"motivo": "correo_sin_verificar", "sesiones_cerradas": <n>}` |
| `correo.verificado` | 004 | Google confirma el correo de una cuenta sin verificar (`EntrarConGoogle`) | `{"origen": "google"}` |
| `cuenta.creada` | 004 | Registro de padre con Google (`CrearCuentaDePadreConGoogle`); la sesión se registra con `{"origen": "registro"}` | `{"rol": "padre", "origen": "google"}` |
| `cuenta.activada` | 004 | Activar la cuenta de staff con Google (`ActivarCuentaDeStaff`) | `{"metodo": "google"}` |
| `sesion.fallida` | 004 | Rechazo al entrar con Google (`EntrarConGoogle`); sin usuario si no hay cuenta | `{"origen": "google", "motivo": "cuenta_desactivada"\|"invitacion_sin_aceptar"\|"sin_cuenta"\|"otra_cuenta_de_google"}` |
| `evento.creado` | 007 | Crear un evento (`CrearEvento`) | Los datos iniciales del evento |
| `evento.editado` | 007 | "Editar" con al menos un cambio (`EditarEvento`); sin cambios no se registra | `{"<campo>": {"antes": …, "despues": …}}`, solo de los que cambiaron |
| `evento.eliminado` | 007 | "Eliminar" un borrador (`EliminarEvento`), con el id del evento borrado | `{"nombre": "…", "fecha": "…"}` |
| `evento.inscripciones_abiertas` | 007 | Abrir inscripciones, desde la lista o al guardar (`AbrirInscripciones`) | `null` |
| `evento.cancelado` | 007 | "Cancelar evento" (`CancelarEvento`) | `{"mensaje": "…"}` |
| `evento.staff_asignado` | 007 | Una por cada persona asignada (`SincronizarStaffDelEvento`; también al invitar con eventos) | `{"user_id": <id>}` |
| `evento.staff_quitado` | 007 | Una por cada persona quitada (`SincronizarStaffDelEvento`) o al desactivar su cuenta (`DesactivarCuentaDeStaff`) | `{"user_id": <id>}`, con `"motivo": "cuenta_desactivada"` en el segundo caso |

Ningún registro guarda contraseñas, correos, teléfonos ni nombres de personas como valores. Los de eventos sí guardan los datos del evento (nombre, lugar, horario…), que no son personales; nunca los códigos de entrada y salida. Tampoco se guarda el `google_id`, y no se registran las cancelaciones ni las fallas de Google.

## Cómo se prueba

- `tests/Feature/Auditoria/RegistrarEnAuditoriaTest.php`: datos guardados, campos cifrados (con `tests/Fixtures/ModeloConCifrado.php` y una tabla temporal), inmutabilidad y formato de la acción.
- `tests/Feature/Auditoria/DatosPersonalesEnAuditoriaTest.php` y `CatalogoDeAccionesTest.php` (016): datos personales sin valor y acciones con nombre.
- `tests/Feature/Auditoria/ConsultarAuditoriaTest.php`, `FiltrosDeAuditoriaTest.php` y `HistoriaDeUnElementoTest.php` (016): la pantalla.
- `tests/Feature/Auditoria/AtomicidadTest.php`: con una falla forzada, el cambio se revierte, la persona ve el aviso genérico y el registro técnico no trae detalles.

Cuando una prueba necesite crear una tabla, usa `$table->temporary()`: en MySQL, un `CREATE TABLE` normal confirma la transacción con la que `RefreshDatabase` aísla cada prueba.
