<?php

namespace App\Domain\WhatsApp\Webhook;

use Illuminate\Support\Facades\DB;

/**
 * Aplica um status do webhook a mensagem da PROPRIA loja (contexto de loja ja aberto pelo job; a RLS e o filtro
 * explicito por store_id garantem que o wamid de outra loja nunca e tocado). Devolve false se a mensagem nao existe.
 */
final class ApplyStatusEvent
{
    private const COLUNA = ['sent' => 'sent_at', 'delivered' => 'delivered_at', 'read' => 'read_at', 'failed' => 'failed_at'];

    /** @param  array<string, mixed>  $payload */
    public function handle(int $storeId, array $payload): bool
    {
        $msg = DB::table('whatsapp_messages')->where('store_id', $storeId)->where('wamid', (string) $payload['id'])->lockForUpdate()->first();
        if ($msg === null) {
            return false;
        }
        $incoming = (string) $payload['status'];
        $quando = now()->setTimestamp((int) $payload['timestamp'])->format('Y-m-d H:i:sP');
        $set = [];
        $novo = StatusProgression::next((string) $msg->status, $incoming);
        if ($novo !== null) {
            $set['status'] = $novo;
        }
        $coluna = self::COLUNA[$incoming];
        if (($novo === 'failed') || (StatusProgression::mayStamp((string) $msg->status, $incoming) && $msg->{$coluna} === null)) {
            $set[$coluna] = $quando;
        }
        if ($novo === 'failed') {
            $erro = is_array($payload['errors'][0] ?? null) ? $payload['errors'][0] : [];
            $set['error_code'] = isset($erro['code']) ? (string) $erro['code'] : null;
            $set['error_message'] = isset($erro['title']) ? mb_substr((string) $erro['title'], 0, 300) : null;
        }
        if ($set !== []) {
            $set['updated_at'] = now()->format('Y-m-d H:i:sP');
            DB::table('whatsapp_messages')->where('store_id', $storeId)->where('id', $msg->id)->update($set);
        }

        return true;
    }
}
