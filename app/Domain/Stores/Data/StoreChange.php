<?php

namespace App\Domain\Stores\Data;

use App\Domain\Stores\Models\Store;

/** Resultado de uma Action de plataforma: a loja e se houve mudanca (false = repeticao segura, nada gravado). */
final readonly class StoreChange
{
    public function __construct(public Store $store, public bool $changed) {}
}
