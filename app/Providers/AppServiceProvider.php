<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Symfony\Component\Mailer\Bridge\Brevo\Transport\BrevoTransportFactory;
use Symfony\Component\Mailer\Transport\Dsn;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useTailwind();

        // El superadministrador supera cualquier verificación de permisos
        Gate::before(fn ($user) => method_exists($user, 'esSuperadmin') && $user->esSuperadmin() ? true : null);

        // DEF-011 (v1.1.0): un identificador no numérico en la URL (p. ej. /recetas/crear)
        // provocaba un error 500 de PostgreSQL; ahora la ruta no coincide y responde 404.
        foreach (['cita', 'conciliacion', 'consentimiento', 'consulta', 'cuenta', 'dispensacion', 'dosis', 'error', 'esavi', 'factura', 'inmunizacion', 'item', 'lote', 'medicamento', 'orden', 'paciente', 'receta', 'tutor', 'usuario'] as $parametro) {
            \Illuminate\Support\Facades\Route::pattern($parametro, '[0-9]+');
        }

        // Transporte de correo Brevo (API HTTPS)
        Mail::extend('brevo', fn () => (new BrevoTransportFactory())->create(
            new Dsn('brevo+api', 'default', (string) config('services.brevo.key'))
        ));

        if ($this->app->environment('production')) {
            URL::forceScheme('https');
            // Render expone la URL pública en RENDER_EXTERNAL_URL
            if ($url = env('RENDER_EXTERNAL_URL')) {
                config(['app.url' => $url]);
                URL::forceRootUrl($url);
            }
        }
    }
}
