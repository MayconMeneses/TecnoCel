<?php

namespace App\Domain\Licensing\Data;

/** Resultado de uma consulta ao Master: snapshot conferido ou codigo curto da falha (sem detalhe da resposta). */
final readonly class LicenseFetch
{
    /** @param  list<string>  $features */
    private function __construct(
        public ?string $status,
        public array $features,
        public ?int $currentPeriodEndMs,
        public ?string $failure,
    ) {}

    /** @param  list<string>  $features */
    public static function ok(string $status, array $features, ?int $currentPeriodEndMs): self
    {
        return new self($status, $features, $currentPeriodEndMs, null);
    }

    public static function failed(string $codigo): self
    {
        return new self(null, [], null, $codigo);
    }

    public function succeeded(): bool
    {
        return $this->failure === null;
    }
}
