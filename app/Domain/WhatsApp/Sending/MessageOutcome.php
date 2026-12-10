<?php

namespace App\Domain\WhatsApp\Sending;

use App\Domain\Communication\Models\CustomerFollowUp;
use App\Domain\WhatsApp\Data\SendResult;
use App\Domain\WhatsApp\Enums\FailureKind;
use App\Domain\WhatsApp\Models\WhatsAppMessage;
use Illuminate\Support\Carbon;

/**
 * Fase 3 do envio (lote 4.4, REQ-039), no contexto da loja: aceito grava wamid e "sent"; falha que vale repetir volta a
 * fila com espera crescente ate o limite de tentativas; o resto vira "failed" com codigo e texto fixo (nunca o corpo
 * bruto nem o token). A tarefa de pos-venda acompanha. Devolve os segundos de espera quando e para repetir.
 */
final class MessageOutcome
{
    public const BACKOFF_CAP_SECONDS = 14400;

    /** Codigo da mensagem cujo envio nao teve confirmacao (docs/WHATSAPP_INTEGRATION.md, P6): conferir antes de repetir. */
    public const UNCONFIRMED = 'conferir';

    /** Muito acima do tempo limite da chamada HTTP: "sending" mais velho que isto e de um worker que morreu. */
    public const STALE_MINUTES = 15;

    public static function record(int $messageId, SendResult $r, int $maxAttempts): ?int
    {
        $m = WhatsAppMessage::query()->lockForUpdate()->find($messageId);
        if ($m === null || $m->status !== 'sending') {
            return null;
        }
        $agora = Carbon::now();
        if ($r->accepted) {
            $m->forceFill(['status' => 'sent', 'wamid' => $r->wamid, 'sent_at' => $agora, 'error_code' => null, 'error_message' => null])->save();
            self::tarefa($m, ['status' => 'sent']);

            return null;
        }
        $kind = $r->failure ?? FailureKind::Unknown;
        if ($kind->retryable() && $m->attempts < $maxAttempts) {
            $espera = self::espera($m->attempts, $kind);
            $m->forceFill(['status' => 'queued', 'next_attempt_at' => $agora->copy()->addSeconds($espera), 'error_code' => $r->errorCode, 'error_message' => $r->errorMessage])->save();

            return $espera;
        }
        $m->forceFill(['status' => 'failed', 'failed_at' => $agora, 'error_code' => $r->errorCode, 'error_message' => $r->errorMessage])->save();
        self::tarefa($m, ['status' => 'cancelled', 'cancel_reason' => 'falha_envio']);

        return null;
    }

    /** Envio interrompido sem resposta: encerra sem repetir, porque a mensagem pode ter saido. */
    public static function unconfirmed(int $messageId): void
    {
        $m = WhatsAppMessage::query()->lockForUpdate()->find($messageId);
        if ($m === null || $m->status !== 'sending') {
            return;
        }
        $m->forceFill(['status' => 'failed', 'failed_at' => Carbon::now(), 'error_code' => self::UNCONFIRMED,
            'error_message' => 'Envio interrompido sem confirmação. Confira no WhatsApp antes de enviar de novo.'])->save();
        self::tarefa($m, ['status' => 'cancelled', 'cancel_reason' => 'envio_sem_confirmacao']);
    }

    /** Encerra as mensagens da loja presas em "sending" (worker morto no meio do envio). Devolve quantas. */
    public static function closeStale(): int
    {
        $limite = Carbon::now()->subMinutes(self::STALE_MINUTES)->format('Y-m-d H:i:sP');
        $presas = WhatsAppMessage::query()->where('status', 'sending')->where('updated_at', '<', $limite)->pluck('id');
        foreach ($presas as $id) {
            self::unconfirmed((int) $id);
        }

        return $presas->count();
    }

    /** 1, 5, 15, 60 min e 4 h (docs/WHATSAPP_INTEGRATION.md secao 11); "adiar" espera pelo menos 15 min. */
    public static function espera(int $tentativa, FailureKind $kind): int
    {
        $base = [60, 300, 900, 3600, self::BACKOFF_CAP_SECONDS][min(max($tentativa, 1), 5) - 1];

        return $kind === FailureKind::Deferred ? max($base, 900) : $base;
    }

    /** @param  array<string, string>  $campos */
    private static function tarefa(WhatsAppMessage $m, array $campos): void
    {
        if ($m->follow_up_id !== null) {
            CustomerFollowUp::query()->whereKey($m->follow_up_id)->update($campos + ['updated_at' => Carbon::now()->format('Y-m-d H:i:sP')]);
        }
    }
}
