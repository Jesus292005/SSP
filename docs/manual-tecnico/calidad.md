# Calidad: pruebas, formato y análisis estático

Una tarea solo está terminada cuando pasan las tres verificaciones: **Pest**, **Pint** y **Larastan** (constitución, "Pruebas y calidad"). Se ejecutan en tu máquina antes de cada commit y otra vez en GitHub Actions en cada pull request.

## Ejecutarlas en local

Con Sail levantado (`./vendor/bin/sail up -d`):

```bash
./vendor/bin/sail pest                              # pruebas
./vendor/bin/sail pint --test                       # formato (solo revisa)
./vendor/bin/sail php vendor/bin/phpstan analyse    # análisis estático (Larastan)
```

| Herramienta | Configuración | Qué revisa |
|---|---|---|
| Pest | `phpunit.xml`, `tests/Pest.php` | Pruebas unitarias (`tests/Unit`), de integración (`tests/Feature`) y de arquitectura (`tests/ArquitecturaTest.php`). |
| Pint | `pint.json` (preset `laravel`) | Estilo del código PHP. |
| Larastan | `phpstan.neon` (nivel 6, sin *baseline*) | Tipos y errores de PHP en `app/`, `config/`, `database/` y `routes/`. |

### Pest

- Las pruebas usan **MySQL**, el mismo motor que la aplicación, en la base `testing` que Sail crea automáticamente. Nunca SQLite. `phpunit.xml` fija `DB_CONNECTION=mysql` y `DB_DATABASE=testing`, así que las pruebas no tocan tus datos de desarrollo.
- Las pruebas de `tests/Feature` reinician la base en cada prueba (`RefreshDatabase`).
- Los datos se generan con *factories* (`database/factories/`), con nombres en español (`es_ES`, porque FakerPHP no trae `es_MX`) y correos de dominios de ejemplo.
- Para correr solo una parte: `./vendor/bin/sail pest tests/Unit` o `./vendor/bin/sail pest --filter="iniciales"`.
- `phpunit.xml` fija `DEMO_ACTIVO=false`, para que el modo demo esté apagado salvo en las pruebas que lo encienden a propósito.

Qué se espera de las pruebas (constitución, principio VI):

- Al menos una prueba automática por criterio de aceptación.
- Para cada permiso, pruebas de **acceso denegado** con los roles que no lo tienen.
- Los comportamientos que solo existen con JavaScript en el navegador (animaciones, foco, temporizadores, teclas) se prueban por su HTML y sus atributos, y su interacción se revisa a mano con la lista de pasos del `quickstart.md` de la funcionalidad. No se usan pruebas con navegador.

### Pruebas de arquitectura

`tests/ArquitecturaTest.php` comprueba en cada ejecución reglas de la constitución:

- No quedan `dd`, `dump`, `ray`, `var_dump` ni `print_r`.
- Las clases de `app/Acciones` tienen un solo método público, `ejecutar`.
- `app/Enums` solo contiene enums.
- El código de `app/` no escribe en el log (así ningún dato personal ni de menores termina en los registros técnicos).
- Los controladores no consultan la base de datos con la fachada `DB`.

Si una regla falla, corrige el código. No cambies la prueba para que pase; si de verdad hace falta una excepción, se acuerda en el equipo y se documenta.

### Pint

Para corregir el formato automáticamente: `./vendor/bin/sail pint`. Después revisa el cambio con `git diff` y vuelve a ejecutar `pint --test`.

### Larastan

- No se usa *baseline* ni comentarios `@phpstan-ignore`. Un error de Larastan casi siempre es un error real o un tipo mal declarado: se corrige la causa.
- Para las columnas con *cast* (por ejemplo `User::$rol`, que es el enum `Rol`), declara el tipo con `@property` en el PHPDoc del modelo. Larastan deduce los tipos de las migraciones y no ve los *casts* en todos los casos.

## Integración continua: `.github/workflows/calidad.yml`

Corre en cada pull request y en cada push a `main`:

1. Levanta un servicio `mysql:8.4` con la base `testing`.
2. Instala PHP 8.5 con `shivammathur/setup-php`.
3. `composer install`, `npm ci` y `npm run build`.
4. Copia `.env.example` a `.env` y genera la clave.
5. Ejecuta Pest, Pint (`--test`) y Larastan. Los tres corren aunque falle alguno de los anteriores, para ver todos los errores en una sola ejecución; el job falla si cualquiera falló.

Un pull request no se integra si alguno de los tres pasos falla.

## Si falla un pull request

1. En GitHub, abre la pestaña **Checks** del pull request, entra al flujo **Calidad** y busca los pasos en rojo (puede haber más de uno).
2. Reprodúcelo en local con el mismo comando (tabla de arriba).
3. Casos frecuentes:
   - **Pint**: ejecuta `./vendor/bin/sail pint`, revisa el cambio y haz commit.
   - **Pest pasa en local pero falla en GitHub**: suele ser una prueba que depende del `.env` local. Las pruebas deben depender solo de `phpunit.xml` y de `.env.example`.
   - **Falla `npm run build`**: ejecuta `./vendor/bin/sail npm ci && ./vendor/bin/sail npm run build` en local; puede faltar actualizar `package-lock.json`.
4. Sube la corrección a la misma rama: el flujo vuelve a correr solo.
