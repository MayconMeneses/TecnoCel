<?php

namespace App\Domain\Stock\Enums;

/** Estado do aparelho celular vendido ou guardado no estoque (D-50). */
enum DeviceCondition: string
{
    case New = 'new';
    case Refurbished = 'refurbished';
    case Used = 'used';

    /** Garantia da loja na venda do aparelho (D-56), contada da data da compra: novo 12, seminovo 6 e usado 3 meses. */
    public function warrantyMonths(): int
    {
        return match ($this) {
            self::New => 12,
            self::Refurbished => 6,
            self::Used => 3,
        };
    }

    public function warrantyLabel(): string
    {
        return match ($this) {
            self::New => '1 ano',
            self::Refurbished => '6 meses',
            self::Used => '3 meses',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::New => 'Novo',
            self::Refurbished => 'Seminovo',
            self::Used => 'Usado',
        };
    }
}
