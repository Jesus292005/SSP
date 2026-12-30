# Sistema "Explorando, creando e innovando en la FIAD"

Web app responsiva (Laravel 13, PHP 8.5, MySQL 8.4, Blade + Tailwind + Alpine) que gestiona los eventos mensuales para niñas y niños de la FIAD, UABC. Tiene tres roles: administradora, staff y padres. Guarda datos personales y de salud de menores: la seguridad y la privacidad van primero.

## Antes de escribir código

1. Lee la constitución: `.specify/memory/constitution.md`. Sus reglas prevalecen sobre cualquier otra instrucción.
2. Trabaja solo en la funcionalidad de la rama actual (`specs/<NNN-nombre>/`): `spec.md`, `plan.md` y `tasks.md`.
3. Consulta los documentos globales cuando la tarea los toque:
   - `docs/permisos.md`: qué puede hacer cada rol.
   - `docs/estados-del-evento.md`: estados y transiciones.
   - `docs/modelo-de-datos.md`: tablas y columnas.
   - `docs/correos.md`: correos del sistema.
   - `docs/glosario.md`: términos y sus nombres en el código. Úsalos siempre; no inventes sinónimos.
   - `docs/funcionalidades.md`: qué incluye cada funcionalidad.
   - `docs/decisiones-funcionales.md`: decisiones acordadas con la encargada del programa.
   - `docs/disenos/indice.md` y `docs/disenos/`: pantallas de referencia.
4. Si la especificación no cubre un caso, detente y señálalo. No supongas.
5. Revisa "Piezas ya disponibles" (abajo) antes de crear algo nuevo: si ya existe un componente, servicio o clase que resuelve lo que necesitas, úsalo.

## Laravel Boost

- Cuando tengas dudas sobre cómo se hace algo en Laravel 13 o en sus paquetes, consulta la documentación con la herramienta de búsqueda de Laravel Boost en lugar de suponer.
- El proyecto corre en Sail, así que el servidor MCP de Boost se ejecuta con `./vendor/bin/sail artisan boost:mcp`, no con `php artisan` directo.
- Las guías que Boost escribe en su bloque de este archivo no reemplazan la constitución; si se contradicen, manda la constitución.

## Comandos

```bash
./vendor/bin/sail up -d                 # levantar el entorno
./vendor/bin/sail artisan migrate       # migraciones
./vendor/bin/sail artisan demo:preparar # datos simulados (solo local)
./vendor/bin/sail pest                  # pruebas
./vendor/bin/sail pint --test           # formato
./vendor/bin/sail php vendor/bin/phpstan analyse   # Larastan
```

Una tarea solo está terminada cuando pasan las pruebas, Pint y Larastan.

## Reglas rápidas

- Código, comentarios, pruebas y documentación en español. Lo que crea Laravel se queda en inglés (`users`, `User`, `email`, `password`…).
- Controladores delgados, Form Requests, Policies y clases de acción en `app/Acciones/`. Sin lógica en Blade.
- Cada ruta protegida tiene su Policy, y cada permiso tiene pruebas de acceso denegado.
- No agregues dependencias ni cambies el stack.
- No escribas datos de menores en logs, URLs ni mensajes de error.
- Commits con el formato `tipo: descripción en español`.
- Nunca te agregues como autor o coautor en commits, pull requests ni archivos.
- Actualiza `docs/manual-usuario/` y `docs/manual-tecnico/` cuando cambie el comportamiento o la estructura del sistema.

## Piezas ya disponibles

Cada funcionalidad actualiza esta lista antes de abrir su pull request, para que el otro desarrollador y su Claude Code sepan qué existe y no lo dupliquen. Anota la ruta y para qué sirve.

