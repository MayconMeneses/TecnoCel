<?php

use App\Domain\Finance\Providers\FinanceServiceProvider;
use App\Domain\Identity\Providers\AuthorizationServiceProvider;
use App\Domain\Quotes\Providers\QuotesServiceProvider;
use App\Domain\Stock\Providers\StockServiceProvider;
use App\Domain\WhatsApp\Providers\WhatsAppServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\FortifyServiceProvider;
use App\Support\Tenancy\TenancyServiceProvider;

return [
    AppServiceProvider::class,
    AuthorizationServiceProvider::class,
    FinanceServiceProvider::class,
    FortifyServiceProvider::class,
    QuotesServiceProvider::class,
    StockServiceProvider::class,
    TenancyServiceProvider::class,
    WhatsAppServiceProvider::class,
];
