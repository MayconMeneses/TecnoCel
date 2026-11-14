<?php

namespace App\Domain\Stores\Actions;

use App\Domain\Audit\Actions\RecordSecurityEvent;
use App\Domain\Audit\Enums\SecurityEventSeverity;
use App\Domain\Audit\Enums\SecurityEventType;
use App\Domain\Stores\Data\StoreChange;
use App\Domain\Stores\Models\Store;
use App\Domain\Stores\PlatformConnection;
use App\Domain\Stores\StoreNotFoundException;

/** Suspende a loja (UPDATE condicional: duas execucoes simultaneas gravam um unico evento). */
final class SuspendStore
{
    public function __construct(private readonly RecordSecurityEvent $audit) {}

    public function handle(int $storeId, string $reason, string $operator): StoreChange
    {
        $conn = PlatformConnection::get();

        return $conn->transaction(function () use ($conn, $storeId, $reason, $operator): StoreChange {
            $stamp = PlatformConnection::stamp();
            $alteradas = $conn->table('stores')->where('id', $storeId)->where('status', 'active')->update([
                'status' => 'suspended', 'suspended_at' => $stamp, 'suspended_reason' => $reason, 'updated_at' => $stamp,
            ]);
            $store = Store::on(PlatformConnection::NAME)->find($storeId) ?? throw StoreNotFoundException::make();
            if ($alteradas === 1) {
                PlatformConnection::context()->run($storeId, fn () => $this->audit->handle(
                    $conn, SecurityEventType::StoreSuspended, $storeId,
                    ['operator' => $operator, 'store_id' => $storeId, 'reason_recorded' => true],
                    SecurityEventSeverity::Warning,
                ));
            }

            return new StoreChange($store, $alteradas === 1);
        });
    }
}