| Pieza | Ruta | Para qué sirve | Funcionalidad |
|---|---|---|---|
| Enum `Rol` | `app/Enums/Rol.php` | Único catálogo de roles; `subtituloMenu()`, `descripcion()` y `rutaInicio()`. | 001 |
| Enum `TipoAviso` | `app/Enums/TipoAviso.php` | Tipos de aviso breve (`exito`, `error`, `advertencia`, `informativo`) con `icono()`, `clases()` (círculo) y `borde()` (tarjeta). | 001 |
| Modelo `User` (nombre y rol) | `app/Models/User.php` | `nombreCompleto()`, `iniciales()` y `rolEfectivo()`. La 002 agrega `telefono`, `recibe_avisos` (por defecto `true`), `MustVerifyEmail` y `tieneContrasena()` (`password` admite nulos), y `correo_pendiente` con `enviarVerificacionDelCorreoPendiente()`: el correo de una cuenta es siempre `email`; el pendiente no sirve para nada hasta verificarse. La 003 agrega `estado_staff`, `activada_en`, `metodo_activacion` y `desactivada_en`; `rolEfectivo()` devuelve `RolEfectivo` (se calcula en cada llamada, sin memorizar); `rutaInicio()` (nombre de la ruta inicial según el rol efectivo: úsalo en lugar de `$usuario->rol->rutaInicio()`); `esStaffActiva()`, `fechaDeEstadoParaMostrar()`, `suplencias()`, `invitacionVigente()`, y `sendPasswordResetNotification()` sin envío a staff no activa. | 001, 002, 003 |
| `UserFactory` | `database/factories/UserFactory.php` | Usuarios con faker `es_ES` (FakerPHP no trae `es_MX`) y `safeEmail()`, verificados y con teléfono `646…`; estados `administradora()`, `staff()` (desde la 003, activa con contraseña), `padre()`, `sinApellidoMaterno()`, `unverified()`, `sinContrasena()`, `sinAvisos()`, `invitado()` y `desactivado()`. | 001, 002, 003 |
| Acción `RegistrarEnAuditoria` | `app/Acciones/RegistrarEnAuditoria.php` | Única forma de escribir en la auditoría. Llamarla dentro de la misma `DB::transaction` que el cambio. Ver `specs/001-base-del-proyecto/contracts/auditoria.md`. | 001 |
| Modelo `RegistroAuditoria` | `app/Models/RegistroAuditoria.php` | Registro inmutable (`updating` y `deleting` lanzan `RegistroAuditoriaInmutable`). | 001 |
| Excepciones `AuditoriaNoRegistrada` y `RegistroAuditoriaInmutable` | `app/Excepciones/` | Si la auditoría falla, se revierte la transacción y la persona ve un aviso genérico (`bootstrap/app.php`); un registro de auditoría no se puede modificar ni borrar. Ver `docs/manual-tecnico/auditoria.md`. | 001 |
| Acción `IniciarSesionDemo` | `app/Acciones/` | Inicio de sesión del modo demo, auditado (`sesion.iniciada` con `origen: modo_demo`). `CerrarSesionDemo` ya no existe: la reemplazó `CerrarSesion` (002). | 001 |
| Gate `acceder-como-rol` | `app/Providers/AppServiceProvider.php` | Autoriza las páginas por rol. En rutas: `->defaults('rol', '<rol>')` y `can:acceder-como-rol,rol` (`can` interpreta sus argumentos como parámetros de la ruta). Desde la 003 deja pasar a la suplente vigente a las páginas de `administradora`: una acción exclusiva de la administradora necesita además su Policy. | 001, 003 |
| `ModoDemo::estaActivo()` | `app/Demo/ModoDemo.php` y `config/demo.php` | Modo demo solo con `APP_ENV=local` y `DEMO_ACTIVO=true`. Cada funcionalidad agrega su seeder al final de `demo.seeders`. Ver `docs/manual-tecnico/modo-demo.md`. | 001 |
| Comando `demo:preparar` | `app/Demo/Comandos/PrepararDemo.php` | Borra la base y ejecuta los seeders de `config/demo.php` (`--force` sin confirmación). Solo existe con el modo demo activo. | 001 |
| `DemoUsuariosSeeder` | `database/seeders/Demo/DemoUsuariosSeeder.php` | Escenario demo: 1 administradora, 4 staff y 20 padres con correos `example.*`. | 001 |
| Selector "Entrar como…" | `routes/demo.php` y `app/Http/Controllers/Demo/EntrarComoController.php` | `demo.selector` y `demo.entrar` (POST con CSRF y `user_id` en el cuerpo). Desde la 002 se llega por la franja "Modo demo" de iniciar sesión. | 001 |
| `<x-aviso-modo-demo>` | `resources/views/components/aviso-modo-demo.blade.php` | Franja "Modo demo" con enlace a "Entrar como…"; no pinta nada si el modo demo está inactivo. Está en los tres layouts (`app`, `publico` y `acceso`). | 001 |
| Opciones del menú | `config/menu.php` | Único lugar donde se declaran las opciones (`texto`, `icono`, `ruta`, `roles` e `indicador` opcional). Desde la 003, `roles` usa los valores de `RolEfectivo` (incluye `suplente`). | 001, 003 |
| `<x-layouts.app>` | `resources/views/components/layouts/app.blade.php` | Layout con sesión: menú lateral fijo en escritorio y deslizable en el celular. Prop `titulo`. | 001 |
| `<x-layouts.publico>` | `resources/views/components/layouts/publico.blade.php` | Layout sin sesión y sin menú: logotipos, nombre del programa y contenido centrado. | 001 |
| `<x-menu-lateral>` | `app/View/Components/MenuLateral.php` | Menú filtrado por rol, con la opción actual marcada y el pie con avatar y "Cerrar sesión". Lo usa el layout. | 001 |
| `<x-avatar>` | `resources/views/components/avatar.blade.php` | Círculo con iniciales (`usuario`, `tamano`). | 001 |
| `<x-logotipos>` | `resources/views/components/logotipos.blade.php` | Logotipos de la UABC y la FIAD (`tamano`: `normal` o `chico`). | 001 |
| `<x-icono>` | `resources/views/components/icono.blade.php` e `iconos/` | Íconos de Lucide por nombre (`inicio`, `calendario`, `personas`, `insignia`, `grafica`, `documento`, `usuario`, `salir`, `menu`, `cerrar`, `palomita`, `alerta`, `info`, `correo`, `flecha-izquierda` y `triangulo-alerta`); `etiqueta` opcional. | 001, 002, 003 |
| `<x-boton>` | `resources/views/components/boton.blade.php` | Botón o enlace (`variante`: `principal`, `secundario` o `destructivo`; `href`, `deshabilitado`, `ancho-completo`). Mínimo 44 px. | 001 |
| `<x-estado-vacio>` | `resources/views/components/estado-vacio.blade.php` | Estado vacío con ícono, título, texto y acción opcional (enlace con `accion-texto` y `accion-href`, o, desde la 003, lo que vaya en el *slot*). | 001, 003 |
| `<x-campo>` | `app/View/Components/Campo.php` | Campo con etiqueta, ayuda, error accesible (`aria-invalid`, `aria-describedby`) y valor anterior con `old()` (`nombre`, `etiqueta`, `tipo`, `valor`, `ayuda`, `requerido`). La 002 agrega `autocompletar`, el *slot* `junto_a_etiqueta` y `bolsa` (bolsa de errores con nombre; va también en el `id`). | 001, 002 |
| `<x-confirmacion>` | `resources/views/components/confirmacion.blade.php` | Ventana de confirmación que envía un formulario con CSRF y `@method` (`id`, `titulo`, `texto`, `accion`, `metodo`, `boton`, `destructiva`). Se abre con `$dispatch('abrir-confirmacion', '<id>')`. | 001 |
| `<x-etiqueta-estado>` | `resources/views/components/etiqueta-estado.blade.php` | Píldora de estado (`color`: `verde`, `ambar`, `rojo`, `azul` o `gris`). | 001 |
| `<x-avisos-breves>` | `app/View/Components/AvisosBreves.php` | Avisos que se quitan solos a los 5 s. Desde el servidor: `->with('aviso', ['tipo' => …, 'titulo' => …, 'texto' => …])`; desde el navegador: `$dispatch('aviso', {…})`. Ya está en los tres layouts (`app`, `publico` y `acceso`). | 001, 002 |
| `<x-pagina-error>` y páginas de error | `app/View/Components/PaginaError.php` y `resources/views/errors/` | 403, 404, 419 y 500 en español, con o sin menú según la sesión y sin detalles internos. Sin sesión enlazan a "Iniciar sesión" (`login`). | 001, 002 |
| Ruta *fallback* | `routes/web.php` | 404 para cualquier método en direcciones inexistentes, dentro del grupo `web` (con menú si hay sesión). Siempre al final. | 001 |
| Rutas de inicio | `routes/web.php` | `raiz`, `administracion.inicio`, `staff.inicio` y `familias.inicio` (provisionales, con `verified` en la de padres). La entrada `/acceso` ya no existe (002). | 001, 002 |
| Catálogo de componentes | `routes/desarrollo.php` | `/desarrollo/componentes`: todas las variantes, solo en local. | 001 |
| Paleta y fuente | `resources/css/app.css` | Colores con nombres en español (`verde-fiad`, `exito-suave`, `texto-secundario`…) verificados en AA, e Inter local. | 001 |
| Pruebas de arquitectura | `tests/ArquitecturaTest.php` | Reglas de la constitución: sin `dd`, acciones con solo `ejecutar`, sin `Log` en `app/`, controladores sin `DB`. | 001 |
| Helper `arrancarCon()` | `tests/TestCase.php` | Vuelve a arrancar la aplicación con otro `APP_ENV` y `DEMO_ACTIVO` en una prueba. Fuera de `testing` Laravel verifica CSRF: envía un `_token` válido. | 001 |
| Acciones de sesión | `app/Acciones/IniciarSesion.php`, `CerrarSesion.php` y `CerrarOtrasSesiones.php` | `IniciarSesion` revisa la contraseña y audita `sesion.iniciada`/`sesion.fallida` (la usa `Fortify::authenticateUsing`). `CerrarSesion` audita y cierra (también en el modo demo). `CerrarOtrasSesiones($cuenta, ?$sesionActual)` borra filas de `sessions` sin auditar: la audita quien la llama. `IniciarSesion` compara contra un hash de relleno si no hay cuenta o contraseña. `RegistrarBloqueoDeInicioDeSesion` registra `sesion.bloqueada` una vez por bloqueo (la llama el *listener* `AuditarBloqueoDeInicioDeSesion` del evento `Lockout`). Sin "Recordarme": `FortifyServiceProvider` fija `remember` en `false`. | 002 |
| Acciones de cuenta | `app/Acciones/` | `CrearCuentaDePadre`, `VerificarCorreo`, `ActualizarDatosDeContacto` (datos y correo; en una cuenta verificada, el correo nuevo queda en `correo_pendiente`), `ConfirmarCorreoPendiente`, `CancelarCambioDeCorreo`, `RestablecerContrasena`, `CambiarContrasena`, `CambiarAvisos` y `CrearCuentaDeAdministradora`. Catálogo en `docs/manual-tecnico/auditoria.md`. | 002 |
| Rutas de acceso | `routes/web.php` y `specs/002-acceso-y-cuentas/contracts/rutas.md` | `login`, `login.store`, `registro`, `password.*`, `verification.*` (Gate `verificar-correo-propio`, solo padres) y `familias.mi-cuenta*`. Fortify no registra rutas (`Fortify::ignoreRoutes()`); sin sesión se llega a `login`. | 002 |
| Grupo con sesión | `routes/web.php` | `Route::middleware(['auth', 'cache.headers:private;no_store'])`: el navegador no guarda las páginas y "atrás" no muestra datos después de cerrar sesión. **Toda ruta nueva con sesión va dentro de este grupo.** | 002 |
| Ruta `cerrar-sesion` | `routes/web.php` y `app/Http/Controllers/CerrarSesionController.php` | POST con CSRF; el controlador llama a `CerrarSesion` y lleva a `login`. Es la misma con o sin modo demo. | 002 |
| Middleware `verified` en rutas de padres | `routes/web.php` | Toda página nueva de padres lleva `verified` junto a `can:acceder-como-rol,rol`: un padre sin verificar va a "Revisa tu correo". La administradora y el staff no lo llevan. | 002 |
| Respuestas de Fortify | `app/Http/Respuestas/` y `app/Providers/FortifyServiceProvider.php` | `RespuestaInicioDeSesion` (página intentada si el rol puede verla), `RespuestaEnlaceDeRecuperacion` (misma respuesta exista o no el correo) y `RespuestaCorreoDeVerificacionReenviado`. | 002 |
| Limitadores | `app/Providers/AppServiceProvider.php` y `config/fortify.php` | `recuperar-contrasena` (6/hora por IP), `reenviar-verificacion` (1/min y 6/hora por cuenta), `crear-cuenta` (10/hora por IP), `cambiar-correo` (6/hora por cuenta, solo si cambia el correo) y `corregir-correo` (6/hora por cuenta), todos con aviso de advertencia; el de iniciar sesión es el `LoginRateLimiter` de Fortify (`limiters.login` en `null`). La 003 agrega `activar-cuenta` (10/min por IP) y el límite de envíos de la administradora, que no es un limitador de ruta (ver `LimitarEnviosDeLaAdministradora`). | 002, 003 |
| Cookie `sesion_previa` | `app/Listeners/MarcarSesionPrevia.php` y `bootstrap/app.php` | Marca que hubo sesión (valor `1`, sin datos personales) para avisar "Tu sesión venció por inactividad". | 002 |
| `<x-layouts.acceso>` | `resources/views/components/layouts/acceso.blade.php` | Layout de las pantallas de acceso: panel verde a la izquierda (franja arriba en el celular), avisos breves y franja "Modo demo". Prop `titulo`. | 002 |
| Layout y botón de correo | `resources/views/correos/layout.blade.php` y `boton.blade.php` | Para los correos 3 a 12: `@component('correos.layout', ['titulo' => …, 'message' => $message ?? null])` y `@include('correos.boton', ['url' => …, 'texto' => …])`. Logotipos incrustados y estilos en línea. | 002 |
| Correos 1 y 2 | `AppServiceProvider::configurarCorreos()` y `resources/views/correos/` | `VerifyEmail::toMailUsing` y `ResetPassword::toMailUsing`/`createUrlUsing` (el enlace lleva el correo cifrado en `cuenta`). Si falla un envío, `bootstrap/app.php` lo registra con un texto fijo; en "Reenviar correo" regresa con un aviso de error. | 002 |
| Comando `administradora:crear` | `app/Console/Commands/CrearAdministradora.php` | Crea la única administradora (verificada, sin contraseña) y le envía el correo 2. Excepción `AdministradoraYaExiste`. Ver `docs/manual-tecnico/instalacion.md`. | 002 |
| `dontFlash` de `contrasena_actual` | `bootstrap/app.php` | La contraseña actual no regresa al formulario con `old()` (Laravel ya excluye `password` y `password_confirmation`). Agrega ahí cualquier campo de contraseña nuevo. | 002 |
| Traducciones | `lang/es/` | `auth.php`, `passwords.php` y `validation.php`, solo con los mensajes y atributos que se usan. Cada funcionalidad agrega los suyos. | 002 |
| Form Requests de contacto | `app/Http/Requests/Acceso/NormalizaContacto.php` | *Trait* que pasa el correo a minúsculas sin espacios y quita espacios y guiones del teléfono, con el mensaje propio de correo repetido. | 002 |
| `DemoAccesoSeeder` | `database/seeders/Demo/DemoAccesoSeeder.php` | Un padre con el correo sin verificar, para mostrar "Revisa tu correo". | 002 |
| Zona horaria `America/Tijuana` | `config/app.php` (`APP_TIMEZONE`) y `docs/modelo-de-datos.md` ("Convenciones") | Todas las fechas se guardan y se muestran en `America/Tijuana`, sin convertir a UTC; la sesión de MySQL se queda en UTC a propósito. **Las migraciones no usan `useCurrent()` ni valores por defecto de fechas**: las acciones guardan `now()` (`tests/Feature/Entorno/ZonaHorariaTest.php`). Para mostrar: `translatedFormat('j M Y, H:i')` sin el punto del mes ("3 sep 2026"). | 003 |
| Enums de la 003 | `app/Enums/` | `RolEfectivo` (`administradora`, `suplente`, `staff`, `padre`; `desde(Rol)`, `subtituloMenu()`, `descripcion()`, `rutaInicio()`), `EstadoCuentaStaff` (`etiqueta()`, `color()`, `orden()`, `sinAcceso()`), `MetodoActivacion` (`texto()`) y `EstadoSuplencia` (`etiqueta()`, `color()`). | 003 |
| Modelos `InvitacionStaff` y `Suplencia` | `app/Models/` | `InvitacionStaff::huella($token)` (sha256; solo se guarda la huella), `estaVencida()` y `expiraEnParaMostrar()`. `Suplencia::estado()` (calculado; fin exclusivo), `periodoParaMostrar()`, `inicioParaMostrar()`, `finParaMostrar()` y los *scopes* `vigentes()` y `programadasOVigentes()`. *Factories* `InvitacionStaffFactory` (`TOKEN`, `conToken()`, `vencida()`, `usada()`) y `SuplenciaFactory` (`vigente()`, `programada()`, `vencida()`, `revocada()`). | 003 |
| `StaffPolicy` y `SuplenciaPolicy` | `app/Policies/` | `StaffPolicy` (registrada con `Gate::policy(User::class, …)`): `verLista` (administradora o suplente), `invitar`, `editar`, `reenviarInvitacion`, `cancelarInvitacion`, `enviarRestablecimiento`, `desactivar`, `reactivar` y `darPermisosDeAdministradora` (solo la administradora y según el estado; 404 si `{cuenta}` no es staff). `SuplenciaPolicy::quitar`. | 003 |
| Acciones de la 003 | `app/Acciones/` | `InvitarStaff`, `ActivarCuentaDeStaff`, `ReenviarInvitacion`, `CancelarInvitacion`, `EditarCuentaDeStaff`, `EnviarRestablecimientoDeContrasena`, `DesactivarCuentaDeStaff` (revoca suplencias y cierra sesiones), `ReactivarCuentaDeStaff`, `DarPermisosDeAdministradora` y `QuitarSuplencia`. Bloquean **primero la cuenta y después sus invitaciones** y vuelven a revisar el estado. Catálogo en `docs/manual-tecnico/auditoria.md`. | 003 |
| `LimitarEnviosDeLaAdministradora` y `LimiteDeEnviosAlcanzado` | `app/Acciones/` y `app/Excepciones/` | 30 correos por hora por administradora (`RateLimiter::attempt`, clave `PREFIJO_DE_LA_CLAVE.<id>`), compartido por reenviar, restablecer y cambiar el correo de una invitación. Un envío que falla no cuenta. La excepción regresa con el aviso "Espera unos minutos". Envuelve con ella cualquier correo nuevo que la administradora pueda repetir. | 003 |
| Excepciones `CuentaDesactivada` y `EnlaceDeActivacionNoValido` | `app/Excepciones/` | `IniciarSesion` lanza `CuentaDesactivada` (contraseña correcta, cuenta desactivada) y el *closure* de `Fortify::authenticateUsing` la convierte en `auth.desactivada`. `EnlaceDeActivacionNoValido` la convierte `ActivarCuentaController` en "Este enlace ya no es válido". | 003 |
| Correos 3 y 10 | `app/Mail/InvitacionDeStaff.php`, `NombramientoDeSuplente.php` y `resources/views/correos/` | *Mailables* síncronos que se envían **dentro** de la transacción de la acción. El correo 3 lleva un enlace firmado de 7 días con solo el token. | 003 |
| Falla de correo en la administración | `bootstrap/app.php` | El `render` de `TransportExceptionInterface` responde `back()->withInput()` con un aviso de error en `administracion.staff.*` y `administracion.suplencias.*`; en `administracion.staff.invitar` agrega el *flash* `abrir_invitar`. | 003 |
| Sección "Staff" | `routes/web.php`, `app/Http/Controllers/Administracion/` y `resources/views/administracion/staff/` | `administracion.staff*` y `administracion.suplencias.quitar`; las acciones de cada fila van en `partes/acciones-de-la-fila.blade.php`, cada una con su `@can`. Rutas de activación `staff.activar` y `staff.activar.guardar` (fuera del grupo con sesión, sin `guest`) y `staff.cuenta-activada`. | 003 |
| `DemoStaffSeeder` | `database/seeders/Demo/DemoStaffSeeder.php` | Suplencia vigente para la primera cuenta de staff, la última desactivada y una invitación sin aceptar. "Entrar como…" solo lista staff que puede entrar. | 003 |
| Modelo `Evento` y enum `EstadoEvento` | `app/Models/Evento.php` y `app/Enums/EstadoEvento.php` | Estados (`etiqueta()`, `color()`, `tono()`). Textos para vistas y correos: `fechaParaMostrar()`, `fechaCorta()`, `horarioParaMostrar()` y `lugarParaMostrar()`; `datosObligatoriosVacios()`, `datosQueFaltanParaAbrir()`, `lugaresDisponibles($confirmados)`, `estaLleno($confirmados)` y `esDeHoy()`. *Scopes* `sinTerminar()`, `porComenzar()`, `finalizados()`, `visiblesParaPadres()`, `visiblesParaStaff()` y `ordenados()`. `token_entrada` y `secreto_salida` están en `$hidden`. `User::eventosAsignados()`. | 007 |
| `EventoFactory` | `database/factories/EventoFactory.php` | Borrador completo; estados `incompleto()`, `inscripcionesAbiertas()`, `enCurso()`, `finalizado()` y `cancelado()`. | 007 |
| `EventoPolicy` | `app/Policies/EventoPolicy.php` | `verLista`, `crear`, `ver`, `editar`, `eliminar`, `abrirInscripciones`, `cancelar` y `asignarStaff`: administradora o suplente, según el estado. | 007 |
| Acciones de la 007 | `app/Acciones/` | `CrearEvento`, `EditarEvento`, `EliminarEvento`, `AbrirInscripciones`, `AsignarStaff`, `CancelarEvento`, `SincronizarStaffDelEvento` (altas y bajas auditadas; úsala siempre para `evento_staff`) y `ObtenerStaffAsignable`. Bloquean la fila del evento y vuelven a revisar el estado. | 007 |
| `ContarInscripciones` y `ObtenerPadresInscritos` | `app/Acciones/` | Confirmados y lista de espera por evento, y cuentas de los padres inscritos. **Devuelven ceros y una lista vacía hasta la 008**, que cambia solo su cuerpo. Se resuelven con el contenedor; las pruebas los sustituyen con `tests/Fixtures/InscripcionesSimuladas.php`. | 007 |
| Trabajo `EnviarCorreoACuentas` | `app/Jobs/EnviarCorreoACuentas.php` y `config/mail.php` (`cola`, `COLA_DE_CORREOS`) | `despuesDeGuardar($correo, $ids)` dentro de la transacción: un correo por cuenta, en segundo plano y solo si la transacción termina bien. Úsalo para cualquier correo a varias cuentas. Ver `docs/manual-tecnico/correos-en-segundo-plano.md`. | 007 |
| Correos 4, 6, 8 y 9 | `app/Mail/` (`NuevoEvento`, `EventoCancelado`, `CambioEnElEvento` y `AsignacionAUnEvento`) y `resources/views/correos/` | Copian los textos del evento al crearse. `correos.datos-del-evento` pinta fecha, horario y lugar. | 007 |
| Rutas de eventos | `routes/web.php` y `specs/007-eventos/contracts/rutas.md` | `administracion.eventos*`, `familias.eventos` y `staff.inicio` ("Mis eventos", ya no es provisional). | 007 |
| `<x-fecha-de-evento>`, `<x-menu-de-acciones>` y `<x-casillas-de-staff>` | `resources/views/components/` | Bloque de mes y día (`fecha`, `tono`), menú "···" accesible con teclado (`id`, `etiqueta`, *slot*) y casillas para asignar staff. `<x-campo>` agrega `tipo="textarea"` y `ejemplo`; `<x-icono>`, `mas`, `puntos` y `candado`. | 007 |
| `DemoEventosSeeder` | `database/seeders/Demo/DemoEventosSeeder.php` | Eventos en los cinco estados, con staff asignado. | 007 |
| `User::puedeEntrar()` y vínculo con Google | `app/Models/User.php` | `puedeEntrar()` es la única regla sobre el estado de la cuenta: úsala en cualquier forma nueva de entrar. `tieneGoogle()`; `google_id` está en `$hidden`. *Factory*: `conGoogle()` y `soloGoogle()`. | 004 |
| `app/Google/` | `Google.php`, `CuentaDeGoogle.php` y `ProcesoConGoogle.php` | Único lugar que usa Socialite. `Google::estaConfigurado()` decide si se muestran el botón y sus textos. Ver `docs/manual-tecnico/arquitectura.md`. | 004 |
| Enums y excepciones de la 004 | `app/Enums/` y `app/Excepciones/` | `OrigenConGoogle`, `MotivoDeRechazoConGoogle` (`mensaje()`), `EntradaConGoogleRechazada` y `GoogleNoDisponible` (se registra sin su mensaje). | 004 |
| Acciones de la 004 | `app/Acciones/` | `EntrarConGoogle`, `CrearCuentaDePadreConGoogle` y `EnviarEnlaceParaCrearContrasena`. `ActivarCuentaDeStaff` recibe una contraseña o una `CuentaDeGoogle`. | 004 |
| Rutas de la 004 | `routes/web.php` y `specs/004-inicio-con-google/contracts/rutas.md` | `google.continuar`, `google.regreso`, `registro.completar*`, `staff.activar.google` y `familias.mi-cuenta.crear-contrasena` (Gate `crear-contrasena-propia`). `password.reset` y `password.update` también funcionan con la sesión de la misma cuenta. Limitador `google` (30/min por IP). | 004 |
| `<x-boton-google>`, `<x-rechazo-google>` y `<x-separador>` | `resources/views/components/` | Botón con formulario POST, motivo del rechazo (flash `rechazo_google`) y línea con texto al centro. | 004 |
| `GoogleSimulado` | `tests/Fixtures/GoogleSimulado.php` | Sustituye a Google en las pruebas (`regresar()`, `responder()`, `fallar()`). | 004 |
| Pantalla "Auditoría" | `routes/web.php` (`administracion.auditoria`), `app/Http/Controllers/Administracion/AuditoriaController.php` y `app/Policies/RegistroAuditoriaPolicy.php` | Consulta de solo lectura, exclusiva de la administradora. Acciones `ConsultarAuditoria`, `DescribirRegistrosDeAuditoria` y `NombrarElementosAuditados`. Para enlazar a la historia de un elemento: `route('administracion.auditoria', ['elemento' => 'Evento', 'elemento_id' => $id])`. | 016 |
| Catálogos de la auditoría | `app/Enums/AccionAuditada.php`, `GrupoDeAcciones.php`, `ElementoAuditado.php` y `lang/es/auditoria.php` | Nombres en español de acciones, elementos, campos y valores. **Toda acción nueva se agrega a `AccionAuditada`** y a la tabla del manual técnico (`CatalogoDeAccionesTest` falla si no). | 016 |
| Interfaz `ConDatosPersonales` | `app/Models/ConDatosPersonales.php` | `camposPersonales()`: columnas que `RegistrarEnAuditoria` guarda sin valor. La implementa `User`. | 016 |
| `<x-seleccion>` | `app/View/Components/Seleccion.php` | Lista desplegable con grupos, error y `old()` (`nombre`, `etiqueta`, `opciones`, `valor`, `vacia`). `<x-icono>` agrega `desplegar`. | 016 |
| `RegistroAuditoriaFactory` y `DemoAuditoriaSeeder` | `database/` | `de($usuario, $rol)` y `accion($accion, $entidad, $campos)`. Solo para pruebas y demo; la aplicación usa `RegistrarEnAuditoria`. | 016 |

