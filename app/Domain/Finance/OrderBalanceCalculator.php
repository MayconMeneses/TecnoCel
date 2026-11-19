<?php

namespace App\Domain\Finance;

use App\Domain\Finance\Data\OrderBalance;
use App\Domain\Finance\Models\ServiceOrderFinancials;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Support\Money\Money;

/**
 * Saldo da OS lido da view service_order_financials (lote 3.3, fonte unica das formulas; o gatilho tg_money_guard le a
 * mesma view). So o "quanto ainda pode receber agora" e derivado aqui: max(0, teto - recebido) quando a OS aceita
 * dinheiro. Sem coluna de saldo mantida a mao (T-11).
 */
final class OrderBalanceCalculator
{
    public static function for(ServiceOrder $os): OrderBalance
    {
        $f = ServiceOrderFinancials::query()->findOrFail($os->id);
        $limite = $f->accepts_money && $f->ceiling_amount !== null ? $f->ceiling_amount->subtract($f->received_net) : Money::zero();

        return new OrderBalance(
            $f->approved_amount,
            $f->adjustments_amount,
            $f->received_net,
            $f->charged_amount,
            $f->receivable_amount,
            $limite->isNegative() ? Money::zero() : $limite,
            $f->accepts_money,
        );
    }
}
