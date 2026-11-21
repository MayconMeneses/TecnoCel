<?php

namespace App\Domain\Stock\Enums;

/** Estado do aparelho celular vendido ou guardado no estoque (D-50). */
enum DeviceCondition: string
{
    case New = 'new';
    case Refurbished = 'refurbished';
    case Used = 'used';

    public function label(): string
    {
        return match ($this) {
            self::New => 'Novo',
            self::Refurbished => 'Seminovo',
            self::Used => 'Usado',
        };
    }
}
