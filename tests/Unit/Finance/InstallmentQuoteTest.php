<?php

use App\Domain\Finance\Card\CardFeePayer;
use App\Domain\Finance\Card\InstallmentPlan;
use App\Domain\Finance\Card\InstallmentQuote;
use App\Support\Money\Money;

// D-67: conta do cartao igual a maquininha, em centavos. Cliente paga: total = preco / (1 - taxa), para cima no
// centavo; a loja recebe pelo menos o preco. Parcelas somam o total, com a sobra na primeira.
function plano(string $preco, int $parcelas, int $bp, CardFeePayer $quem = CardFeePayer::Customer): InstallmentPlan
{
    return InstallmentQuote::for(Money::fromDecimalString($preco), $parcelas, $bp, $quem);
}

it('cliente paga: R$ 100,00 em 3x com taxa de 5,09% fica R$ 105,37, a loja recebe ao menos R$ 100,00', function () {
    $p = plano('100.00', 3, 509);

    expect($p->total->format())->toBe('R$ 105,37')
        ->and($p->surcharge->format())->toBe('R$ 5,37')
        ->and($p->fee->format())->toBe('R$ 5,36')
        ->and($p->net->format())->toBe('R$ 100,01')
        ->and($p->label())->toBe('1x de R$ 35,13 + 2x de R$ 35,12');
});

it('as parcelas sempre somam o total e a loja nunca recebe menos que o preco quando o cliente paga', function () {
    foreach (['0.01', '1.00', '99.99', '149.90', '1234.56', '9999.99'] as $preco) {
        foreach ([1, 2, 3, 6, 10, 12] as $n) {
            foreach ([0, 199, 509, 1234, 2586] as $bp) {
                $p = plano($preco, $n, $bp);
                $soma = $p->firstInstallment->add($p->otherInstallment->multiply($n - 1));
                expect($soma->equals($p->total))->toBeTrue("{$preco} {$n}x {$bp}")
                    ->and($p->net->compareTo(Money::fromDecimalString($preco)))->toBeGreaterThanOrEqual(0)
                    ->and($p->otherInstallment->compareTo($p->firstInstallment))->toBeLessThanOrEqual(0);
            }
        }
    }
});

it('loja paga: o cliente paga o preco, a taxa sai do valor da loja; sem taxa o total e o preco', function () {
    $p = plano('250.00', 1, 199, CardFeePayer::Store);

    expect($p->total->format())->toBe('R$ 250,00')->and($p->surcharge->isZero())->toBeTrue()
        ->and($p->fee->format())->toBe('R$ 4,98')->and($p->net->format())->toBe('R$ 245,02')
        ->and($p->label())->toBe('1x de R$ 250,00')
        ->and(plano('80.00', 4, 0)->label())->toBe('4x de R$ 20,00');
});

it('recusa parcela, taxa ou preco fora do lugar', function () {
    expect(fn () => plano('10.00', 13, 100))->toThrow(InvalidArgumentException::class)
        ->and(fn () => plano('10.00', 0, 100))->toThrow(InvalidArgumentException::class)
        ->and(fn () => plano('10.00', 2, 5000))->toThrow(InvalidArgumentException::class)
        ->and(fn () => plano('0.00', 2, 100))->toThrow(InvalidArgumentException::class);
});
