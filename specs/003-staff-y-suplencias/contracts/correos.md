# Contrato: correos 3 y 10

Los dos son *Mailables* (`app/Mail/`), con vistas en `resources/views/correos/`. Usan el layout y el botón de la 002 (`@component('correos.layout', …)` y `@include('correos.boton', …)`), y se envían de forma síncrona dentro de la transacción de su acción (research §6). Van en español, con la firma "Programa Explorando, creando e innovando en la FIAD" y sin datos de menores.

## Correo 3: invitación de staff

| Elemento | Valor |
|---|---|
| Clase y vista | `App\Mail\InvitacionDeStaff` y `correos/invitacion-staff.blade.php` |
| Asunto | "Te invitaron como staff del programa" |
| Destinatario | El correo de la cuenta invitada |
| Datos | `nombreDeQuienInvita` (nombre completo de la administradora), `nombre` (nombre de la persona invitada), `enlace` (firmado) y `expiraEn` (fecha y hora en `America/Tijuana`) |
| Contenido | Saludo con el nombre; "<quien invita> te invitó a participar como staff del programa"; qué puede hacer el staff (apoyar en los eventos asignados y ver los datos de los menores de esos eventos solo mientras están en curso); botón "Activar mi cuenta"; "Este enlace vence el <fecha y hora> y solo sirve una vez". Hasta la 004 no menciona Google. |
| Se envía en | `InvitarStaff`, `ReenviarInvitacion` y `EditarCuentaDeStaff` (cuando cambia el correo de una invitación) |

## Correo 10: nombramiento como suplente

| Elemento | Valor |
|---|---|
| Clase y vista | `App\Mail\NombramientoDeSuplente` y `correos/nombramiento-suplente.blade.php` |
| Asunto | "Tienes permisos de administradora" |
| Destinatario | La persona de staff nombrada |
| Datos | `nombreDeQuienNombra`, `nombre`, `inicio`, `fin` y `enlace` (`route('login')`) |
| Contenido | "<quien nombra> te dio permisos de administradora del <inicio> al <fin>"; qué puede hacer como suplente (gestionar eventos, el directorio de menores, la lista de espera, los vínculos, la asignación de staff, las listas de asistencia y los reportes) y qué no (nombrar suplentes, gestionar cuentas de staff ni consultar la auditoría); "Los permisos vencen solos al terminar el periodo"; botón "Iniciar sesión". |
| Se envía en | `DarPermisosDeAdministradora` |

## Correo 2 desde "Editar"

`EnviarRestablecimientoDeContrasena` reutiliza el correo 2 de la 002 sin cambios: el token se crea con `Password::broker()->createToken($cuenta)` y se envía con `$cuenta->sendPasswordResetNotification($token)` (research §4).

## Correos que no existen

Desactivar, reactivar, cancelar una invitación y quitar una suplencia no envían correo (FR-031a). Invitar no dispara `Registered`, así que nunca se envía el correo 1 a una cuenta de staff.

## Pruebas

- `Mail::fake()`: asunto, destinatario y que el enlace del correo 3 lleve a `staff.activar` con firma válida.
- Render de la vista: no contiene el correo de la persona en ningún enlace y sí la fecha de vencimiento.
- `Notification::fake()`: invitar no envía `VerifyEmail`.
- Una falla de transporte simulada no deja ninguna fila nueva (cuenta, invitación, suplencia ni auditoría).
