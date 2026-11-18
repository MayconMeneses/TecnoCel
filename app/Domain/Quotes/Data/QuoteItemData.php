<?php

namespace App\Domain\Quotes\Data;

use App\Domain\Quotes\Enums\QuoteItemKind;
use App\Support\Money\Money;

/** Uma linha ja validada do orcamento: quantidade inteira e preco unitario em Money. */
final readonly class QuoteItemData
{
    public function __construct(
        public QuoteItemKind $kind,
        public string $description,
        public int $quantity,
        public Money $unitPrice,
    ) {}

    public function lineTotal(): Money
    {
        return $this->unitPrice->multiply($this->quantity);
    }
}
