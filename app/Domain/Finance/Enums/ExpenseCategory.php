<?php

namespace App\Domain\Finance\Enums;

/**
 * Categorias de despesa geral da loja (D-42). So custos de operacao: compra de peca usada numa OS vai como custo da
 * OS e peca vendida no balcao leva o custo na propria venda, para nao contar duas vezes.
 */
enum ExpenseCategory: string
{
    case Rent = 'rent';
    case Energy = 'energy';
    case Water = 'water';
    case Internet = 'internet';
    case Phone = 'phone';
    case Salaries = 'salaries';
    case Taxes = 'taxes';
    case Marketing = 'marketing';
    case Maintenance = 'maintenance';
    case Supplies = 'supplies';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Rent => 'Aluguel',
            self::Energy => 'Energia',
            self::Water => 'Água',
            self::Internet => 'Internet',
            self::Phone => 'Telefone',
            self::Salaries => 'Salários e pró-labore',
            self::Taxes => 'Impostos e taxas',
            self::Marketing => 'Divulgação',
            self::Maintenance => 'Manutenção da loja',
            self::Supplies => 'Material de uso da loja',
            self::Other => 'Outras despesas',
        };
    }
}
