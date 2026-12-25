<?php

namespace App\Domain\Stores\Data;

/** Resultado do cadastro: loja criada agora (201) ou reenvio do mesmo cliente (200); senha so quando gerada agora. */
final readonly class ProvisionResult
{
    public function __construct(
        public int $storeId,
        public bool $created,
        public ?string $temporaryPassword,
        /** Codigo do link de ativacao, so quando pedido e a senha ainda nao foi criada. */
        public ?string $activationToken,
        /** Criacao real do login, em milissegundos: a mesma em qualquer reenvio (o teste gratis conta daqui). */
        public int $accessCreatedAt,
    ) {}
}
