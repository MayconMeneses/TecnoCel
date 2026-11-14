<?php

namespace App\Support\Tenancy;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\ServiceProvider;

final class TenancyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // scoped: reiniciado a cada job do worker e a cada requisicao (nenhum estado entre execucoes).
        $this->app->scoped(CurrentStore::class);
        $this->app->scoped(StoreContext::class, fn ($app) => new StoreContext(
            $app->make(CurrentStore::class),
            $app->make(ConnectionInterface::class),
        ));
    }
}
