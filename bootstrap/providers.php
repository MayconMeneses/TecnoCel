<?php

use App\Domain\Identity\Providers\AuthorizationServiceProvider;
use App\Domain\WhatsApp\Providers\WhatsAppServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\FortifyServiceProvider;
use App\Support\Tenancy\TenancyServiceProvider;

return [
    AppServiceProvider::class,
    AuthorizationServiceProvider::class,
    FortifyServiceProvider::class,
    TenancyServiceProvider::class,
    WhatsAppServiceProvider::class,
];
