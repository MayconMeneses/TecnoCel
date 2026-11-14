<?php

namespace App\Support\Tenancy;

/** Job que carrega o store_id no payload (junto com IDs, nunca o modelo). */
interface StoreScopedJob
{
    public function storeId(): int;
}
