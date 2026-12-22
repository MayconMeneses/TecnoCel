<?php

namespace App\Domain\Stores\Actions;

use App\Domain\Audit\Actions\RecordSecurityEvent;
use App\Domain\Audit\Enums\SecurityEventSeverity;
use App\Domain\Audit\Enums\SecurityEventType;
use App\Domain\Stores\ProvisionConnection;
use App\Domain\Stores\StoreFiles;

/**
 * Exclusao definitiva de uma loja pedida pelo Master (D-95, PLATFORM_API.md 3.1.1). O banco apaga tudo numa transacao
 * (app_private.delete_linked_store); os arquivos saem depois, porque arquivo nao volta atras se o banco falhar.
 * Repetir o pedido e seguro: sem ligacao nada e apagado do banco, e com o numero da loja ja excluida a limpeza dos
 * arquivos e refeita.
 */
final class DeleteLinkedStore
{
    public function __construct(private readonly RecordSecurityEvent $audit, private readonly StoreFiles $arquivos) {}

    /** @return array{storeId: ?int, filesRemoved: ?bool} loja nula: nenhuma ligada; arquivos nulo: nada a conferir */
    public function handle(int $clientId, string $operator, ?int $lojaExcluida = null): array
    {
        $conn = ProvisionConnection::get();
        $loja = $conn->transaction(function () use ($conn, $clientId, $operator): ?int {
            $id = $conn->table('platform_store_links')->where('client_id', $clientId)->value('store_id');
            if ($id === null) {
                return null;
            }
            $conn->statement('select app_private.delete_linked_store(?, ?)', [$clientId, (int) $id]);
            // Sem loja (store_id nulo): os eventos dela foram embora junto; este e o registro que fica.
            $this->audit->handle($conn, SecurityEventType::StoreDeleted, null,
                ['operator' => $operator, 'store_id' => (int) $id, 'client_id' => $clientId], SecurityEventSeverity::Critical);

            return (int) $id;
        });
        if ($loja === null && $lojaExcluida !== null && ! $conn->table('stores')->where('id', $lojaExcluida)->exists()) {
            return ['storeId' => null, 'filesRemoved' => $this->arquivos->deleteAll($lojaExcluida)];
        }

        return ['storeId' => $loja, 'filesRemoved' => $loja === null ? null : $this->arquivos->deleteAll($loja)];
    }
}
