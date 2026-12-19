<?php

namespace App\Http\Controllers\Billing;

use App\Domain\Identity\Models\User;
use App\Domain\Licensing\BillingStatus;
use App\Support\Money\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * "Sua mensalidade" (D-86): so leitura do ultimo resumo vindo do Master (valor desta loja, vencimento, situacao e prazo
 * do atraso). O botao de pagar e outra rota (BillingCheckoutController), fora da transacao da loja.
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
        $data = fn (mixed $v): ?string => is_string($v) ? Carbon::parse($v)->setTimezone((string) config('app.timezone'))->format('d/m/Y') : null;

        return view('billing.show', ['resumo' => $r === null ? null : [
            'situacao' => self::SITUACOES[(string) $r->billing_status] ?? 'Situação desconhecida',
            'status' => (string) $r->billing_status,
            'bloqueada' => $r->billing_blocked === true,
            'valor' => is_string($r->billing_amount) ? Money::fromDecimalString($r->billing_amount)->format() : null,
            'plano' => is_string($r->billing_plan_name) ? $r->billing_plan_name : null,
            'vencimento' => $data($r->billing_period_end),
            'prazo' => $data($r->grace_ends_at),
            'automatica' => $r->auto_billing === true,
            'atualizado' => is_string($r->billing_fetched_at) ? Carbon::parse($r->billing_fetched_at)->setTimezone((string) config('app.timezone'))->format('d/m/Y H:i') : null,
            'falhou' => is_string($r->billing_failure_code),
            'pagar' => $r->billing_blocked === true || ! ($r->auto_billing === true && $r->billing_status === 'active'),
        ]]);
    }
}
