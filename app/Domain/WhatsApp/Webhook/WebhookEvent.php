<?php

namespace App\Domain\WhatsApp\Webhook;

/** Evento individual extraido de um POST ja autenticado; payload e a lista branca de campos (minimizacao). */
final class WebhookEvent
{
    /** @param  array<string, mixed>  $payload */
    public function __construct(
        public readonly string $phoneNumberId,
        public readonly string $type,
        public readonly string $dedupKey,
        public readonly array $payload,
    ) {}
}
