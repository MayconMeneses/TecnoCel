<?php

namespace App\Domain\WhatsApp\Gateways;

use App\Domain\WhatsApp\Contracts\WhatsAppGateway;
use App\Domain\WhatsApp\Models\WhatsAppAccount;
use RuntimeException;

/**
 * Escolhe o gateway da conta (D-09). Envio real so com a chave dupla: ambiente (driver=cloud E cloud_enabled)
 * E loja (real_sending_enabled). Qualquer outro caso usa o FakeGateway; em producao o fake e recusado, para que
 * mensagem nenhuma seja dada como enviada sem ter saido.
 */
final class GatewayResolver
{
    public function __construct(
        private readonly FakeGateway $fake,
        private readonly CloudApiGateway $cloud,
    ) {}

    public function realSendingEnabledFor(WhatsAppAccount $account): bool
    {
        return config('whatsapp.driver') === 'cloud'
            && config('whatsapp.cloud_enabled') === true
            && $account->real_sending_enabled === true;
    }

    public function forAccount(WhatsAppAccount $account): WhatsAppGateway
    {
        if ($this->realSendingEnabledFor($account)) {
            return $this->cloud;
        }
        if (app()->isProduction()) {
            throw new RuntimeException('Envio real do WhatsApp nao habilitado; o gateway de teste nao roda em producao.');
        }

        return $this->fake;
    }
}
