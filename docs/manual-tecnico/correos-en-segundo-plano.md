# Correos en segundo plano

Los correos 4, 6, 8 y 9 (eventos) pueden ir a decenas de cuentas. Se envían después de guardar el cambio y sin hacer esperar a quien lo hizo (007, FR-030). Los demás correos siguen saliendo de forma síncrona, como explica [arquitectura](arquitectura.md).

## Cómo se envía

```php
// Dentro de la DB::transaction de la acción:
EnviarCorreoACuentas::despuesDeGuardar(new EventoCancelado($evento), $idsDeLasCuentas);
```

`App\Jobs\EnviarCorreoACuentas`:

1. Espera a que termine la transacción (`DB::afterCommit`). Si se revierte, no sale ningún correo.
2. Se despacha en la conexión `config('mail.cola')`, no en `QUEUE_CONNECTION`.
3. Envía un correo por persona: nadie ve las direcciones de los demás.
4. Si un envío falla, lo registra sin la dirección (`bootstrap/app.php`) y sigue con la cuenta siguiente. No reintenta (`$tries = 1`), porque repetir el trabajo duplicaría los que sí salieron.

El trabajo lleva los **identificadores** de las cuentas, sin direcciones, y el correo copia los textos del evento al guardar. Por eso el correo 8 muestra el dato anterior aunque el evento vuelva a cambiar.

## La variable `COLA_DE_CORREOS`

| Valor | Qué hace | Cuándo |
|---|---|---|
| `background` (por defecto) | Laravel abre un proceso de PHP aparte al terminar la respuesta. No necesita un *worker* permanente. | Local y un servidor que permita `proc_open`. |
| `database` | Guarda el trabajo en la tabla `jobs`. Necesita un *worker* o una tarea programada con `php artisan queue:work --stop-when-empty`. | Un servidor sin `proc_open`, o si se quiere que los envíos sobrevivan a un reinicio. |
| `sync` | Envía durante la petición: la persona espera. | Pruebas (`phpunit.xml`). |

## Límites conocidos

- Con `background`, si el servidor se apaga a medio envío, los correos que faltaban no salen ni se reintentan. El cambio del evento sí queda guardado.
- `background` necesita la función `proc_open` de PHP. Compruébalo al elegir el servidor de producción; si no está disponible, usa `database`.
- El servidor de correo puede tener su propio límite de envíos por hora o por día: revísalo antes de abrir un evento con todas las familias registradas.

## Cómo se prueba

`tests/Feature/Eventos/EnviarCorreoACuentasTest.php`: un correo por cuenta, una falla no detiene a las demás y nada sale si la transacción se revierte. Para verlo de verdad, abre las inscripciones de un evento con el modo demo y revisa Mailpit.
