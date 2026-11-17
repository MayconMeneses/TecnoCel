<?php

namespace App\Domain\WhatsApp\Data;

use App\Domain\WhatsApp\Enums\FailureKind;

/** Resultado de um envio. Em falha, so classe, codigo e texto fixo: nunca o corpo bruto da resposta nem o token. */
final readonly class SendResult
{
    private function __construct(
        public bool $accepted,
        public ?string $wamid,
        public ?FailureKind $failure,
        public ?string $errorCode,
        public ?string $errorMessage,
    ) {}

    public static function accepted(string $wamid): self
    {
        return new self(true, $wamid, null, null, null);
    }

    public static function failed(FailureKind $kind, ?string $errorCode, string $errorMessage): self
    {
        return new self(false, null, $kind, $errorCode, mb_substr($errorMessage, 0, 300));
    }
}
