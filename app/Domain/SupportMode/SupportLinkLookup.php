<?php

namespace App\Domain\SupportMode;

use App\Domain\Stores\ProvisionConnection;
use Illuminate\Support\Facades\Crypt;
use Throwable;

/**
 * Loja e chave pelo numero do cliente do Master (T-21). Le pela conexao da plataforma, que so enxerga as tabelas de
 * ligacao; fora de transacao. Loja suspensa ou chave que nao abre: nada (o link vale como invalido).
 */
final class SupportLinkLookup
{
    /** @return array{store_id: int, api_key: string}|null */
    public function find(int $clientId): ?array
    {
        $linha = ProvisionConnection::get()->table('platform_store_links as l')->join('stores as s', 's.id', '=', 'l.store_id')
            ->where('l.client_id', $clientId)->where('s.status', 'active')->first(['l.store_id', 'l.api_key_encrypted']);
        if ($linha === null) {
            return null;
        }
        try {
            return ['store_id' => (int) $linha->store_id, 'api_key' => Crypt::decryptString((string) $linha->api_key_encrypted)];
        } catch (Throwable) {
            return null;
        }
    }

    public function key(int $storeId): ?string
    {
        $cifrada = ProvisionConnection::get()->table('platform_store_links')->where('store_id', $storeId)->value('api_key_encrypted');
        try {
            return is_string($cifrada) ? Crypt::decryptString($cifrada) : null;
        } catch (Throwable) {
            return null;
        }
    }
}
