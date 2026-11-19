<?php

namespace App\Domain\Finance\Data;

use App\Support\Money\Money;

/**
 * Saldo da OS (FINANCIAL_RULES secoes 2 e 3). approved: ultima versao aprovada (nulo sem aprovacao). charged e
 * receivable so existem depois da entrega (D-17). limit: teto do que ainda pode ser recebido agora (aprovado ou
 * cobrado, mais ajustes, menos o recebido).
 */
final readonly class OrderBalance
{
    public function __construct(
        public ?Money $approved,
        public Money $adjustments,
        public Money $received,
        public ?Money $charged,
        public ?Money $receivable,
        public Money $limit,
        public bool $acceptsMoney,
    ) {}
}
