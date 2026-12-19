<?php

namespace App\Domain\Licensing\Actions;

use App\Domain\Licensing\Data\BillingFetch;
use App\Domain\Stores\ProvisionConnection;
use App\Support\Money\Money;

/**
 * Grava o resumo da mensalidade (D-86) na linha da licenca, no contexto da loja. Falha so marca billing_failure_*: o
 * ultimo resumo bom continua valendo e, sem nenhum, a loja nao e bloqueada (falha aberta). Chamado por SyncLicenses
 * depois da consulta ao Master, fora de transacao; so roda quando a licenca acabou de ser gravada (a linha existe).
 */
final class BillingSummaryWriter
{
    public function write(int $loja, BillingFetch $r): void
    {
        $conn = ProvisionConnection::get();
        $agora = now()->format('Y-m-d H:i:sP');
        $data = fn (?int $ms): ?string => $ms === null ? null : gmdate('Y-m-d H:i:s', intdiv($ms, 1000)).'+00:00';
        ProvisionConnection::context()->run($loja, function () use ($conn, $loja, $r, $agora, $data): void {
            $linha = $conn->table('store_licenses')->where('store_id', $loja);
            if (! $r->succeeded()) {
                $linha->update(['billing_failure_at' => $agora, 'billing_failure_code' => $r->failure, 'updated_at' => $agora]);

                return;
            }
            $linha->update([
                'billing_status' => $r->status, 'billing_blocked' => $r->blocked,
                'billing_amount' => Money::ofCents($r->amountCents)->toDecimalString(),
                'billing_plan_key' => $r->planKey, 'billing_plan_name' => $r->planName,
                'billing_period_end' => $data($r->periodEndMs), 'past_due_since' => $data($r->pastDueSinceMs),
                'grace_ends_at' => $data($r->graceEndsAtMs), 'auto_billing' => $r->autoBilling,
                'billing_fetched_at' => $agora, 'billing_failure_at' => null, 'billing_failure_code' => null, 'updated_at' => $agora,
            ]);
        });
    }
}
