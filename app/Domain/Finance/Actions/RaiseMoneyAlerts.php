<?php

namespace App\Domain\Finance\Actions;

use App\Domain\Audit\Actions\RecordSecurityEvent;
use App\Domain\Audit\Enums\SecurityEventSeverity;
use App\Domain\Audit\Enums\SecurityEventType;
use App\Domain\Audit\Models\SecurityEvent;
use App\Domain\Credit\Models\CustomerDebtReceiptReversal;
use App\Domain\Finance\Enums\PaymentType;
use App\Domain\Finance\Models\FinancialAdjustment;
use App\Domain\Finance\Models\Payment;
use App\Support\Money\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Alerta de estorno ou ajuste alto (lote 6.3, D-32, resolve G-29) de UMA loja: estornos e ajustes (abatimento ou
 * acrescimo) com valor a partir de security_alerts.money_limit_cents, lancados na janela, contados por quem lancou.
 * Grava um security_alert_raised por usuario na janela, como os outros alertas. Chamar no contexto da loja.
 */
final class RaiseMoneyAlerts
{
    public const RULE = 'large_refund_or_adjustment';

    public function __construct(private readonly RecordSecurityEvent $record) {}

    /** @return list<array{rule: string, subject_user_id: int, count: int}> */
    public function handle(int $storeId, CarbonImmutable $agora): array
    {
        $limite = (int) config('security_alerts.money_limit_cents', 50000);
        if ($limite <= 0) {
            return [];
        }
        $janela = max(1, (int) config('security_alerts.window_minutes', 15));
        $faixa = [$agora->subMinutes($janela)->format('Y-m-d H:i:sP'), $agora->format('Y-m-d H:i:sP')];
        $valor = Money::ofCents($limite)->toDecimalString();

        $estornos = Payment::query()->where('store_id', $storeId)->where('type', PaymentType::Refund->value)
            ->where('amount', '>=', $valor)->whereBetween('occurred_at', $faixa)->pluck('recorded_by_user_id');
        $ajustes = FinancialAdjustment::query()->where('store_id', $storeId)
            ->where(fn ($q) => $q->where('amount', '>=', $valor)->orWhere('amount', '<=', '-'.$valor))
            ->whereBetween('created_at', $faixa)->pluck('created_by_user_id');
        $doFiado = CustomerDebtReceiptReversal::query()->where('store_id', $storeId)->whereBetween('created_at', $faixa)
            ->whereHas('receipt', fn ($q) => $q->where('amount', '>=', $valor))->pluck('recorded_by_user_id');   // D-78
        $porUsuario = $estornos->merge($ajustes)->merge($doFiado)->map(fn ($id): int => (int) $id)->countBy();

        $jaAvisados = SecurityEvent::query()->where('store_id', $storeId)->where('type', SecurityEventType::SecurityAlertRaised->value)
            ->whereBetween('occurred_at', $faixa)->get(['context'])
            ->filter(fn (SecurityEvent $e): bool => ($e->context['rule'] ?? null) === self::RULE)
            ->map(fn (SecurityEvent $e): int => (int) ($e->context['subject_user_id'] ?? 0))->all();

        $gravados = [];
        foreach ($porUsuario as $usuario => $quantos) {
            if (in_array((int) $usuario, $jaAvisados, true)) {
                continue;
            }
            $this->record->handle(DB::connection(), SecurityEventType::SecurityAlertRaised, $storeId, [
                'rule' => self::RULE, 'count' => $quantos, 'window_minutes' => $janela,
                'subject_user_id' => (int) $usuario, 'limit_cents' => $limite,
            ], SecurityEventSeverity::Warning);
            $gravados[] = ['rule' => self::RULE, 'subject_user_id' => (int) $usuario, 'count' => $quantos];
        }

        return $gravados;
    }
}
