<?php

namespace App\Domain\Finance\Card;

use App\Support\Money\Money;
use InvalidArgumentException;

/**
 * Conta das parcelas igual a maquininha (D-67), em centavos inteiros (sem float nem arredondamento de ponto flutuante):
 * - cliente paga o juros: total = preco / (1 - taxa), arredondado para cima no centavo, para a loja receber o preco
 *   inteiro depois da taxa; acrescimo = total - preco;
 * - loja paga: total = preco; a taxa sai do valor da loja.
 * A taxa estimada e o total vezes a taxa (meio centavo sobe, Money::percentage); liquido = total - taxa. As parcelas sao
 * o total dividido, com os centavos que sobram na primeira, como as maquininhas mostram.
 */
final class InstallmentQuote
{
    public const BASIS = 10000;

    public static function for(Money $preco, int $parcelas, int $taxaBp, CardFeePayer $quemPaga): InstallmentPlan
    {
        if ($parcelas < 1 || $parcelas > 12) {
            throw new InvalidArgumentException('Parcelas de 1 a 12.');
        }
        if ($taxaBp < 0 || $taxaBp >= 5000) {
            throw new InvalidArgumentException('Taxa de 0% a 49,99%.');
        }
        if (! $preco->isPositive()) {
            throw new InvalidArgumentException('Preco precisa ser maior que zero.');
        }
        $centavos = $preco->cents();
        $total = $quemPaga === CardFeePayer::Customer
            ? Money::ofCents(intdiv($centavos * self::BASIS + (self::BASIS - $taxaBp) - 1, self::BASIS - $taxaBp))
            : $preco;
        $taxa = $total->percentage($taxaBp);
        $base = intdiv($total->cents(), $parcelas);
        $sobra = $total->cents() - $base * $parcelas;

        return new InstallmentPlan(
            $parcelas, $taxaBp, $quemPaga, $preco, $total,
            Money::ofCents($base + $sobra), Money::ofCents($base),
            $total->subtract($preco), $taxa, $total->subtract($taxa),
        );
    }
}
