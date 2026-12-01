<?php

namespace App\Domain\Reports;

use App\Domain\Finance\Data\PeriodResult;
use App\Domain\Finance\Data\StoreOperations;
use App\Support\Money\Money;

/**
 * Todos os indicadores do catalogo (D-29) de um periodo da loja atual, numa estrutura so: a tela (REQ-029) e o CSV
 * (R-6) leem daqui, para os dois mostrarem os mesmos numeros. So contagens e valores; nenhum dado pessoal.
 */
final readonly class StoreReport
{
    /**
     * @param  array{received: int, received_returns: int, delivered: int, delivered_not_repaired: int, completed: int, finished_not_repaired: int, cancelled: int}  $counts
     * @param  array{in_progress: int, awaiting_approval: int, awaiting_part: int}  $position
     * @param  list<array{service: string, kind: string, items: int, quantity: int}>  $services
     * @param  array{total: int, covered: int, not_covered: int, pending: int}  $returns
     * @param  array<string, Money>  $receipts
     * @param  Money  $creditOpen  fiado de vendas em aberto no fim do periodo (D-72), fora do faturamento
     * @param  array{surcharge: Money, fee: Money}  $card  acrescimo e taxa do cartao (D-67), fora do faturamento
     */
    public function __construct(
        public array $counts,
        public array $position,
        public int $customers,
        public array $services,
        public array $returns,
        public array $receipts,
        public PeriodResult $result,
        public Money $receivable,
        public Money $charged,
        public StoreOperations $operations,
        public array $card,
        public Money $creditOpen,
    ) {}

    public static function build(Period $p): self
    {
        $os = app(OrderIndicators::class);
        $servicos = app(ServiceIndicators::class);
        $fin = app(FinancialIndicators::class);

        $resultado = $fin->result($p);

        return new self(
            $os->counts($p),
            $os->positionAtEnd($p),
            $servicos->customersServed($p),
            $servicos->services($p),
            $servicos->warrantyReturns($p),
            $fin->receiptsByMethod($p),
            $resultado,
            $fin->receivableAtEnd($p),
            $fin->chargedInPeriod($p),
            $fin->operations($p, $resultado),
            $fin->cardTotals($p),
            $fin->creditOpenAtEnd($p),
        );
    }
}
