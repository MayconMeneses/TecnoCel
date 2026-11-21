<?php

namespace App\Domain\Finance\Enums;

/** Tipo do item vendido no balcao, fora de OS (D-42), e do item do estoque (D-50): peca, acessorio ou aparelho celular. */
enum SaleKind: string
{
    case Part = 'part';
    case Accessory = 'accessory';
    case Device = 'device';

    public function label(): string
    {
        return match ($this) {
            self::Part => 'Peça',
            self::Accessory => 'Acessório',
            self::Device => 'Aparelho celular',
        };
    }
}
