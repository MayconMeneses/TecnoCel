<?php

namespace App\Domain\Stores\Actions;

use App\Domain\Audit\Actions\RecordSecurityEvent;
use App\Domain\Audit\Enums\SecurityEventType;
use App\Domain\Stores\Data\StoreChange;
use App\Domain\Stores\Models\Store;
use App\Domain\Stores\PlatformConnection;
use RuntimeException;

/** Cria a loja e grava o evento na mesma transacao. Repetir com o mesmo nome nao duplica nem grava evento. */
final class CreateStore
{
    public function __construct(private readonly RecordSecurityEvent $audit) {}

    public function handle(string $name, string $operator): StoreChange
    {
        $conn = PlatformConnection::get();

        return $conn->transaction(function () use ($conn, $name, $operator): StoreChange {
            $inseridas = $conn->table('stores')->insertOrIgnore(['name' => $name]);
            $store = Store::on(PlatformConnection::NAME)->where('name', 'ilike', $name)->orderBy('id')->first();
            if ($store === null) {
                throw new RuntimeException('Nao foi possivel confirmar a loja criada.');
            }
            if ($inseridas === 1) {
                $id = (int) $store->getKey();
                PlatformConnection::context()->run($id, fn () => $this->audit->handle(
                    $conn, SecurityEventType::StoreCreated, $id, ['operator' => $operator, 'store_id' => $id],
                ));
            }

            return new StoreChange($store, $inseridas === 1);
        });
    }
}
