<?php

namespace App\Http\Controllers\Billing;

use App\Domain\Finance\PeriodResultCalculator;
use App\Domain\Identity\Models\User;
use App\Domain\Licensing\BillingStatus;
use App\Support\Money\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * "Sua mensalidade" (D-86): so leitura do ultimo resumo vindo do Master (valor desta loja, vencimento, situacao e prazo
 * do atraso). O botao de pagar e outra rota (BillingCheckoutController), fora da transacao da loja. Mensalidade zero
 * (D-88 do Master): a loja esta sem cobranca, nunca e bloqueada por pagamento e nao ve o botao de pagar.
 */
final class BillingController
{
    public const SITUACOES = [
        'trial' => 'Período de teste', 'active' => 'Em dia', 'past_due' => 'Em atraso', 'payment_pending' => 'Aguardando pagamento',
        'ended' => 'Período de teste encerrado', 'canceled' => 'Cancelada', 'suspended' => 'Suspensa', 'cancel_at_period_end' => 'Cancela no fim do período',
    ];

    public function __invoke(Request $request, BillingStatus $cobranca): View
    {
        $user = $request->user();
        $r = $user instanceof User ? $cobranca->summary($user->store_id) : null;
        $semCobranca = $r !== null && self::semCobranca($r->billing_amount);
        $data = fn (mixed $v): ?string => is_string($v) ? Carbon::parse($v)->setTimezone(PeriodResultCalculator::TIMEZONE)->format('d/m/Y') : null;

        return view('billing.show', ['resumo' => $r === null ? null : [
            'situacao' => $semCobranca ? 'Sem cobrança' : (self::SITUACOES[(string) $r->billing_status] ?? 'Situação desconhecida'),
            'semCobranca' => $semCobranca,
            'status' => (string) $r->billing_status,
            'bloqueada' => $r->billing_blocked === true,
            'valor' => is_string($r->billing_amount) ? Money::fromDecimalString($r->billing_amount)->format() : null,
            'plano' => is_string($r->billing_plan_name) ? $r->billing_plan_name : null,
            'vencimento' => $data($r->billing_period_end),
            'prazo' => $data($r->grace_ends_at),
            'automatica' => $r->auto_billing === true,
            'atualizado' => is_string($r->billing_fetched_at) ? Carbon::parse($r->billing_fetched_at)->setTimezone(PeriodResultCalculator::TIMEZONE)->format('d/m/Y H:i') : null,
            'falhou' => is_string($r->billing_failure_code),
            'pagar' => ! $semCobranca && ($r->billing_blocked === true || ! ($r->auto_billing === true && $r->billing_status === 'active')),
        ]]);
    }

    /** Valor do mes igual a zero: a loja esta sem cobranca (D-88 do Master). */
    public static function semCobranca(mixed $valor): bool
    {
        return is_string($valor) && Money::fromDecimalString($valor)->isZero();
    }
}
