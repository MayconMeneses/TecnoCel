<?php

namespace App\Domain\Stores\Data;

/** Resultado do cadastro: loja criada agora (201) ou reenvio do mesmo cliente (200); senha so quando gerada agora. */
final readonly class ProvisionResult
{
    public function __construct(
        public int $storeId,
        public bool $created,
        public ?string $temporaryPassword,
    ) {}
}
