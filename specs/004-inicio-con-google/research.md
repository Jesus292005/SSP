# Investigación: Inicio con Google

**Fecha**: 2026-12-18 · **Especificación**: [spec.md](spec.md)

Se revisaron el código de la rama `003-staff-y-suplencias` (commit `feea061`), la documentación de Socialite en Laravel Boost, el código de `laravel/socialite` v5.33.0 y la documentación de Google. El 2026-12-29 se repasó contra `main`, con la 003 y la 007 integradas, y contra el diseño del issue #11.

## 1. Biblioteca

**Decisión**: `laravel/socialite` `^5.33`, la única dependencia nueva. Ya está aprobada en la tabla del stack de la constitución.

**Por qué**: v5.33.0 (2026-11-11) pide PHP `^8.2` e `illuminate/*` `^12.0|^13.0`. Trae el proveedor de Google y `Socialite::fake()` para las pruebas. Instala además `firebase/php-jwt`, `league/oauth1-client` y `phpseclib/phpseclib`, que se anotan en `docs/manual-tecnico/dependencias.md`.

**Alternativas descartadas**: hacer el flujo a mano (más código de seguridad propio) y la biblioteca de JavaScript de Google (agrega un script externo).

## 2. Cómo se habla con Google

**Decisión**:

- Alcances por defecto de Socialite: `openid`, `profile` y `email`. No se pide nada más (FR-002).
- `->with(['prompt' => 'select_account'])` muestra siempre el selector (FR-002a).
- `->enablePKCE()` y el `state` de Socialite protegen el regreso. `user()` saca el `state` de la sesión al usarlo: un regreso alterado, repetido o de otro navegador lanza `InvalidStateException` (FR-003).
- El proceso empieza con un **formulario POST con CSRF**, no con un enlace, porque escribe en la sesión.
- La respuesta que redirige a Google lleva `Referrer-Policy: no-referrer`, para que la dirección de la invitación no llegue a Google (FR-025).
- Se usan `sub`, `email`, `email_verified`, `given_name` y `family_name`. Los tokens y la foto se descartan. `email_verified` se lee con `filter_var(..., FILTER_VALIDATE_BOOLEAN)`, porque Google lo documenta también como texto.
- La petición a Google tiene un límite de 10 segundos (`services.google.guzzle`).

**Por qué**: Google indica que la cuenta se identifica por `sub` y nunca por el correo, que puede cambiar.

## 3. Datos temporales

**Decisión**: dos claves en la sesión, que maneja `App\Google\ProcesoConGoogle`:

| Clave | Contenido | Se borra |
|---|---|---|
| `google.proceso` | Origen (`iniciar_sesion`, `registro` o `activacion`) y, al activar, el id de la invitación y su dirección firmada | Al regresar de Google o al empezar otro proceso |
| `google.registro` | `google_id`, correo, nombre y apellidos que esperan en "Completa tus datos" | Al crear la cuenta, al empezar otro proceso o al vencer la sesión |

**Por qué**: la sesión ya vence a los 60 minutos y está en la base de datos, así que cumple FR-018 sin tablas ni tareas programadas. No se cifra aparte: la sesión ya guarda hoy lo escrito en los formularios (`old()`) y la última dirección visitada.

**Alternativas descartadas**: una tabla de registros pendientes (habría que limpiarla) y campos ocultos (la persona podría cambiar el `google_id`).

## 4. Entrar y vincular

**Decisión**: la acción `EntrarConGoogle` resuelve todo en una transacción, con la fila de la cuenta bloqueada (`lockForUpdate`). El orden es:

1. Busca por `google_id`; si no hay, por correo normalizado.
2. Sin cuenta: desde "Iniciar sesión" audita y rechaza; desde "Crea tu cuenta" devuelve `null` y el controlador guarda el registro pendiente.
3. `! $cuenta->puedeEntrar()` (staff que no está activa, §5): rechaza (desactivada o invitación sin aceptar).
4. Encontrada por correo pero con otro `google_id`: rechaza.
5. Encontrada por correo y sin verificar: vincula, anula la contraseña, cambia `remember_token`, borra el token de recuperación, cierra todas sus sesiones y verifica el correo (FR-014a).
6. Encontrada por correo y verificada: vincula.
7. Audita `sesion.iniciada`.

