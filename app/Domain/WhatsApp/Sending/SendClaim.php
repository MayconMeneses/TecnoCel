<?php

namespace App\Domain\WhatsApp\Sending;

use App\Domain\Communication\Models\CustomerFollowUp;
use App\Domain\WhatsApp\Data\TemplateMessage;
use App\Domain\WhatsApp\Models\WhatsAppAccount;
use App\Domain\WhatsApp\Models\WhatsAppMessage;
use Illuminate\Support\Carbon;

/**
 * Fase 1 do envio (lote 4.4), no contexto da loja: assume a mensagem com UPDATE condicional queued -> sending, que so
 * um worker consegue (G4-04), e revalida a elegibilidade no momento do envio (G4-01). Sem elegibilidade, cancela a
 * mensagem e a tarefa com o motivo e devolve nulo: nada sai.
 */
final class SendClaim
{
    /** @return array{account: WhatsAppAccount, message: TemplateMessage}|null */
    public static function claim(int $messageId): ?array
    {
        $agora = Carbon::now()->format('Y-m-d H:i:sP');
        $assumiu = WhatsAppMessage::query()->whereKey($messageId)->where('status', 'queued')
            ->where(fn ($q) => $q->whereNull('next_attempt_at')->orWhere('next_attempt_at', '<=', $agora))
            ->increment('attempts', 1, ['status' => 'sending', 'updated_at' => $agora]);
        if ($assumiu !== 1) {
            return null;
        }
        $m = WhatsAppMessage::query()->findOrFail($messageId);
        $ok = AfterSalesEligibility::check($m->customer_id, (int) $m->service_order_id);
        if ($ok['reason'] !== null || $ok['account'] === null || $ok['template'] === null || $ok['phone'] === null) {
            $motivo = $ok['reason'] ?? 'sem_modelo_aprovado';
            $m->forceFill(['status' => 'cancelled', 'cancel_reason' => $motivo])->save();
            if ($m->follow_up_id !== null) {
                CustomerFollowUp::query()->whereKey($m->follow_up_id)->update(['status' => 'cancelled', 'cancel_reason' => $motivo, 'updated_at' => $agora]);
            }

            return null;
        }

        return ['account' => $ok['account'], 'message' => new TemplateMessage($ok['phone'], $ok['template']->meta_name, $ok['template']->language)];
    }
}
