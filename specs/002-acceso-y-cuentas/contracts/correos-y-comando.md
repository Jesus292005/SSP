# Contrato: correos 1 y 2, y comando `administradora:crear`

## Layout de correo (pieza reutilizable para los correos 3 a 12)

Vista `resources/views/correos/layout.blade.php`. Recibe `$titulo` y un *slot*. Incluye:

- los logotipos de UABC y FIAD incrustados con `$message->embed(public_path('images/logos/…'))`;
- el contenido y un botón principal (componente `correos/boton`, con `url` y `texto`);
- la firma "Programa Explorando, creando e innovando en la FIAD".

Todo en español, con estilos en línea para los clientes de correo y sin recursos externos. Ningún correo incluye datos de salud.

## Correo 1: verificación de correo

| | |
|---|---|
| Cuándo | Al crear una cuenta de padre (evento `Registered`), al presionar "Reenviar correo" y al cambiar el correo en "Mi cuenta". |
| Cómo | `VerifyEmail::toMailUsing()` en `AppServiceProvider`, con la vista `correos/verificacion`. |
| Asunto | Confirma tu correo |
| Contenido | Saludo con `nombre`; la verificación protege los datos de los menores; botón "Verificar mi correo" con la ruta firmada `verification.verify`; "El enlace vence en 24 horas". |
| Enlace | Firmado, con vigencia de 24 horas (`auth.verification.expire = 1440`). Lleva `id` y `hash` (sha1 del correo), nunca el correo en claro. |

## Correo 2: recuperación de contraseña

| | |
|---|---|
| Cuándo | Lo pide cualquier persona en "Recupera tu contraseña"; también lo envía `administradora:crear`. |
| Cómo | `ResetPassword::toMailUsing()` con la vista `correos/recuperacion`, y `ResetPassword::createUrlUsing()` con la dirección de research §4. |
| Asunto | Crea una nueva contraseña |
| Contenido | Botón "Crear nueva contraseña"; "El enlace vence en 60 minutos"; "Si no lo pediste, ignora este correo". |
| Enlace | `/restablecer-contrasena/{token}?cuenta={correo cifrado}`, de un solo uso, con vigencia de 60 minutos. |

En desarrollo, los dos correos llegan a Mailpit.

## Comando `administradora:crear`

```
./vendor/bin/sail artisan administradora:crear
./vendor/bin/sail artisan administradora:crear --nombre="…" --apellido-paterno="…" [--apellido-materno="…"] --correo="…" --no-interaction
```

| Caso | Salida | Código |
|---|---|---|
| No existe una administradora y los datos son válidos | "Se creó la cuenta de la administradora. Le enviamos a <correo> un enlace para crear su contraseña; vence en 60 minutos." | 0 |
| Ya existe una administradora | "Ya existe una cuenta de administradora. El sistema solo admite una." No se crea nada. | 1 |
| Datos no válidos (correo repetido, formato, faltantes) | Lista de errores en español. No se crea nada. | 1 |
| La cuenta se creó, pero el correo no se pudo enviar | Advertencia: "La cuenta se creó, pero no se pudo enviar el correo. La encargada puede usar «¿Olvidaste tu contraseña?» con su correo." | 0 |

Existe en todos los entornos (no es parte del modo demo) y se documenta en `docs/manual-tecnico/instalacion.md`. Muestra el correo solo en la consola de quien instala, nunca en el log.