**Avisos para la 003:** resueltos. No se dispara `Registered` al invitar, y el Gate `acceder-como-rol` usa `rolEfectivo()`.

**Avisos para las siguientes funcionalidades (de la 003):**

- **006 a 016**: la suplente vigente entra a todas las páginas de `administradora` por el Gate. Si una acción es exclusiva de la administradora (nombrar suplentes, gestionar staff, consultar la auditoría), protégela con una Policy que exija `RolEfectivo::Administradora` (ver `specs/003-staff-y-suplencias/contracts/rol-efectivo.md`).

**Avisos para las siguientes funcionalidades (de la 004):**

- **005 (perfiles y eliminar cuenta)**: un padre puede no tener contraseña (`tieneContrasena()` falso). Si eliminar la cuenta pide confirmar con la contraseña, define otra forma para quien solo usa Google.
- **Cualquier forma nueva de entrar** debe revisar `User::puedeEntrar()`.

**Avisos para las siguientes funcionalidades (de la 016):**

- **005 (menores)**: la auditoría **no guarda valores de datos personales**, cifrados o no. `Menor` y `PersonaRecogida` deben implementar `ConDatosPersonales` con todas sus columnas personales; ninguna prueba detecta si falta. Agrega `Menor` a `ElementoAuditado` ("Menor eliminado").
- **005 a 014**: agrega tus acciones a `AccionAuditada`, tus modelos a `ElementoAuditado` y a `NombrarElementosAuditados::nombre()`, y tus campos a `lang/es/auditoria.php`. No pases datos personales con una clave propia en `$campos` (por ejemplo, quién trajo al menor).
- **006**: `menor.consultado` permite responder quién vio los datos de un menor, con "Ver todo lo de este menor".