Una cuenta vinculada siempre está verificada: al vincular se verifica, y desde el issue #11 cambiar el correo no quita la verificación.

Los rechazos se auditan en su propia transacción y **después** se lanza `EntradaConGoogleRechazada` con un `MotivoDeRechazoConGoogle`. Es el patrón de `IniciarSesion`: si se lanzara dentro, se perdería el registro.

El controlador inicia la sesión después del *commit*, la regenera y responde con `RespuestaInicioDeSesion`, que ya resuelve la página intentada y el rol efectivo. No se pasa `remember`.

**Diferencia con el aviso de la 003**: sugería lanzar `CuentaDesactivada`. Se usa una sola excepción con motivos, porque aquí hay cuatro, y se conserva el mismo texto (`auth.desactivada`) y el mismo motivo en la auditoría.

## 5. Un solo lugar decide quién puede entrar (FR-034)

**Problema** (comentario del PR #10): `IniciarSesion` rechaza solo a la staff desactivada; la invitada no entra únicamente porque no tiene contraseña. El Gate `acceder-como-rol` y `RestablecerContrasena` no revisan el estado. Con Google hay otra forma de entrar y ese descuido se vuelve aprovechable.

**Decisión**: `User::puedeEntrar(): bool` devuelve `$this->rol !== Rol::Staff || $this->esStaffActiva()`. Lo usan:

- `IniciarSesion`: con la contraseña correcta, la desactivada sigue recibiendo `CuentaDesactivada`; cualquier otra que no pueda entrar, el mensaje genérico.
- `EntrarConGoogle` (§4).
- `RestablecerContrasena` y `NuevaContrasenaController`: un enlace pedido antes de desactivar la cuenta se trata como no válido.
- El Gate `acceder-como-rol`, como segunda barrera. No agrega consultas.
- `User::sendPasswordResetNotification()`, en lugar de su condición propia.

**Alternativa descartada**: un *middleware* que lo revise en cada petición. Ya se descartó en la 003 (research §3), porque desactivar cierra las sesiones; el Gate cubre las páginas por rol.

El issue #11 hizo innecesaria la columna `tuvo_correo_verificado` que proponía esta sección.

## 6. Activar staff con Google

**Decisión**: `ActivarCuentaDeStaff::ejecutar()` acepta una contraseña **o** un `google_id`, y conserva sus bloqueos y comprobaciones. El método de activación sale de cuál recibió.

El controlador de la 003 gana `continuarConGoogle`, que repite sus comprobaciones (firma, huella, vencimiento y estado) y guarda en la sesión el **id** de la invitación. Al regresar, la acción vuelve a revisar todo con las filas bloqueadas. Reenviar borra la invitación anterior, así que su id ya no existe y se muestra "Este enlace ya no es válido".

Se rechaza sin consumir la invitación si el correo de Google no es el de la cuenta, o si esa cuenta de Google ya está vinculada a otra (FR-011). Este segundo caso no tiene escenario propio: su mensaje invita a crear una contraseña.

**Alternativa descartada**: una segunda acción de activación. Repetiría la lógica de bloqueos, que es la parte delicada.

## 7. Registro de padres

**Decisión**: `CrearCuentaDePadreConGoogle`, aparte de `CrearCuentaDePadre`, porque no hay contraseña ni correo 1. No dispara `Registered`. El `google_id` y el correo salen de la sesión, nunca del formulario.

- `given_name` va a "Nombre(s)" y `family_name` completo a "Apellido paterno", con una ayuda que pide separarlos. No se dividen solos porque hay apellidos compuestos ("de la Cruz").
- La ruta usa el limitador `crear-cuenta` de la 002 sin cambios: al ser el mismo limitador y la misma clave por IP, los envíos se cuentan juntos (FR-030a) y el issue #8 se resuelve en un solo lugar.
- Los índices únicos de `email` y `google_id` evitan duplicados. `UniqueConstraintViolationException` se convierte en un mensaje que invita a iniciar sesión.

## 8. Contraseña para cuentas que no tienen

**Decisión**:

- "Mi cuenta" muestra "Crear contraseña" si `tieneContrasena()` es falso. El botón llama a `EnviarEnlaceParaCrearContrasena`, que usa el *broker* de Laravel (un correo por minuto) y el limitador `recuperar-contrasena` (6 por hora por IP).
- `ActualizarDatosDeContactoRequest` rechaza cambiar el correo sin contraseña. `CambiarContrasenaRequest` ya rechaza, porque `current_password` falla con una contraseña nula.
- `password.reset` y `password.update` salen del grupo `guest` (FR-019a). `password.request` y `password.email` se quedan.
- El controlador revisa primero el enlace. Si es válido y hay sesión de otra cuenta, al abrir y al guardar, redirige a `rutaInicio()` con un aviso informativo, como `ActivarCuentaController`, sin llamar a la acción ni gastar el enlace.
- Con la sesión de la misma cuenta, el controlador cierra e invalida la sesión del navegador **antes** de redirigir. Borrar filas de `sessions` no basta: el aviso de éxito se escribiría en una sesión borrada y se perdería.
- "El enlace venció o ya se usó" cambia su botón cuando hay sesión, porque pedir otro enlace sigue siendo solo sin sesión.

## 9. Mensajes

**Decisión**: los rechazos se muestran en un bloque fijo (`<x-rechazo-google>`), no en los avisos breves. Los avisos breves desaparecen a los 5 segundos y no admiten enlaces, y FR-010 pide un enlace a "Crea tu cuenta". Cancelar o un error de Google sí usan un aviso breve.

## 10. Errores de Google

**Decisión**: todo lo que falle al leer la respuesta se convierte en `GoogleNoDisponible`, y la persona regresa a la pantalla de origen. `bootstrap/app.php` registra un texto fijo y la clase de la causa, nunca su mensaje, que puede traer códigos o correos. Cancelar (`error=access_denied`) no se registra.

## 11. Configuración

**Decisión**: `GOOGLE_CLIENT_ID` y `GOOGLE_CLIENT_SECRET` en `.env`, leídos en `config/services.php`. `App\Google\Google::estaConfigurado()` exige los dos, como `ModoDemo::estaActivo()`. Sin ellos no se muestran el botón ni sus textos, y las rutas de Google responden 404 (FR-002c).

La dirección de regreso es relativa (`/google/regreso`) y Socialite la completa con `APP_URL`, no con la dirección que abrió el navegador.

## 12. Direcciones de regreso y celulares

Reglas de Google para la dirección de regreso: HTTPS, salvo `localhost`; no puede ser una IP, salvo la de `localhost`; y el dominio debe terminar en un sufijo público.

- **Computadora**: `https://localhost/google/regreso` funciona.
- **Celular**: `https://192.168.x.x` **no sirve**. Haría falta un dominio que apunte a la IP local, con su certificado.

**Decisión (2026-12-18)**: no se configura un dominio. "Continuar con Google" se prueba solo en la computadora; en los celulares se prueba el resto con correo y contraseña.

## 13. Modo de prueba del proyecto de Google

El modo "Testing" limita a 100 personas registradas, **pero** Google exceptúa a las aplicaciones que solo piden `openid`, `email` y `profile`, que es nuestro caso: entra cualquier persona, con una pantalla de advertencia. Para desarrollar basta ese modo; para uso real conviene publicarlo.

Los administradores de Google Workspace pueden restringir aplicaciones externas. Por eso la prueba con una cuenta UABC sigue pendiente.

## 14. Pruebas

**Decisión**: `Socialite::fake('google', User::fake([...]))` con `email_verified`, `given_name` y `family_name` en los atributos, y un *closure* que lanza excepciones para simular fallas. El `state` alterado o repetido se prueba con el proveedor real, que falla antes de llamar a Google. Ninguna prueba usa la red.

## Riesgo aceptado

Con P2: A, la vinculación confía en el correo que Google dice haber verificado. Si una cuenta de Google usa un correo de otro proveedor que después cambió de dueño, la persona anterior podría vincularse. Es poco probable con `gmail.com` y UABC. El equipo lo aceptó al elegir vincular sin pedir la contraseña; si se quiere cerrar, habría que pedirla para correos de otros proveedores.

## Fuentes

- [Código de laravel/socialite](https://github.com/laravel/socialite) y [su documentación](https://github.com/laravel/docs/blob/13.x/socialite.md)
- [Reglas de las direcciones de regreso](https://developers.google.com/identity/protocols/oauth2/web-server)
- [OpenID Connect de Google](https://developers.google.com/identity/openid-connect/openid-connect)
- [Modo de prueba y publicación](https://developers.google.com/identity/protocols/oauth2/production-readiness/overview)
