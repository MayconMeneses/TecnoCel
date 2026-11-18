<?php

namespace App\Domain\Quotes\Data;

use App\Support\Money\Money;

/**
 * Subtotal, desconto e total de uma versao; sempre calculados no servidor (FINANCIAL_RULES, EX-05). Pontos-base so
 * existem quando o desconto foi informado em percentual (10% = 1000).
 */
final readonly class QuoteTotals
{
    public function __construct(
        public Money $subtotal,
        public Money $discount,
        public Money $total,
        public ?int $discountBasisPoints = null,
    ) {}
}
