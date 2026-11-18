<?php

namespace App\Domain\Quotes\Providers;

use App\Domain\Quotes\Models\QuoteVersion;
use App\Domain\Quotes\Policies\QuotePolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/** Dominio Quotes: Policy do orcamento e rotas proprias (routes/quotes.php), no grupo web. */
final class QuotesServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::policy(QuoteVersion::class, QuotePolicy::class);

        if (! $this->app->routesAreCached()) {
            Route::middleware('web')->group(base_path('routes/quotes.php'));
        }
    }
}
