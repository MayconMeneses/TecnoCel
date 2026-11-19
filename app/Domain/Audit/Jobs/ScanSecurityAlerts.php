<?php

namespace App\Domain\Audit\Jobs;

use App\Domain\Audit\Actions\RaiseSecurityAlerts;
use App\Support\Tenancy\StoreJobMiddleware;
use App\Support\Tenancy\StoreScopedJob;
use Carbon\CarbonImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/** Varredura de alertas de UMA loja (lote 6.3). Carrega so o store_id; o contexto vem do StoreJobMiddleware. */
final class ScanSecurityAlerts implements ShouldQueue, StoreScopedJob
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public function __construct(private readonly int $storeId) {}

    public function storeId(): int
    {
        return $this->storeId;
    }

    /** @return list<object> */
    public function middleware(): array
    {
        return [new StoreJobMiddleware];
    }

    public function handle(RaiseSecurityAlerts $alertas): void
    {
        $alertas->handle($this->storeId, CarbonImmutable::now());
    }
}
