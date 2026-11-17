<?php

namespace App\Domain\WhatsApp\Webhook;

/**
 * Regra de ordem dos estados da mensagem: so avanca (sent < delivered < read). Evento fora de ordem nunca regride.
 * failed vale enquanto a mensagem nao foi entregue; failed e cancelled sao terminais. Os instantes (sent_at,
 * delivered_at, read_at) sao fatos e preenchem mesmo quando o estado ja avancou.
 */
final class StatusProgression
{
    private const RANK = ['pending' => 0, 'queued' => 0, 'sending' => 0, 'sent' => 1, 'delivered' => 2, 'read' => 3];

    /** Novo estado, ou null quando o evento nao muda o estado. */
    public static function next(string $current, string $incoming): ?string
    {
        if (! array_key_exists($current, self::RANK)) {
            return null;
        }
        if ($incoming === 'failed') {
            return self::RANK[$current] >= 2 ? null : 'failed';
        }
        if (! array_key_exists($incoming, self::RANK)) {
            return null;
        }

        return self::RANK[$incoming] > self::RANK[$current] ? $incoming : null;
    }

    /** O instante do evento pode ser gravado (mensagem ainda nao falhou nem foi cancelada)? */
    public static function mayStamp(string $current, string $incoming): bool
    {
        return $incoming !== 'failed' && array_key_exists($current, self::RANK);
    }
}
