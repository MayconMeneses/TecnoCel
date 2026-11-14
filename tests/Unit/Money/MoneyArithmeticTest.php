<?php

use App\Support\Money\InvalidMoneyException;
use App\Support\Money\Money;

it('soma e subtrai em centavos exatos', function () {
    expect(Money::ofCents(10)->add(Money::ofCents(20))->cents())->toBe(30);
    expect(Money::ofCents(10)->subtract(Money::ofCents(20))->cents())->toBe(-10);
    // 0,10 + 0,20 e exatamente 0,30 (em float daria 0.30000000000000004).
    expect(Money::fromDecimalString('0.10')->add(Money::fromDecimalString('0.20'))->equals(Money::fromDecimalString('0.30')))->toBeTrue();
});

it('EX-05: servicos 400,00 + pecas 150,00 = 550,00; desconto 10% = 55,00; cobrado 495,00', function () {
    $subtotal = Money::ofCents(40000)->add(Money::ofCents(15000));
    $desconto = $subtotal->percentage(1000);

    expect($subtotal->cents())->toBe(55000);
    expect($desconto->cents())->toBe(5500);
    expect($subtotal->subtract($desconto)->cents())->toBe(49500);
});

it('EX-05: subtotal 123,45 com 10% arredonda 12,345 para cima (12,35) e cobra 111,10', function () {
    $subtotal = Money::fromDecimalString('123.45');
    $desconto = $subtotal->percentage(1000);

    expect($desconto->cents())->toBe(1235);
    expect($subtotal->subtract($desconto)->cents())->toBe(11110);
});

it('EX-05: desconto fixo maior que o subtotal fica detectavel por comparacao', function () {
    $subtotal = Money::ofCents(55000);
    $desconto = Money::ofCents(60000);

    expect($desconto->greaterThan($subtotal))->toBeTrue();
    expect($subtotal->subtract($desconto)->isNegative())->toBeTrue();
});

it('percentual arredonda meio para cima uma so vez', function (int $centavos, int $bp, int $esperado) {
    expect(Money::ofCents($centavos)->percentage($bp)->cents())->toBe($esperado);
})->with([
    'abaixo de meio centavo' => [1, 4999, 0],
    'exato meio centavo' => [1, 5000, 1],
    '0,5 sobe' => [5, 1000, 1],
    '0,4 desce' => [4, 1000, 0],
    '100%' => [12345, 10000, 12345],
    '0%' => [12345, 0, 0],
    '33,33%' => [10000, 3333, 3333],
    '12,5% de 0,04' => [4, 1250, 1],
]);

it('percentual em negativos afasta-se do zero no meio e mantem o sinal', function () {
    expect(Money::ofCents(-5)->percentage(1000)->cents())->toBe(-1);
    expect(Money::ofCents(5)->percentage(-1000)->cents())->toBe(-1);
    expect(Money::ofCents(-5)->percentage(-1000)->cents())->toBe(1);
});

it('multiplica por inteiro, inclusive zero e negativo', function () {
    expect(Money::ofCents(1999)->multiply(3)->cents())->toBe(5997);
    expect(Money::ofCents(1999)->multiply(0)->cents())->toBe(0);
    expect(Money::ofCents(1999)->multiply(-2)->cents())->toBe(-3998);
});

it('compara valores', function () {
    $a = Money::ofCents(100);
    $b = Money::ofCents(200);

    expect($a->compareTo($b))->toBe(-1);
    expect($b->compareTo($a))->toBe(1);
    expect($a->compareTo(Money::ofCents(100)))->toBe(0);
    expect($a->lessThan($b))->toBeTrue();
    expect($a->greaterThan($b))->toBeFalse();
    expect($a->equals(Money::ofCents(100)))->toBeTrue();
    expect(Money::zero()->isZero())->toBeTrue();
    expect($a->isPositive())->toBeTrue();
    expect($a->negate()->isNegative())->toBeTrue();
    expect($a->negate()->abs()->equals($a))->toBeTrue();
});

it('e imutavel: operacoes devolvem novo objeto', function () {
    $a = Money::ofCents(100);
    $a->add(Money::ofCents(50));
    $a->multiply(3);

    expect($a->cents())->toBe(100);
});

it('protege contra estouro de inteiro', function (Closure $operacao) {
    expect($operacao)->toThrow(InvalidMoneyException::class);
})->with([
    'soma' => [fn () => Money::ofCents(PHP_INT_MAX)->add(Money::ofCents(1))],
    'soma negativa' => [fn () => Money::ofCents(-PHP_INT_MAX)->add(Money::ofCents(-1))],
    'subtracao' => [fn () => Money::ofCents(-PHP_INT_MAX)->subtract(Money::ofCents(1))],
    'multiplicacao' => [fn () => Money::ofCents(PHP_INT_MAX)->multiply(2)],
    'multiplicacao por minimo' => [fn () => Money::ofCents(2)->multiply(PHP_INT_MIN)],
    'percentual' => [fn () => Money::ofCents(PHP_INT_MAX)->percentage(10001)],
    'percentual no limite do arredondamento' => [fn () => Money::ofCents(PHP_INT_MAX)->percentage(1)->add(Money::ofCents(PHP_INT_MAX))],
    'PHP_INT_MIN' => [fn () => Money::ofCents(PHP_INT_MIN)],
    'negar' => [fn () => Money::ofCents(PHP_INT_MAX)->negate()->subtract(Money::ofCents(1))],
]);

it('aceita os limites exatos', function () {
    expect(Money::ofCents(PHP_INT_MAX)->add(Money::zero())->cents())->toBe(PHP_INT_MAX);
    expect(Money::ofCents(PHP_INT_MAX)->negate()->cents())->toBe(-PHP_INT_MAX);
    expect(Money::ofCents(PHP_INT_MAX)->multiply(1)->cents())->toBe(PHP_INT_MAX);
});
