<?php

namespace App\Domain\SupportMode;

use RuntimeException;

/** Entrada de suporte recusada: "invalid" (link errado, usado ou vencido) ou "unavailable" (Master sem resposta). */
final class SupportEntryFailed extends RuntimeException
{
    public function __construct(public readonly string $reason)
    {
        parent::__construct($reason);
    }
}
