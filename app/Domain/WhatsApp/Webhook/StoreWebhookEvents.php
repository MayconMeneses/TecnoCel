<?php

namespace App\Domain\WhatsApp\Webhook;

use App\Domain\WhatsApp\Jobs\ProcessWebhookEvent;
use App\Support\Tenancy\StoreContext;
use App\Support\Tenancy\WebhookStoreLookup;
use Illuminate\Support\Facades\DB;

/**
 * Grava os eventos do POST autenticado (SEC-M06, DB-010): resolve a loja pelo phone_number_id (funcao do banco),
 * insere com chave de idempotencia UNIQUE (ON CONFLICT DO NOTHING) e despacha o processamento para a fila.
 * Numero sem loja ativa: evento orfao (store_id nulo), sem job. Sem RETURNING no insert (RLS com store_id nulo).
 * Reentrega: a linha nao duplica; so volta para a fila o que ainda nao foi processado (job idempotente).
 */
final class StoreWebhookEvents
{
    public function __construct(private readonly StoreContext $context, private readonly WebhookStoreLookup $lookup) {}

    /**
     * @param  list<WebhookEvent>  $events
     * @return array{stored: int, orphans: int}
     */
    public function handle(array $events): array
    {
        $porNumero = [];
        foreach ($events as $e) {
            $porNumero[$e->phoneNumberId][$e->dedupKey] = $e;
        }
        $stored = 0;
        $orphans = 0;
        foreach ($porNumero as $phone => $grupo) {
            $loja = $this->lookup->find((string) $phone);
            $linhas = array_map(fn (WebhookEvent $e) => [
                'store_id' => $loja,
                'dedup_key' => $e->dedupKey,
                'phone_number_id' => $e->phoneNumberId,
                'event_type' => $e->type,
                'payload' => json_encode($e->payload, JSON_THROW_ON_ERROR),
                'received_at' => now()->format('Y-m-d H:i:sP'),
            ], array_values($grupo));
            if ($loja === null) {
                DB::table('whatsapp_webhook_events')->insertOrIgnore($linhas);
                $orphans += count($linhas);

                continue;
            }
            $this->context->run($loja, function () use ($loja, $linhas, $grupo): void {
                DB::table('whatsapp_webhook_events')->insertOrIgnore($linhas);
                $pendentes = DB::table('whatsapp_webhook_events')->where('store_id', $loja)
                    ->whereIn('dedup_key', array_keys($grupo))->whereNull('processed_at')->pluck('id');
                foreach ($pendentes as $id) {
                    dispatch(new ProcessWebhookEvent($loja, (int) $id));
                }
            });
            $stored += count($linhas);
        }

        return ['stored' => $stored, 'orphans' => $orphans];
    }
}
