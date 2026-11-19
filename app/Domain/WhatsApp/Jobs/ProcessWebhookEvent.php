<?php

namespace App\Domain\WhatsApp\Jobs;

use App\Domain\Communication\Actions\ApplyOptOutMessage;
use App\Domain\WhatsApp\Webhook\ApplyStatusEvent;
use App\Support\Tenancy\StoreJobMiddleware;
use App\Support\Tenancy\StoreScopedJob;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\DB;

/**
 * Processa um evento gravado de webhook. Carrega so IDs (store_id e event_id); o contexto da loja vem do
 * StoreJobMiddleware. Idempotente: evento ja processado e ignorado. Status sem mensagem correspondente (o webhook
 * pode chegar antes de o envio gravar o wamid) volta para a fila ate MAX_ATTEMPTS e depois e encerrado com erro.
 */
final class ProcessWebhookEvent implements ShouldQueue, StoreScopedJob
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public const MAX_ATTEMPTS = 5;

    public int $tries = self::MAX_ATTEMPTS + 1;

    public function __construct(private readonly int $storeId, private readonly int $eventId)
    {
        // Despacho so depois do commit da transacao que gravou o evento.
        $this->afterCommit();
    }

    public function storeId(): int
    {
        return $this->storeId;
    }

    /** @return list<object> */
    public function middleware(): array
    {
        return [new StoreJobMiddleware];
    }

    public function handle(ApplyStatusEvent $apply, ApplyOptOutMessage $optOut): void
    {
        $evento = DB::table('whatsapp_webhook_events')->where('store_id', $this->storeId)->where('id', $this->eventId)->lockForUpdate()->first();
        if ($evento === null || $evento->processed_at !== null) {
            return;
        }
        $erro = null;
        if ($evento->event_type === 'message') {
            // Lote 4.1 (G4-07): "SAIR", "PARAR"... revoga o consentimento e cancela o pos-venda; outras mensagens so
            // ficam registradas.
            /** @var array<string, mixed> $mensagem */
            $mensagem = json_decode((string) $evento->payload, true, 8, JSON_THROW_ON_ERROR);
            $optOut->handle($mensagem);
        }
        if ($evento->event_type === 'status') {
            /** @var array<string, mixed> $payload */
            $payload = json_decode((string) $evento->payload, true, 8, JSON_THROW_ON_ERROR);
            if (! $apply->handle($this->storeId, $payload)) {
                $tentativa = (int) $evento->attempts + 1;
                if ($tentativa <= self::MAX_ATTEMPTS) {
                    DB::table('whatsapp_webhook_events')->where('id', $this->eventId)->update(['attempts' => $tentativa, 'error' => 'message_not_found']);
                    $this->release(min(3600, 15 * (4 ** ($tentativa - 1))));

                    return;
                }
                $erro = 'message_not_found';
            }
        }
        DB::table('whatsapp_webhook_events')->where('id', $this->eventId)->update([
            'processed_at' => now()->format('Y-m-d H:i:sP'),
            'attempts' => (int) $evento->attempts + 1,
            'error' => $erro,
        ]);
    }
}
