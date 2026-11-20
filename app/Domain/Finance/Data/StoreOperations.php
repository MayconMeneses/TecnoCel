<?php

namespace App\Domain\Finance\Data;

use App\Support\Money\Money;

/**
 * Vendas avulsas e despesas da loja num periodo (D-42), ao lado do resultado das OS (PeriodResult). Faturamento (D-04)
 * continua sendo so o dinheiro das OS; aqui ficam as linhas novas e o lucro liquido:
 * receita total = faturamento + vendas; lucro liquido = resultado bruto + vendas - custo das vendas - despesas.
 */
final readonly class StoreOperations
{
    public function __construct(
        public Money $sales,
        public Money $salesCost,
        public Money $expenses,
        public Money $totalRevenue,
        public Money $netResult,
    ) {}

    public static function from(PeriodResult $os, Money $vendas, Money $custoVendas, Money $despesas): self
    {
        return new self(
            $vendas,
            $custoVendas,
            $despesas,
            $os->revenue->add($vendas),
            $os->grossResult->add($vendas)->subtract($custoVendas)->subtract($despesas),
        );
    }

    /** Todos os gastos do periodo: custos das OS (diretos e de garantia), custo das vendas e despesas. */
    public function totalCosts(PeriodResult $os): Money
    {
        return $os->directCost->add($os->warrantyCost)->add($this->salesCost)->add($this->expenses);
    }
}
