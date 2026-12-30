<?php

namespace App\Providers;

use App\Enums\Rol;
use App\Enums\RolEfectivo;
use App\Enums\TipoAviso;
use App\Models\User;
use App\Policies\StaffPolicy;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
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
        $this->definirLimitesDeIntentos();
        $this->configurarCorreos();
    }

    /**
     * Límites propios de la 002 (research §7) y de la 003. El de iniciar sesión lo da Fortify.
     */
    private function definirLimitesDeIntentos(): void
    {
        $avisoDeEspera = fn (): RedirectResponse => back()->with('aviso', [
            'tipo' => TipoAviso::Advertencia->value,
            'titulo' => 'Espera unos minutos',
            'texto' => 'Hiciste varios intentos seguidos. Espera unos minutos antes de volver a intentarlo.',
        ]);

        RateLimiter::for('recuperar-contrasena', fn (Request $request): Limit => Limit::perHour(6)
            ->by('recuperar|'.$request->ip())
            ->response($avisoDeEspera));

        RateLimiter::for('reenviar-verificacion', fn (Request $request): array => [
            Limit::perMinute(1)->by('minuto|'.$request->user()?->getAuthIdentifier())->response($avisoDeEspera),
            Limit::perHour(6)->by('hora|'.$request->user()?->getAuthIdentifier())->response($avisoDeEspera),
        ]);

        // Crear cuenta envía el correo 1 y su validación dice si un correo ya está registrado:
        // se limita por IP. El valor deja margen para varias familias en la misma red (FIAD).
        RateLimiter::for('crear-cuenta', fn (Request $request): Limit => Limit::perHour(10)
            ->by('crear-cuenta|'.$request->ip())
            ->response($avisoDeEspera));

        // "Mi cuenta" envía el correo 1 solo si cambia el correo: los demás datos no se limitan
        // (issue #11: la cuenta sigue verificada y podría repetir el cambio sin fin).
        RateLimiter::for('cambiar-correo', fn (Request $request): Limit => $request->string('email')->trim()->lower()->toString() === $request->user()?->email
            ? Limit::none()
            : Limit::perHour(6)
                ->by('cambiar-correo|'.$request->user()?->getAuthIdentifier())
                ->response($avisoDeEspera));

        // "Corregir mi correo" pide la contraseña y envía el correo 1: se limita por cuenta,
        // como el reenvío.
        RateLimiter::for('corregir-correo', fn (Request $request): Limit => Limit::perHour(6)
            ->by('corregir-correo|'.$request->user()?->getAuthIdentifier())
            ->response($avisoDeEspera));

        // "Continuar con Google" (004, FR-030).
        RateLimiter::for('google', fn (Request $request): Limit => Limit::perMinute(30)
            ->by('google|'.$request->ip())
            ->response($avisoDeEspera));

        // Activar la cuenta de staff (003, research §5): 10 por minuto por IP en GET y POST, para
        // frenar intentos de adivinar enlaces. Es el throttle:10,1 del contrato, con el aviso de espera.
        RateLimiter::for('activar-cuenta', fn (Request $request): Limit => Limit::perMinute(10)
            ->by('activar-cuenta|'.$request->ip())
            ->response($avisoDeEspera));
    }

    /**
     * Correos del sistema que manda Laravel (docs/correos.md; contracts/correos-y-comando.md).
     */
    private function configurarCorreos(): void
    {
        // Correo 1: verificación de correo.
        VerifyEmail::toMailUsing(fn (User $cuenta, string $enlace): MailMessage => (new MailMessage)
            ->subject('Confirma tu correo')
            ->view('correos.verificacion', ['cuenta' => $cuenta, 'enlace' => $enlace]));

        // Correo 2: recuperación de contraseña. El enlace lleva el correo cifrado y nunca en
        // claro (research §4; FR-034).
        ResetPassword::createUrlUsing(fn (User $cuenta, string $token): string => $this->enlaceDeRecuperacion($cuenta, $token));

        ResetPassword::toMailUsing(fn (User $cuenta, string $token): MailMessage => (new MailMessage)
            ->subject('Crea una nueva contraseña')
            ->view('correos.recuperacion', ['enlace' => $this->enlaceDeRecuperacion($cuenta, $token)]));
    }

    private function enlaceDeRecuperacion(User $cuenta, string $token): string
    {
        return route('password.reset', [
            'token' => $token,
            'cuenta' => Crypt::encryptString($cuenta->getEmailForPasswordReset()),
        ]);
    }

    /**
     * Gate de las páginas de cada rol (research §9 de la 002 y §2 de la 003). Se usa en las rutas
     * con `can:acceder-como-rol,<rol>`; el rol llega como texto (valor del enum Rol).
     *
     * Las páginas de administración admiten a la suplente vigente. Las de staff, a toda cuenta
     * staff activa, también durante una suplencia. Las acciones exclusivas de la administradora no
     * bastan con este Gate: llevan su Policy (StaffPolicy y SuplenciaPolicy).
     */
    private function definirGates(): void
    {
        Gate::define('acceder-como-rol', fn (User $usuario, string $rol): bool => match ($rol) {
            Rol::Administradora->value => in_array($usuario->rolEfectivo(), [RolEfectivo::Administradora, RolEfectivo::Suplente], true),
            default => $usuario->rol->value === $rol && $usuario->puedeEntrar(),
        });

        // Solo los padres verifican su correo (002, FR-018). Protege las rutas de verificación y
        // "Corregir mi correo" (specs/002-acceso-y-cuentas/contracts/rutas.md).
        Gate::define('verificar-correo-propio', fn (User $usuario): bool => $usuario->rol === Rol::Padre);

        // "Crear contraseña" en "Mi cuenta": solo quien no tiene (004, FR-020).
        Gate::define('crear-contrasena-propia', fn (User $usuario): bool => ! $usuario->tieneContrasena());

        // El modelo User no tiene otra Policy y el nombre en español no se descubre solo (research §9).
        Gate::policy(User::class, StaffPolicy::class);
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
