<?php

namespace App\Domain\Warranty\Data;

use Carbon\CarbonImmutable;

/**
 * Situacao da garantia de uma OS entregue (OS-016, OS-018). As datas legais ficam separadas: conclusao, disponibilizacao
 * e retirada. legalDays, legalBasis, legalStart e legalEndsOn sao nulos quando o parecer juridico ainda nao definiu o
 * parametro (state = pending_definition). Datas de fim sao dias corridos no fuso da loja.
 *
 * @param  list<array{description: string, extraDays: int, endsOn: ?CarbonImmutable}>  $items
 */
final readonly class WarrantyTerm
{
    /** @param  list<array{description: string, extraDays: int, endsOn: ?CarbonImmutable}>  $items */
    public function __construct(
        public string $state,
        public ?CarbonImmutable $completedAt,
        public ?CarbonImmutable $availableAt,
        public ?CarbonImmutable $deliveredAt,
        public ?int $legalDays,
        public ?string $legalBasis,
        public ?CarbonImmutable $legalStart,
        public ?CarbonImmutable $legalEndsOn,
        public int $contractualExtraDays,
        public ?CarbonImmutable $contractualEndsOn,
        public int $termsVersion,
        public ?string $termsText,
        public array $items,
    ) {}
}
