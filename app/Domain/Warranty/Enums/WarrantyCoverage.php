<?php

namespace App\Domain\Warranty\Enums;

/** Decisao humana sobre o retorno em garantia (D-03): coberto (gratis, custo da loja) ou nao coberto (OS normal paga). */
enum WarrantyCoverage: string
{
    case Covered = 'covered';
    case NotCovered = 'not_covered';

    public function label(): string
    {
        return match ($this) {
            self::Covered => 'Coberto pela garantia',
            self::NotCovered => 'Não coberto (conserto pago)',
        };
    }
}
