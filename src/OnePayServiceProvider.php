<?php
declare(strict_types=1);

namespace OnePay\Laravel;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use OnePay\Client;

final class OnePayServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/onepay.php', 'onepay');
        // Built on first use, so a site without a key still boots.
        $this->app->singleton(Client::class, fn ($app) => new Client((string) $app['config']['onepay.key'], (string) $app['config']['onepay.url']));
    }

    public function boot(): void
    {
        $this->publishes([__DIR__ . '/../config/onepay.php' => $this->app->configPath('onepay.php')], 'onepay-config');
        $path = config('onepay.webhook_path');
        // Outside the "web" group on purpose: no session and no CSRF token, the signature protects it.
        if ($path && !$this->app->routesAreCached()) Route::post($path, WebhookController::class)->name('onepay.webhook');
    }
}
