<?php

namespace App\Domain\Finance\Enums;

/** Tipo do item vendido no balcao, fora de OS (D-42). Sem estoque: so o registro da venda. */
enum SaleKind: string
{
    case Part = 'part';
    case Accessory = 'accessory';

    public function label(): string
    {
        return match ($this) {
            self::Part => 'Peça',
            self::Accessory => 'Acessório',
        };
    }
}
