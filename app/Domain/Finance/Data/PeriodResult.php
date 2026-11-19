<?php

namespace App\Domain\Finance\Data;

use App\Support\Money\Money;

/**
 * Resultado de um periodo da loja (FINANCIAL_RULES secao 3, formulas 5 a 9). revenue e o faturamento (recebido
 * liquido, D-04) e pode ser negativo; o a receber nunca entra aqui (FIN-D02). warrantyCost em linha propria (D-17).
 */
final readonly class PeriodResult
{
    public function __construct(
        public Money $payments,
        public Money $refunds,
        public Money $revenue,
        public Money $directCost,
        public Money $warrantyCost,
        public Money $grossResult,
    ) {}
}
