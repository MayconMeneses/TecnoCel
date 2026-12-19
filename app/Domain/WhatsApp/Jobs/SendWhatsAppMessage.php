<?php

namespace App\Domain\WhatsApp\Jobs;

use App\Domain\Licensing\BillingStatus;
use App\Domain\WhatsApp\Data\TemplateMessage;
use App\Domain\WhatsApp\Gateways\GatewayResolver;
use App\Domain\WhatsApp\Models\WhatsAppAccount;
use App\Domain\WhatsApp\Sending\MessageOutcome;
use App\Domain\WhatsApp\Sending\SendClaim;
use App\Support\Tenancy\NoStoreContextException;
use App\Support\Tenancy\StoreContext;
use App\Support\Tenancy\StoreScopedJob;
use App\Support\Tenancy\StoreStatusGuard;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Throwable;

/**
 * Envia UMA mensagem (lote 4.4, G4-01, G4-04, G4-08). Carrega so store_id e id. Tres fases, para a chamada HTTP nunca
 * ficar dentro de transacao (AGENTS.md secao 7): (1) no contexto da loja, assume a mensagem com UPDATE condicional
 * queued -> sending (um worker so) e revalida a elegibilidade AGORA; (2) chama o gateway fora de transacao;
 * (3) no contexto da loja, grava o resultado. Sem loja, falha; loja suspensa ou bloqueada por falta de pagamento
 * (G-35), pula sem assumir a mensagem. Erro inesperado nas fases 2 e 3
 * encerra a mensagem como "conferir" (pode ter saido: nunca repete sozinho) e vai para o log; se nem isso gravar, a
 * varredura do agendador encerra (MessageOutcome::closeStale).
 */
final class SendWhatsAppMessage implements ShouldQueue, StoreScopedJob
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public const MAX_ATTEMPTS = 5;

    public int $tries = self::MAX_ATTEMPTS + 1;

    public function __construct(private readonly int $storeId, private readonly int $messageId) {}

    public function storeId(): int
    {
        return $this->storeId;
    }

    public function handle(StoreContext $contexto, StoreStatusGuard $lojas, GatewayResolver $gateways, BillingStatus $cobranca): void
    {
        if ($this->storeId < 1) {
            throw NoStoreContextException::semContexto();
        }
        if (! $lojas->isActive($this->storeId) || $cobranca->blocked($this->storeId)) {
            return;
        }
        /** @var array{account: WhatsAppAccount, message: TemplateMessage}|null $pronto */
        $pronto = $contexto->run($this->storeId, fn (): ?array => SendClaim::claim($this->messageId));
        if ($pronto === null) {
            return;
        }

        try {
            $resultado = $gateways->forAccount($pronto['account'])->send($pronto['account'], $pronto['message']);
            $atraso = $contexto->run($this->storeId, fn (): ?int => MessageOutcome::record($this->messageId, $resultado, self::MAX_ATTEMPTS));
        } catch (Throwable $e) {
            report($e);
            $contexto->run($this->storeId, fn () => MessageOutcome::unconfirmed($this->messageId));

            return;
        }
        if ($atraso !== null) {
            $this->release($atraso);
        }
    }
}
