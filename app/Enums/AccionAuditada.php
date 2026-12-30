<?php

namespace App\Enums;

/**
 * Catálogo de las acciones que se registran en la auditoría, con su nombre en español y su grupo
 * (016, FR-005; docs/manual-tecnico/auditoria.md).
 *
 * Cada funcionalidad agrega aquí las suyas: CatalogoDeAccionesTest falla si falta alguna.
 */
enum AccionAuditada: string
{
    case SesionIniciada = 'sesion.iniciada';
    case SesionFallida = 'sesion.fallida';
    case SesionBloqueada = 'sesion.bloqueada';
    case SesionCerrada = 'sesion.cerrada';

    case CuentaCreada = 'cuenta.creada';
    case CuentaEditada = 'cuenta.editada';
    case CuentaActivada = 'cuenta.activada';
    case CuentaDesactivada = 'cuenta.desactivada';
    case CuentaReactivada = 'cuenta.reactivada';
    case CorreoVerificado = 'correo.verificado';
    case CorreoCambiado = 'correo.cambiado';
    case CorreoCambioSolicitado = 'correo.cambio_solicitado';
    case CorreoCambioCancelado = 'correo.cambio_cancelado';
    case ContrasenaRestablecida = 'contrasena.restablecida';
    case ContrasenaCambiada = 'contrasena.cambiada';
    case ContrasenaAnulada = 'contrasena.anulada';
    case ContrasenaRestablecimientoEnviado = 'contrasena.restablecimiento_enviado';
    case GoogleVinculado = 'google.vinculado';
    case AvisosCambiados = 'avisos.cambiados';

    case InvitacionEnviada = 'invitacion.enviada';
    case InvitacionReenviada = 'invitacion.reenviada';
    case InvitacionCancelada = 'invitacion.cancelada';
    case SuplenciaOtorgada = 'suplencia.otorgada';
    case SuplenciaRevocada = 'suplencia.revocada';

    case EventoCreado = 'evento.creado';
    case EventoEditado = 'evento.editado';
    case EventoEliminado = 'evento.eliminado';
    case EventoInscripcionesAbiertas = 'evento.inscripciones_abiertas';
    case EventoCancelado = 'evento.cancelado';
    case EventoStaffAsignado = 'evento.staff_asignado';
    case EventoStaffQuitado = 'evento.staff_quitado';

    public function etiqueta(): string
    {
        return match ($this) {
            self::SesionIniciada => 'Sesión iniciada',
            self::SesionFallida => 'Intento fallido de iniciar sesión',
            self::SesionBloqueada => 'Inicio de sesión bloqueado por intentos',
            self::SesionCerrada => 'Sesión cerrada',
            self::CuentaCreada => 'Cuenta creada',
            self::CuentaEditada => 'Datos de la cuenta editados',
            self::CuentaActivada => 'Cuenta activada',
            self::CuentaDesactivada => 'Cuenta desactivada',
            self::CuentaReactivada => 'Cuenta reactivada',
            self::CorreoVerificado => 'Correo verificado',
            self::CorreoCambiado => 'Correo cambiado',
            self::CorreoCambioSolicitado => 'Cambio de correo solicitado',
            self::CorreoCambioCancelado => 'Cambio de correo cancelado',
            self::ContrasenaRestablecida => 'Contraseña restablecida',
            self::ContrasenaCambiada => 'Contraseña cambiada',
            self::ContrasenaAnulada => 'Contraseña anulada',
            self::ContrasenaRestablecimientoEnviado => 'Correo para restablecer la contraseña enviado',
            self::GoogleVinculado => 'Cuenta de Google vinculada',
            self::AvisosCambiados => 'Avisos de nuevos eventos cambiados',
            self::InvitacionEnviada => 'Invitación enviada',
            self::InvitacionReenviada => 'Invitación reenviada',
            self::InvitacionCancelada => 'Invitación cancelada',
            self::SuplenciaOtorgada => 'Permisos de administradora otorgados',
            self::SuplenciaRevocada => 'Permisos de administradora quitados',
            self::EventoCreado => 'Evento creado',
            self::EventoEditado => 'Evento editado',
            self::EventoEliminado => 'Evento eliminado',
            self::EventoInscripcionesAbiertas => 'Inscripciones abiertas',
            self::EventoCancelado => 'Evento cancelado',
            self::EventoStaffAsignado => 'Staff asignado a un evento',
            self::EventoStaffQuitado => 'Staff quitado de un evento',
        };
    }

    public function grupo(): GrupoDeAcciones
    {
        return match ($this) {
            self::SesionIniciada,
            self::SesionFallida,
            self::SesionBloqueada,
            self::SesionCerrada => GrupoDeAcciones::Sesiones,
            self::CuentaCreada,
            self::CuentaEditada,
            self::CuentaActivada,
            self::CuentaDesactivada,
            self::CuentaReactivada,
            self::CorreoVerificado,
            self::CorreoCambiado,
            self::CorreoCambioSolicitado,
            self::CorreoCambioCancelado,
            self::ContrasenaRestablecida,
            self::ContrasenaCambiada,
            self::ContrasenaAnulada,
            self::ContrasenaRestablecimientoEnviado,
            self::GoogleVinculado,
            self::AvisosCambiados => GrupoDeAcciones::Cuentas,
            self::InvitacionEnviada,
            self::InvitacionReenviada,
            self::InvitacionCancelada,
            self::SuplenciaOtorgada,
            self::SuplenciaRevocada => GrupoDeAcciones::Staff,
            self::EventoCreado,
            self::EventoEditado,
            self::EventoEliminado,
            self::EventoInscripcionesAbiertas,
            self::EventoCancelado,
            self::EventoStaffAsignado,
            self::EventoStaffQuitado => GrupoDeAcciones::Eventos,
        };
    }
}
