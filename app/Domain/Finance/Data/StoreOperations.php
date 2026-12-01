<?php

namespace App\Domain\Finance\Data;

use App\Support\Money\Money;

/**
 * Vendas avulsas e despesas da loja num periodo (D-42), ao lado do resultado das OS (PeriodResult). Faturamento (D-04)
 * continua sendo so o dinheiro das OS; aqui ficam as linhas novas e o lucro liquido:
 * receita total = faturamento + vendas; lucro liquido = resultado bruto + vendas - custo das vendas - despesas.
 * D-72: vendas contam so o pago na hora (preco menos a parte fiada); o fiado recebido entra no mes em que foi recebido
 * (creditReceived), somado as vendas na receita total e no lucro.
 */
final readonly class StoreOperations
{
    public function __construct(
        public Money $sales,
        public Money $salesCost,
        public Money $expenses,
        public Money $totalRevenue,
        public Money $netResult,
        public Money $creditReceived,
    ) {}

    public static function from(PeriodResult $os, Money $vendas, Money $custoVendas, Money $despesas, ?Money $fiadoRecebido = null): self
    {
        $fiadoRecebido ??= Money::zero();

        return new self(
            $vendas,
            $custoVendas,
            $despesas,
            $os->revenue->add($vendas)->add($fiadoRecebido),
            $os->grossResult->add($vendas)->add($fiadoRecebido)->subtract($custoVendas)->subtract($despesas),
            $fiadoRecebido,
        );
    }

    /** Todos os gastos do periodo: custos das OS (diretos e de garantia), custo das vendas e despesas. */
    public function totalCosts(PeriodResult $os): Money
    {
        return $os->directCost->add($os->warrantyCost)->add($this->salesCost)->add($this->expenses);
    }
}
