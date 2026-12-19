<?php

namespace App\Domain\WhatsApp\Jobs;

use App\Domain\Communication\Models\CustomerFollowUp;
use App\Domain\Licensing\BillingStatus;
use App\Domain\WhatsApp\Models\WhatsAppMessage;
use App\Domain\WhatsApp\Sending\AfterSalesEligibility;
use App\Domain\WhatsApp\Sending\MessageOutcome;
use App\Support\Tenancy\StoreJobMiddleware;
use App\Support\Tenancy\StoreScopedJob;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Carbon;

/**
 * Agenda o pos-venda vencido de UMA loja (lote 4.4, REQ-034, REQ-039). Carrega so o store_id; o contexto vem do
 * StoreJobMiddleware (sem loja, falha). Trava as tarefas vencidas com SKIP LOCKED: duas execucoes do agendador nao
 * pegam a mesma. Sem elegibilidade, a tarefa e cancelada com o motivo; com elegibilidade, nasce UMA mensagem por
 * tarefa (indice unico) e o envio vai para outro job, depois do commit. Nenhuma chamada HTTP aqui. Loja bloqueada por
 * falta de pagamento (G-35, T-22): nada sai; as tarefas ficam pendentes e voltam depois do pagamento.
 */
final class DispatchDueFollowUps implements ShouldQueue, StoreScopedJob
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public const BATCH = 100;

    public function __construct(private readonly int $storeId) {}

    public function storeId(): int
    {
        return $this->storeId;
    }

    /** @return list<object> */
    public function middleware(): array
    {
        return [new StoreJobMiddleware];
    }

    public function handle(BillingStatus $cobranca): void
    {
        MessageOutcome::closeStale();
        if ($cobranca->blocked($this->storeId)) {
            return;
        }
        $agora = Carbon::now();
        $tarefas = CustomerFollowUp::query()->where('status', 'pending')->where('due_at', '<=', $agora->format('Y-m-d H:i:sP'))
            ->orderBy('due_at')->limit(self::BATCH)->lock('for update skip locked')->get();

        foreach ($tarefas as $tarefa) {
            $ok = AfterSalesEligibility::check($tarefa->customer_id, $tarefa->service_order_id);
            if ($ok['reason'] !== null || $ok['template'] === null || $ok['phone'] === null) {
                $tarefa->forceFill(['status' => 'cancelled', 'cancel_reason' => $ok['reason'] ?? 'sem_modelo_aprovado'])->save();

                continue;
            }
            $mensagem = (new WhatsAppMessage)->forceFill([
                'store_id' => $this->storeId,
                'customer_id' => $tarefa->customer_id,
                'service_order_id' => $tarefa->service_order_id,
                'follow_up_id' => $tarefa->id,
                'template_id' => $ok['template']->id,
                'kind' => 'after_sales',
                'to_phone' => $ok['phone'],
                'idempotency_key' => "after_sales:{$tarefa->service_order_id}:{$tarefa->id}",
                'status' => 'queued',
            ]);
            $mensagem->save();
            $tarefa->forceFill(['status' => 'processing'])->save();
            SendWhatsAppMessage::dispatch($this->storeId, $mensagem->id)->afterCommit();
        }
    }
}
