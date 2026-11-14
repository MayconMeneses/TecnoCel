<?php

namespace App\Domain\Stores\Actions;

use App\Domain\Audit\Actions\RecordSecurityEvent;
use App\Domain\Audit\Enums\SecurityEventType;
use App\Domain\Stores\Data\StoreChange;
use App\Domain\Stores\Models\Store;
use App\Domain\Stores\PlatformConnection;
use App\Domain\Stores\StoreNotFoundException;

final class ReactivateStore
{
    public function __construct(private readonly RecordSecurityEvent $audit) {}

    public function handle(int $storeId, string $operator): StoreChange
    {
        $conn = PlatformConnection::get();

        return $conn->transaction(function () use ($conn, $storeId, $operator): StoreChange {
            $alteradas = $conn->table('stores')->where('id', $storeId)->where('status', 'suspended')->update([
                'status' => 'active', 'suspended_at' => null, 'suspended_reason' => null, 'updated_at' => PlatformConnection::stamp(),
            ]);
            $store = Store::on(PlatformConnection::NAME)->find($storeId) ?? throw StoreNotFoundException::make();
            if ($alteradas === 1) {
                PlatformConnection::context()->run($storeId, fn () => $this->audit->handle(
                    $conn, SecurityEventType::StoreReactivated, $storeId, ['operator' => $operator, 'store_id' => $storeId],
                ));
            }

            return new StoreChange($store, $alteradas === 1);
        });
    }
}
