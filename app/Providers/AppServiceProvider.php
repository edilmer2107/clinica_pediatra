<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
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
