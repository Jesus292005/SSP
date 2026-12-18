{{-- Botón principal de un correo (docs/correos.md). Recibe $url y $texto. --}}
<table role="presentation" cellpadding="0" cellspacing="0" style="margin:24px 0;">
    <tr>
        <td style="border-radius:8px;background-color:#00502e;">
            <a href="{{ $url }}" style="display:inline-block;padding:12px 24px;color:#ffffff;font-weight:bold;text-decoration:none;border-radius:8px;">{{ $texto }}</a>
        </td>
    </tr>
</table>
<p style="margin:0 0 16px;font-size:13px;color:#545a56;">Si el botón no funciona, copia esta dirección en tu navegador:<br><span style="word-break:break-all;">{{ $url }}</span></p>
