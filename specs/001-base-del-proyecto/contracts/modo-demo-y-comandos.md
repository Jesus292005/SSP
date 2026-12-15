# Contrato: modo demo y comandos

## Activación

| Condición | Resultado |
|---|---|
| `APP_ENV=local` y `DEMO_ACTIVO=true` | Existen `demo:preparar`, `demo.selector`, `demo.entrar` y el aviso "Modo demo". |
| Cualquier otro caso | El comando no aparece en `artisan list` y ejecutarlo da "comando no definido". Las rutas dan 404 y el aviso no se pinta. |

Fuente única: `App\Demo\ModoDemo::estaActivo()`. Prueba automática obligatoria (FR-043) con tres combinaciones: `production`+`true`, `local`+`false` y `testing`+`true`.

## `sail artisan demo:preparar`

- **Sin argumentos.** Pide confirmación interactiva ("Se borrará toda la base de datos. ¿Continuar?"), salvo con `--force`.
- **Pasos**: `migrate:fresh --force` y después cada clase de `config('demo.seeders')`, en orden.
- **Salida**: una tabla con rol, nombre completo y correo de los usuarios creados, y el mensaje "Escenario listo. Entra en /demo/entrar-como".
- **Código de salida**: 0 si termina; distinto de 0 si falla una migración o un seeder (la base puede quedar a medias, y se indica volver a ejecutarlo).

## Seeders del escenario

```php
// config/demo.php
return [
    'activo' => env('DEMO_ACTIVO', false),
    'seeders' => [
        \Database\Seeders\Demo\DemoUsuariosSeeder::class, // 001
        // 003: DemoSuplenciasSeeder, 005: DemoMenoresSeeder, 007: DemoEventosSeeder…
    ],
];
```

`DemoUsuariosSeeder` (001): 1 administradora, 4 staff y 20 padres. Correos con dominios de ejemplo, datos de `es_MX` y una contraseña aleatoria (no se usa: se entra con el selector).

## Otros comandos que documenta el manual técnico (de Laravel o del stack)

| Comando | Para qué |
|---|---|
| `./vendor/bin/sail up -d` | Levantar el entorno. |
| `./vendor/bin/sail artisan migrate` | Migraciones. |
| `./vendor/bin/sail pest` | Pruebas. |
| `./vendor/bin/sail pint --test` | Formato. |
| `./vendor/bin/sail php vendor/bin/phpstan analyse` | Larastan. |
| `./vendor/bin/sail artisan boost:mcp` | Servidor MCP de Boost (lo lanza Claude Code desde `.mcp.json`). |
