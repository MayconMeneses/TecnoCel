<?php

namespace App\Domain\Finance;

use App\Domain\Finance\Data\OrderBalance;
use App\Domain\Finance\Enums\PaymentType;
use App\Domain\Finance\Models\FinancialAdjustment;
use App\Domain\Finance\Models\Payment;
use App\Domain\Quotes\Enums\QuoteStatus;
use App\Domain\Quotes\Models\QuoteVersion;
use App\Domain\ServiceOrders\Enums\ServiceOrderOutcome;
use App\Domain\ServiceOrders\Enums\ServiceOrderStatus;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Support\Money\Money;

/**
 * Calcula o saldo da OS a partir dos livros (sem coluna de saldo mantida a mao, T-11). Somas por SUM(numeric) no banco.
 * Mesmas regras do gatilho tg_money_guard: base = cobrado depois da entrega, senao o aprovado vigente; OS sem conserto
 * nao recebe dinheiro. A view service_order_financials (lote 3.3) passa a ser a fonte unica das formulas.
 */
final class OrderBalanceCalculator
{
    public static function for(ServiceOrder $os): OrderBalance
    {
        $aprovada = QuoteVersion::query()->where('service_order_id', $os->id)->where('status', QuoteStatus::Approved)->orderByDesc('number')->first();
        $aprovado = $aprovada?->total_amount;
        $ajustes = self::soma(FinancialAdjustment::query()->where('service_order_id', $os->id)->sum('amount'));
        $pagos = self::soma(Payment::query()->where('service_order_id', $os->id)->where('type', PaymentType::Payment)->sum('amount'));
        $estornos = self::soma(Payment::query()->where('service_order_id', $os->id)->where('type', PaymentType::Refund)->sum('amount'));
        $recebido = $pagos->subtract($estornos);

        $entregue = $os->status === ServiceOrderStatus::Delivered;
        $aceita = $aprovado !== null && $os->outcome !== ServiceOrderOutcome::NotRepaired;
        $base = $entregue && $os->charged_base_amount !== null ? Money::fromDecimalString($os->charged_base_amount) : ($aprovado ?? Money::zero());
        $teto = $base->add($ajustes);
        $cobrado = $entregue ? $teto : null;
        $aReceber = $cobrado === null ? null : self::naoNegativo($cobrado->subtract($recebido));

        return new OrderBalance($aprovado, $ajustes, $recebido, $cobrado, $aReceber, $aceita ? self::naoNegativo($teto->subtract($recebido)) : Money::zero(), $aceita);
    }

    private static function soma(mixed $valor): Money
    {
        return Money::fromDecimalString(is_string($valor) ? $valor : '0.00');
    }

    private static function naoNegativo(Money $m): Money
    {
        return $m->isNegative() ? Money::zero() : $m;
    }
}
