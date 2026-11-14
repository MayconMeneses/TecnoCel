<?php

namespace App\Domain\Stores\Actions;

use App\Domain\Audit\Actions\RecordSecurityEvent;
use App\Domain\Audit\Enums\SecurityEventType;
use App\Domain\Stores\Enums\StoreStatus;
use App\Domain\Stores\Models\Store;
use App\Domain\Stores\PlatformConnection;
use Illuminate\Support\Collection;

/** Lista lojas (so a tabela stores) e registra a consulta, com store_id nulo, na mesma transacao. */
final class ListStores
{
    public function __construct(private readonly RecordSecurityEvent $audit) {}

    /** @return Collection<int, Store> */
    public function handle(string $operator, ?StoreStatus $status = null): Collection
    {
        $conn = PlatformConnection::get();

        return $conn->transaction(function () use ($conn, $operator, $status): Collection {
            $query = Store::on(PlatformConnection::NAME)->orderBy('id');
            if ($status !== null) {
                $query->where('status', $status->value);
            }
            $lojas = $query->get();
            $this->audit->handle($conn, SecurityEventType::StoreListed, null, [
                'operator' => $operator, 'filter' => $status === null ? 'all' : $status->value, 'count' => $lojas->count(),
            ]);

            return $lojas;
        });
    }
}
