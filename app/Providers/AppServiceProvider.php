<?php

namespace App\Providers;

use App\Domain\Identity\TenantUserProvider;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Auth::provider('tenant', fn ($app, array $config) => new TenantUserProvider($app['hash'], $config['model']));
    }
}
