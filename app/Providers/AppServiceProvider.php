<?php

namespace App\Providers;

use App\Enums\Rol;
use App\Models\User;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Facades\Gate;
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
        $this->definirGates();
    }

    /**
     * Gate de las páginas de cada rol (research §9). Se usa en las rutas con
     * `can:acceder-como-rol,<rol>`; el rol llega como texto (valor del enum Rol).
     */
    private function definirGates(): void
    {
        Gate::define('acceder-como-rol', fn (User $usuario, string $rol): bool => $usuario->rol->value === $rol);

        // Solo los padres verifican su correo (002, FR-018). Protege las rutas de verificación y
        // "Corregir mi correo" (specs/002-acceso-y-cuentas/contracts/rutas.md).
        Gate::define('verificar-correo-propio', fn (User $usuario): bool => $usuario->rol === Rol::Padre);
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
