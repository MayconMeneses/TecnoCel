<?php

namespace App\Domain\WhatsApp\Providers;

use App\Domain\WhatsApp\Gateways\CloudApiGateway;
use App\Domain\WhatsApp\Gateways\FakeGateway;
use App\Domain\WhatsApp\Gateways\GatewayResolver;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/** Binding do dominio WhatsApp: gateways e resolvedor como singletons (o fake guarda os envios em memoria) e rotas do webhook. */
final class WhatsAppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(FakeGateway::class);
        $this->app->singleton(CloudApiGateway::class);
        $this->app->singleton(GatewayResolver::class);
    }

    public function boot(): void
    {
        RateLimiter::for('whatsapp-webhook', fn () => Limit::perMinute((int) config('whatsapp.webhook.rate_per_minute', 300))->by((string) request()->ip()));

        // Fora do grupo web (sem sessao, cookie nem CSRF), so com o limite de taxa.
        if (! $this->app->routesAreCached()) {
            Route::middleware('throttle:whatsapp-webhook')->group(base_path('routes/whatsapp.php'));
        }
    }
}
