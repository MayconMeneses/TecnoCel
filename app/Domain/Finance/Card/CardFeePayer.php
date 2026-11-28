<?php

namespace App\Domain\Finance\Card;

/** Quem paga a taxa da maquininha (D-67): escolhido na hora da venda. */
enum CardFeePayer: string
{
    case Customer = 'customer';
    case Store = 'store';

    public function label(): string
    {
        return match ($this) {
            self::Customer => 'Cliente paga o juros',
            self::Store => 'Loja paga a taxa',
        };
    }
}
