<?php

namespace App\Domain\Printing;

use App\Domain\Printing\EscPos\Ticket;
use App\Domain\Settings\Models\StoreSettings;
use App\Domain\Stores\Models\Store;

/** Topo do cupom que nao e nota: nome da loja em letra dupla, endereco e telefone. */
final class StoreHeader
{
    public static function put(Ticket $t, int $storeId): Ticket
    {
        $s = StoreSettings::query()->first();
        $nome = trim((string) $s?->trade_name);
        $t->center()->big($nome !== '' ? $nome : (string) Store::query()->whereKey($storeId)->value('name'));
        foreach (array_filter([trim((string) $s?->address), trim((string) $s?->phone)]) as $linha) {
            $t->line($linha);
        }

        return $t->left()->rule();
    }
}
