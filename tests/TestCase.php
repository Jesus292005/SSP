<?php

namespace Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Valores de phpunit.xml que se restauran después de una prueba que cambió el entorno.
     */
    private const ENTORNO_DE_PRUEBAS = ['APP_ENV' => 'testing', 'DEMO_ACTIVO' => 'false'];

    private bool $entornoCambiado = false;

    /**
     * Rearranca la aplicación con otro entorno y otra bandera del modo demo.
     *
     * Las rutas y el comando del modo demo, y la página de componentes, se registran al
     * arrancar según el entorno (research §12). Por eso no basta con cambiar la
     * configuración: hay que arrancar de nuevo con las variables ya fijadas.
     *
     * Fuera de APP_ENV=testing Laravel sí verifica el token CSRF: las pruebas que envían
     * formularios después de esto deben mandar un _token válido.
     */
    protected function arrancarCon(string $entorno, bool $demoActivo): void
    {
        $this->entornoCambiado = true;
        $this->fijarVariables(['APP_ENV' => $entorno, 'DEMO_ACTIVO' => $demoActivo ? 'true' : 'false']);

        $this->refreshApplication();

        // La transacción de RefreshDatabase quedó en la aplicación anterior: se abre otra
        // en la nueva para que nada de esta prueba quede guardado.
        if (in_array(RefreshDatabase::class, class_uses_recursive(static::class), true)) {
            $this->refreshDatabase();
        }
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        if ($this->entornoCambiado) {
            $this->fijarVariables(self::ENTORNO_DE_PRUEBAS);
            $this->entornoCambiado = false;
        }
    }

    /**
     * @param  array<string, string>  $variables
     */
    private function fijarVariables(array $variables): void
    {
        foreach ($variables as $nombre => $valor) {
            putenv("{$nombre}={$valor}");
            $_ENV[$nombre] = $valor;
            $_SERVER[$nombre] = $valor;
        }
    }
}
