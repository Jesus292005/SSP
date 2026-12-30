# Modo demo

Permite probar el sistema con datos simulados y entrar con cualquier usuario sin contraseña ("Entrar como…"). Sirve para desarrollar y para enseñar el sistema a la encargada del programa. **Solo existe en una máquina de desarrollo.**

## Cuándo está activo

| `APP_ENV` | `DEMO_ACTIVO` | Resultado |
|---|---|---|
| `local` | `true` | Existen `demo:preparar`, el selector `/demo/entrar-como` y el aviso "Modo demo". |
| cualquier otro caso | — | El comando no existe ("There are no commands defined in the demo namespace"), las URLs dan 404 y el aviso no se pinta. |

La única fuente de verdad es `App\Demo\ModoDemo::estaActivo()`. Exige las dos condiciones a la vez, así que aunque alguien deje `DEMO_ACTIVO=true` en producción, el modo demo no se enciende (constitución, "Seguridad").

Cómo lo garantiza el código:

- `App\Providers\DemoServiceProvider` carga `routes/demo.php` y registra el comando **solo** si está activo.
- El comando vive en `app/Demo/Comandos/`, fuera de `app/Console/Commands`, para que Laravel no lo descubra por su cuenta.
- `tests/Feature/Demo/ModoDemoDisponibilidadTest.php` lo comprueba con `production`+`true`, `local`+`false` y `testing`+`true` (FR-043).

Para activarlo o apagarlo, cambia `DEMO_ACTIVO` en tu `.env` y ejecuta `./vendor/bin/sail artisan config:clear`.

## Preparar el escenario

```bash
./vendor/bin/sail artisan demo:preparar          # pide confirmación
./vendor/bin/sail artisan demo:preparar --force  # sin confirmación
```

1. **Borra toda la base de datos** (`migrate:fresh --force`).
2. Ejecuta, en orden, cada seeder de `config('demo.seeders')`.
3. Muestra una tabla con el rol, el nombre y el correo de los usuarios creados, y termina con "Escenario listo. Entra en /demo/entrar-como".

Si una migración o un seeder falla, termina con código distinto de 0 y avisa que la base puede haber quedado a medias: vuelve a ejecutarlo.

### Escenario de la 001

`Database\Seeders\Demo\DemoUsuariosSeeder`: 1 administradora, 4 staff y 20 padres.

- Nombres en español generados con Faker (`es_ES`; FakerPHP no trae `es_MX` y con ese idioma regresa al inglés sin avisar).
- Correos de los dominios reservados para ejemplos (`example.com`, `example.org` y `example.net`): nunca llega un correo a una persona real.
- Contraseña aleatoria que no se usa: se entra con el selector.

### Escenario de la 002 y la 003

- `DemoAccesoSeeder` (002): un padre con el correo sin verificar.
- `DemoStaffSeeder` (003): una suplencia vigente (desde ayer hasta dentro de 14 días) para la primera cuenta de staff, la última cuenta de staff desactivada y una cuenta nueva con la invitación sin aceptar. Su token es aleatorio y no se muestra: para probar la activación, entra como la administradora, usa "Reenviar invitación" y abre el correo en Mailpit.

### Escenario de la 007

`DemoEventosSeeder` crea eventos en los cinco estados, con fechas relativas a hoy: uno en curso, uno con inscripciones abiertas, un borrador completo, un borrador sin horario ni lugar, dos finalizados y uno cancelado. Asigna staff en casi todos, incluida la persona con la invitación sin aceptar.

`DemoAuditoriaSeeder` (016) agrega 13 registros de auditoría de los últimos 9 días, dos de ellos de la suplente. Lee lo que crearon los demás seeders, así que va al final.

### Agregar el seeder de otra funcionalidad

Agrégalo **al final** de la lista en `config/demo.php`; así puede usar los datos de los seeders anteriores:

```php
'seeders' => [
    DemoUsuariosSeeder::class, // 001
    DemoMenoresSeeder::class,  // 005
],
```

Reglas para los seeders del demo: solo datos simulados (nunca datos reales de menores), correos de dominios de ejemplo y nombres generados con Faker.

## Entrar como…

`/demo/entrar-como` (se llega desde la franja "Modo demo" de "Iniciar sesión"):

- Lista a los usuarios agrupados por rol, con su nombre y la descripción del rol. Sin datos de menores.
- "Entrar" envía un formulario `POST` con el `user_id` en el cuerpo (nunca en la URL) y con el token CSRF. Sin token, responde 419.
- `App\Acciones\IniciarSesionDemo` inicia la sesión y registra `sesion.iniciada` con `{"origen": "modo_demo"}` en la misma transacción, y después regenera el identificador de la sesión.
- Si el usuario ya no existe (por ejemplo, porque se volvió a preparar el escenario), vuelve al selector con un aviso de error.
- Desde la 003 solo lista a las cuentas de staff que pueden entrar (activas): una invitación sin aceptar o una cuenta desactivada no aparecen, y `EntrarComoRequest` las rechaza con el mismo aviso. La suplente del escenario entra con sus permisos de suplente.
- Si no hay usuarios, muestra un estado vacío con la indicación de ejecutar `demo:preparar`.

"Cerrar sesión" es el mismo de siempre desde la 002: `App\Acciones\CerrarSesion` registra `sesion.cerrada` (sin `origen`), cierra la sesión y lleva a "Iniciar sesión", donde la franja "Modo demo" lleva de vuelta al selector. `CerrarSesionDemo` ya no existe.

## Aviso "Modo demo"

`<x-aviso-modo-demo />` pinta una franja con "Modo demo" y el enlace "Entrar como…". No pinta nada si el modo demo está inactivo. Lo incluyen los tres layouts (`app`, `publico` y `acceso`), así que también aparece en "Iniciar sesión".

## Qué reemplazó la 002

La 002 creó el inicio y el cierre de sesión reales:

- La entrada del sistema es la pantalla de iniciar sesión (con la franja "Modo demo").
- `CerrarSesionDemo` se reemplazó por `CerrarSesion`, y la ruta `cerrar-sesion` usa `CerrarSesionController`.
- El selector "Entrar como…" sigue existiendo, solo en local con el modo demo activo.

## Tiempos medidos

| Fecha | Qué | Tiempo |
|---|---|---|
| 2026-12-14 | `demo:preparar --force` (migraciones y 25 usuarios) | 6.1 s |
| pendiente | Escenarios 7 y 8 de quickstart con cronómetro: desde `demo:preparar` hasta haber entrado con un usuario de cada rol en el navegador (SC-005, menos de 2 minutos) | — |
