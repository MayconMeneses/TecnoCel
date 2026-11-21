<?php

namespace App\Domain\Stock\Providers;

use App\Domain\Stock\Models\StockItem;
use App\Domain\Stock\Policies\StockItemPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

/** Dominio Stock (D-50): Policy do estoque. */
final class StockServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::policy(StockItem::class, StockItemPolicy::class);
    }
}
