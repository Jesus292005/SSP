<?php

namespace App\Enums;

/**
 * Por qué no se pudo entrar, registrar o activar con Google (004; contracts/rutas.md, "Mensajes
 * de rechazo"). El valor es también el motivo que se guarda en la auditoría.
 */
enum MotivoDeRechazoConGoogle: string
{
    case CuentaDesactivada = 'cuenta_desactivada';
    case InvitacionSinAceptar = 'invitacion_sin_aceptar';
    case SinCuenta = 'sin_cuenta';
    case OtraCuentaDeGoogle = 'otra_cuenta_de_google';
    case CorreoNoConfirmadoPorGoogle = 'correo_no_confirmado_por_google';
    case CorreoDistintoAlDeLaInvitacion = 'correo_distinto_al_de_la_invitacion';
    case CuentaDeGoogleEnUso = 'cuenta_de_google_en_uso';

    /**
     * Mensaje para la persona. El de SinCuenta lo completa <x-rechazo-google> con su enlace.
     */
    public function mensaje(): string
    {
        return match ($this) {
            self::CuentaDesactivada => __('auth.desactivada'),
            self::InvitacionSinAceptar => 'Tu cuenta todavía no está activa. Abre el enlace de la invitación que te llegó por correo.',
            self::SinCuenta => 'No hay una cuenta con ese correo.',
            self::OtraCuentaDeGoogle => 'Tu cuenta ya está vinculada a otra cuenta de Google. Entra con esa cuenta o con tu contraseña.',
            self::CorreoNoConfirmadoPorGoogle => 'Google no ha confirmado ese correo. Verifícalo en tu cuenta de Google o usa otra.',
            self::CorreoDistintoAlDeLaInvitacion => 'Usa la cuenta de Google del correo con el que te invitaron.',
            self::CuentaDeGoogleEnUso => 'Esa cuenta de Google ya está vinculada a otra cuenta. Activa tu cuenta creando una contraseña.',
        };
    }
}
