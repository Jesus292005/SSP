# Glosario

**Actualizado:** 2026-12-30

Términos del sistema y el nombre con el que aparecen en el código. Las especificaciones, el código y los manuales usan estos términos y no sinónimos.

| Término | En código | Definición |
|---|---|---|
| Administradora | `Rol::Administradora` | Encargada del programa. Cuenta única con control total. |
| Suplente | `Suplencia` | Persona de staff con permisos operativos de administradora durante un periodo. No es un rol: se calcula desde sus suplencias. |
| Rol efectivo | `RolEfectivo`, `User::rolEfectivo()` | Rol con el que actúa la persona en cada petición: el de su cuenta o `suplente` durante una suplencia vigente. Lo usan el Gate, el menú y la auditoría. |
| Estado de la suplencia | `EstadoSuplencia` | Programada, vigente, vencida o revocada. Se calcula con las fechas y `revocada_en`; no se guarda. |
| Invitación de staff | `InvitacionStaff` | Enlace firmado de un solo uso, válido 7 días, con el que una persona de staff activa su cuenta. Se guarda solo la huella del token. |
| Estado de la cuenta de staff | `EstadoCuentaStaff` | Activa, invitación enviada o desactivada. |
| Vínculo con Google | `users.google_id`, `User::tieneGoogle()` | Relación entre una cuenta del sistema y una cuenta de Google. Se crea la primera vez que la persona usa "Continuar con Google". |
| Staff | `Rol::Staff` | Persona de UABC que apoya en los eventos. Solo ve datos de menores de su evento asignado mientras está en curso. |
| Padre | `Rol::Padre` | Madre, padre o tutor con cuenta en el sistema. Es el Tutor 1 de sus hijos. |
| Tutor 1 | `Menor::cuenta` | Dueño de la cuenta a la que está vinculado el menor. Cada menor tiene una sola cuenta. Es el único que registra llegada y salida con QR. |
| Tutor sin cuenta | `Menor::tutor_sin_cuenta_*` | Datos de quien registró a un menor que aún no tiene cuenta vinculada. |
| Tutor 2 | `PersonaRecogida` (tipo `tutor_2`) | La otra persona del apartado de tutores del formato. Puede recoger al menor. |
| Persona autorizada | `PersonaRecogida` (tipo `autorizada`) | Persona que puede recoger al menor además del Tutor 1 y el Tutor 2. Máximo dos. |
| Menor | `Menor` | Niña o niño registrado en el sistema. |
| Perfil completo | `Menor::estaCompleto()` | Perfil con todos los datos obligatorios para descargar el formato prellenado. |
| Registro en la puerta | `RegistrarEnLaPuerta` | Alta rápida de un menor sin perfil que llega a un evento en curso. |
| Agregar menor registrado | `AgregarMenorAlEvento` | Agrega a un evento en curso a un menor que ya tiene perfil pero no está confirmado; también lo usa el botón "Llegó" de la lista de espera. |
| Vínculo | `Menor::cuenta_id` | Relación entre un menor y la cuenta de su Tutor 1. |
| Solicitud de vínculo | `SolicitudVinculo` | Petición de un padre para vincular a su cuenta a un menor registrado sin cuenta. La aprueba la administradora o la suplente. |
| Evento | `Evento` | Taller de un solo día. Se nombra "Evento del <día> de <mes>". |
| Estado del evento | `EstadoEvento` | Borrador, inscripciones abiertas, en curso, finalizado o cancelado. |
| Borrador | `EstadoEvento::Borrador` | Evento en preparación: solo lo ven la administradora y la suplente. |
| Staff asignado | `Evento::staff()`, `User::eventosAsignados()` | Personas de staff que apoyan en un evento. |
| Cupo | `Evento::cupo` | Número máximo de menores confirmados. |
| Lleno | `Evento::estaLleno()` | Etiqueta que se muestra cuando los confirmados igualan el cupo. No es un estado. |
| Abrir inscripciones | `AbrirInscripciones` | Hace visible el evento para los padres y envía el correo "Nuevo evento". |
| Cancelar evento | `CancelarEvento` | Cancela un evento con inscripciones abiertas, con un mensaje opcional. |
| Comenzar evento | `ComenzarEvento` | Pasa el evento a "en curso" y da acceso al staff asignado. |
| Finalizar evento | `FinalizarEvento` | Cierra el evento y retira el acceso del staff. |
| Inscripción | `Inscripcion` | Registro de un menor en un evento: su estado, consentimiento y asistencia. |
| Confirmar | `ConfirmarAsistencia` | Inscribir a un menor en un evento. Si no hay cupo, entra a la lista de espera. |
| Desconfirmar | `DesconfirmarAsistencia` | Cancelar la asistencia de un menor antes de que comience el evento. |
| Lista de espera | `EstadoInscripcion::ListaEspera` | Menores que confirmaron con el cupo lleno, en orden de llegada. |
| Promover | `PromoverDeListaDeEspera` | Pasar manualmente a un menor de la lista de espera a confirmados antes de que comience el evento. Envía el correo "Lugar disponible". |
| Consentimiento | `Inscripcion::consentimiento_entregado` | Formato en papel firmado por el tutor, que se entrega en cada evento. |
| Formato prellenado | `GenerarFormatoPrellenado` | PDF del consentimiento con los datos del menor ya escritos. |
| Validar consentimiento | `ValidarConsentimiento` | Marcar que el formato firmado se entregó. Es requisito para registrar la llegada. |
| Llegada | `RegistrarLlegada` | Registro de que el menor entró al evento: hora, quién lo trajo y cómo se registró. |
| Salida | `RegistrarSalida` | Registro de que el menor dejó el evento: hora, quién lo recogió y cómo se registró. |
| QR de entrada | `Evento::token_entrada` | Código fijo de cada evento que el padre escanea, una vez por hijo, para registrar la llegada. |
| QR de salida | `CodigoSalida` | Código de cada evento que cambia cada 5 minutos; lo muestra el staff y el padre lo escanea frente a él. |
| Lista de asistencia | `ListaAsistencia` | Lista de un evento con el nombre completo y la asistencia de cada menor. |
| Reporte | `ReporteAsistencia` | Excel completo de la asistencia de un evento. |
| Avisos | `User::recibe_avisos` | Correos de nuevos eventos; el padre los puede desactivar. |
| Aviso breve | `<x-avisos-breves>`, flash `aviso`, `TipoAviso` | Mensaje corto en pantalla (éxito, error, advertencia o informativo) que desaparece solo a los 5 segundos. No es un correo ni tiene relación con "Avisos". |
| Aviso Modo demo | `<x-aviso-modo-demo>` | Franja visible solo con el modo demo activo, con el enlace "Entrar como…". No es un correo ni tiene relación con "Avisos". |
| Auditoría | `RegistroAuditoria` | Registro de quién hizo qué y cuándo. Solo lo consulta la administradora. |
| Acción auditada | `AccionAuditada`, `GrupoDeAcciones` | Tipo de movimiento que guarda la auditoría, con su nombre en español y su grupo. |
| Elemento auditado | `ElementoAuditado` | Tipo de lo que afecta una acción: cuenta, evento o suplencia (y menor, desde la 005). |
| Modo demo | `demo:preparar` | Datos simulados y selector "Entrar como…", solo en local. |
