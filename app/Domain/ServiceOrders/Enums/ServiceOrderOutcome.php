<?php

namespace App\Domain\ServiceOrders\Enums;

/** Desfecho da OS (D-02): preenchido de "pronto para retirada" em diante. O banco exige a combinacao com o status. */
enum ServiceOrderOutcome: string
{
    case Repaired = 'repaired';
    case NotRepaired = 'not_repaired';

    public function label(): string
    {
        return match ($this) {
            self::Repaired => 'Consertado',
            self::NotRepaired => 'Devolvido sem conserto',
        };
    }
}