**Avisos para las siguientes funcionalidades (de la 007):**

- **008 (inscripciones)**: completa el cuerpo de `ContarInscripciones` y `ObtenerPadresInscritos`, sin cambiar lo que reciben y devuelven. Al confirmar, bloquea primero la fila del evento (`lockForUpdate`) y después cuenta: así el cupo no falla con dos peticiones a la vez. Agrega la confirmación a `familias/eventos`: el botón del correo 4 ya lleva ahí.
- **009 (día del evento)**: agrega "Comenzar" y "Finalizar" a `EventoPolicy` y a la lista, guarda `comenzado_en` y `finalizado_en`, y activa "Entrar al evento" en "Mis eventos" (hoy aparece deshabilitado). El acceso del staff exige estar asignado y que el evento esté en curso.
- **012 (QR)**: `token_entrada` y `secreto_salida` ya se generan al crear cada evento. No los muestres fuera de sus pantallas ni los registres en la auditoría.

===

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.5. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `vendor/bin/sail composer show --direct` to list direct dependencies with versions, or `vendor/bin/sail composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `vendor/bin/sail npm run build` or ask the user to run `vendor/bin/sail npm run dev` or `vendor/bin/sail composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `vendor/bin/sail artisan route:list`). Use `vendor/bin/sail artisan list` to discover available commands and `vendor/bin/sail artisan [command] --help` to check parameters.
- Inspect routes with `vendor/bin/sail artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `vendor/bin/sail artisan config:show app.name`, `vendor/bin/sail artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `vendor/bin/sail artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `vendor/bin/sail artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.

