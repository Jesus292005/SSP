<?php

// Configuración del repositorio que no debe perderse por accidente (FR-002 a FR-008).
// Lee los archivos tal como están en el repositorio, no la configuración cargada.

/**
 * Variables de un archivo .env, sin comentarios ni líneas vacías.
 *
 * @return array<string, string>
 */
function variablesDeEntorno(string $ruta): array
{
    $variables = [];

    foreach (file($ruta, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $linea) {
        if (str_starts_with(trim($linea), '#') || ! str_contains($linea, '=')) {
            continue;
        }

        [$nombre, $valor] = explode('=', $linea, 2);
        $variables[trim($nombre)] = trim($valor, " \"'");
    }

    return $variables;
}

it('no agrega a Claude como autor ni coautor en commits ni pull requests', function () {
    $ajustes = json_decode((string) file_get_contents(base_path('.claude/settings.json')), true);

    expect($ajustes['attribution']['commit'] ?? null)->toBe('')
        ->and($ajustes['attribution']['pr'] ?? null)->toBe('');
});

it('ignora los archivos Zone.Identifier y los certificados locales', function () {
    $lineas = array_map('trim', file(base_path('.gitignore')) ?: []);

    expect($lineas)->toContain('*:Zone.Identifier')
        ->and(array_intersect(['/docker/certs/', 'docker/certs/'], $lineas))->not->toBeEmpty();
});

it('registra el servidor MCP de Boost a través de Sail', function () {
    $mcp = json_decode((string) file_get_contents(base_path('.mcp.json')), true);
    $boost = $mcp['mcpServers']['laravel-boost'] ?? null;

    expect($boost)->not->toBeNull()
        ->and($boost['command'])->toBe('./vendor/bin/sail')
        ->and($boost['args'])->toBe(['artisan', 'boost:mcp']);
});

it('prepara Mailpit, el modo demo y APP_DEBUG solo para local en .env.example', function () {
    $variables = variablesDeEntorno(base_path('.env.example'));

    expect($variables['MAIL_HOST'] ?? null)->toBe('mailpit')
        ->and($variables)->toHaveKey('DEMO_ACTIVO');

    if (($variables['APP_DEBUG'] ?? 'false') === 'true') {
        expect($variables['APP_ENV'] ?? null)->toBe('local');
    }
});

it('usa el runtime de PHP 8.5 y MySQL 8.4 en compose.yaml', function () {
    $compose = (string) file_get_contents(base_path('compose.yaml'));

    expect($compose)->toContain('vendor/laravel/sail/runtimes/8.5')
        ->toContain("image: 'sail-8.5/app'")
        ->toContain("image: 'mysql:8.4'")
        ->not->toContain('runtimes/8.6');
});
