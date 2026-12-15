<?php

namespace App\Providers;

use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Registra los servicios de la aplicación.
     */
    public function register(): void
    {
        //
    }

    /**
     * Arranca los servicios de la aplicación.
     */
    public function boot(): void
    {
        $this->configurarProxiesDeConfianza();
    }

    /**
     * Confía en el proxy HTTPS de desarrollo para que Laravel genere URLs con https.
     * Se hace aquí y no en bootstrap/app.php porque allí todavía no se ha cargado el .env.
     */
    private function configurarProxiesDeConfianza(): void
    {
        $proxies = trim((string) config('app.proxies_de_confianza'));

        if ($proxies === '') {
            return;
        }

        TrustProxies::at($proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
    }
}
