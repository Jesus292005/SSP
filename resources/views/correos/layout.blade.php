{{--
    Layout común de los correos del sistema (docs/correos.md, "Reglas generales"; 002).
    Las vistas lo usan con @extends('correos.layout') y llenan las secciones "titulo" y
    "contenido". Los logotipos van incrustados en el correo ($message->embed), sin recursos
    externos, y los estilos van en línea porque muchos clientes de correo ignoran <style>.
    Ningún correo incluye datos de salud de los menores.
--}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo')</title>
</head>
<body style="margin:0;padding:0;background-color:#f3f4f6;font-family:Arial,Helvetica,sans-serif;color:#191c1e;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f3f4f6;padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background-color:#ffffff;border-radius:12px;overflow:hidden;">
                    <tr>
                        <td style="background-color:#00502e;padding:20px 24px;">
                            @isset($message)
                                <img src="{{ $message->embed(public_path('images/logos/uabc.png')) }}" alt="Logotipo de la UABC" height="48" style="height:48px;background:#ffffff;border-radius:8px;padding:4px;margin-right:8px;">
                                <img src="{{ $message->embed(public_path('images/logos/fiad.png')) }}" alt="Logotipo de la FIAD" height="48" style="height:48px;background:#ffffff;border-radius:8px;padding:4px;">
                            @endisset
                            <p style="margin:12px 0 0;color:#ffffff;font-size:16px;font-weight:bold;">Explorando, creando e innovando en la FIAD</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:24px;font-size:15px;line-height:1.6;">
                            <h1 style="margin:0 0 16px;font-size:22px;">@yield('titulo')</h1>
                            @yield('contenido')
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:16px 24px;border-top:1px solid #e2e5e3;font-size:13px;color:#545a56;">
                            Programa Explorando, creando e innovando en la FIAD
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
