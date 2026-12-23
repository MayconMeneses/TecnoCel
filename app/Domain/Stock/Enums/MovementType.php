<?php

namespace App\Domain\Stock\Enums;

/** Tipos do livro de estoque (D-50). A regra de sinal de cada tipo tambem esta no banco (stock_movements_type_check). */
enum MovementType: string
{
    case Entry = 'entry';
    case Sale = 'sale';
    case SaleVoid = 'sale_void';
    case Adjustment = 'adjustment';
    case OrderUse = 'order_use';
    case OrderReturn = 'order_return';

    public function label(): string
    {
        return match ($this) {
            self::Entry => 'Entrada',
            self::Sale => 'Venda',
            self::SaleVoid => 'Venda anulada (volta ao estoque)',
            self::Adjustment => 'Ajuste',
            self::OrderUse => 'Usado em conserto',
            self::OrderReturn => 'Custo da OS anulado (volta ao estoque)',
        };
    }
}
