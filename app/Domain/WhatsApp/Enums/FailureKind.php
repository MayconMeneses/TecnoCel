<?php

namespace App\Domain\WhatsApp\Enums;

/**
 * Classificacao de uma falha de envio (docs/WHATSAPP_INTEGRATION.md secao 10). A decisao de repetir e de quem
 * chama (job do lote 4.4); aqui so se diz de que tipo e a falha.
 */
enum FailureKind: string
{
    /** Rede, 5xx, limite de taxa: repetir com backoff e jitter. */
    case Transient = 'transient';

    /** Meta pede espera (131049, 131056): adiar e repetir mais tarde, nunca de imediato. */
    case Deferred = 'deferred';

    /** Destinatario, parametro, modelo ou politica: repetir nao resolve. */
    case Definitive = 'definitive';

    /** Token invalido ou expirado (0, 190): pausar a conta ate reconectar. */
    case AccountReconnect = 'account_reconnect';

    /** Permissao, pagamento ou conta restringida: pausar a conta e alertar a loja. */
    case AccountPause = 'account_pause';

    /** Codigo nao mapeado: repetir poucas vezes, depois tratar como definitivo e registrar para revisao. */
    case Unknown = 'unknown';

    public function retryable(): bool
    {
        return in_array($this, [self::Transient, self::Deferred, self::Unknown], true);
    }

    public function pausesAccount(): bool
    {
        return in_array($this, [self::AccountReconnect, self::AccountPause], true);
    }
}