=== sail rules ===

# Laravel Sail

- This project runs inside Laravel Sail's Docker containers. You MUST execute all commands through Sail.
- Start services using `vendor/bin/sail up -d` and stop them with `vendor/bin/sail stop`.
- Open the application in the browser by running `vendor/bin/sail open`.
- Always prefix PHP, Artisan, Composer, and Node commands with `vendor/bin/sail`. Examples:
    - Run Artisan Commands: `vendor/bin/sail artisan migrate`
    - Install Composer packages: `vendor/bin/sail composer install`
    - Execute Node commands: `vendor/bin/sail npm run dev`
    - Execute PHP scripts: `vendor/bin/sail php [script]`
- View all available Sail commands by running `vendor/bin/sail` without arguments.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `vendor/bin/sail artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `vendor/bin/sail artisan list` and check their parameters with `vendor/bin/sail artisan [command] --help`.
- If you're creating a generic PHP class, use `vendor/bin/sail artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `vendor/bin/sail artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `vendor/bin/sail artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/sail bin pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/sail bin pint --test --format agent`, simply run `vendor/bin/sail bin pint --format agent` to fix any formatting issues.

=== pest/core rules ===

# Pest

- This project uses Pest. Create tests with `vendor/bin/sail artisan make:test --pest {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.
- Do not delete tests or test files without approval. They are part of the application.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `vendor/bin/sail artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/sail bin pest` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>
