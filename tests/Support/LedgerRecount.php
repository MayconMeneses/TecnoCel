<?php

namespace Tests\Support;

use App\Domain\Finance\Enums\PaymentType;
use App\Domain\Finance\Models\FinancialAdjustment;
use App\Domain\Finance\Models\Payment;
use App\Domain\Finance\Models\ServiceOrderCost;
use App\Domain\Reports\Period;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Support\Money\Money;
use Carbon\CarbonInterface;

/**
 * Recontagem independente dos livros (G5-01, lote 5.4): carrega as linhas de payments, service_order_costs,
 * financial_adjustments e service_orders da loja do contexto e soma em PHP, linha a linha, com Money. Nao usa a camada
 * Reports nem o PeriodResultCalculator, para a conciliacao comparar duas contas feitas por caminhos diferentes.
 * Chamar dentro de F::em.
 */
final class LedgerRecount
{
    /** @return array{payments: int, refunds: int, costs: int, receivable: int, charged: int, received: int, delivered: int} centavos e contagens */
    public static function of(Period $p): array
    {
        $dentro = fn (?CarbonInterface $t): bool => $t !== null && $t->greaterThanOrEqualTo($p->start) && $t->lessThan($p->end);
        $ate = fn (?CarbonInterface $t): bool => $t !== null && $t->lessThan($p->end);
        $pagamentos = Payment::query()->get(['service_order_id', 'type', 'amount', 'occurred_at']);
        $ajustes = FinancialAdjustment::query()->get(['service_order_id', 'amount', 'created_at']);

        $soma = fn (iterable $linhas): int => array_sum(array_map(fn ($l): int => $l->amount->cents(), [...$linhas]));
        $pagos = $soma($pagamentos->filter(fn ($x) => $x->type === PaymentType::Payment && $dentro($x->occurred_at)));
        $estornos = $soma($pagamentos->filter(fn ($x) => $x->type === PaymentType::Refund && $dentro($x->occurred_at)));

        $custos = 0;
        foreach (ServiceOrderCost::query()->get(['amount', 'incurred_at', 'voided_at']) as $c) {
            $custos += ($dentro($c->incurred_at) ? $c->amount->cents() : 0) - ($dentro($c->voided_at) ? $c->amount->cents() : 0);
        }

        $receber = 0;
        $cobrado = 0;
        $pagosPorOs = $pagamentos->groupBy('service_order_id');
        $ajustesPorOs = $ajustes->groupBy('service_order_id');
        $ordens = ServiceOrder::query()->get(['id', 'received_at', 'delivered_at', 'charged_base_amount']);
        foreach ($ordens->filter(fn ($o) => $ate($o->delivered_at)) as $o) {
            $base = Money::fromDecimalString((string) $o->charged_base_amount)->cents();
            $daOs = $ajustesPorOs->get($o->id, collect());
            $ajusteAteFim = $soma($daOs->filter(fn ($a) => $ate($a->created_at)));
            $recebido = 0;
            foreach ($pagosPorOs->get($o->id, collect())->filter(fn ($x) => $ate($x->occurred_at)) as $x) {
                $recebido += $x->type === PaymentType::Payment ? $x->amount->cents() : -$x->amount->cents();
            }
            $receber += max(0, $base + $ajusteAteFim - $recebido);
            if ($dentro($o->delivered_at)) {
                $cobrado += $base + $soma($daOs->filter(fn ($a) => $a->created_at->lessThanOrEqualTo($o->delivered_at)));
            }
            $cobrado += $soma($daOs->filter(fn ($a) => $dentro($a->created_at) && $a->created_at->greaterThan($o->delivered_at)));
        }

        return [
            'payments' => $pagos, 'refunds' => $estornos, 'costs' => $custos, 'receivable' => $receber, 'charged' => $cobrado,
            'received' => $ordens->filter(fn ($o) => $dentro($o->received_at))->count(),
            'delivered' => $ordens->filter(fn ($o) => $dentro($o->delivered_at))->count(),
        ];
    }
}
