<?php

namespace App\Providers;

use App\Demo\Comandos\PrepararDemo;
use App\Demo\ModoDemo;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Registra las rutas y el comando del modo demo solo cuando está activo (research §12).
 * Si no lo está, no existen: las URLs dan 404 y el comando no aparece en artisan list.
 */
class DemoServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if (! ModoDemo::estaActivo()) {
            return;
        }

        Route::middleware('web')->group(base_path('routes/demo.php'));

        $this->commands([PrepararDemo::class]);
    }
}
