<?php

namespace App\Domain\ServiceOrders\Tracking;

use App\Domain\Quotes\Models\QuoteVersion;

/**
 * Tudo o que o cliente ve no acompanhamento (D-99), e nada alem disso: sem nome, telefone, IMEI, defeito, diagnostico,
 * observacoes, fotos, custos ou nome de funcionario. Campo novo aqui aparece para quem tiver o link.
 */
final readonly class TrackingPage
{
    /** @param  list<array{label: string, state: 'done'|'current'|'next'}>  $steps */
    public function __construct(
        public string $storeName,
        public ?string $storeLogo,
        public ?string $contactUrl,
        public ?string $contactLabel,
        public string $protocol,
        public string $device,
        public string $status,
        public string $message,
        public array $steps,
        public string $receivedOn,
        public ?string $expectedOn,
        public ?string $deliveredOn,
        public ?QuoteVersion $quote,
    ) {}
}
