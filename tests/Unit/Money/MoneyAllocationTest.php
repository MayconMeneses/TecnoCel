<?php

use App\Support\Money\InvalidMoneyException;
use App\Support\Money\Money;

/** @param  list<Money>  $partes */
function somaCentavos(array $partes): int
{
    return array_sum(array_map(fn (Money $m) => $m->cents(), $partes));
}

it('divide sem perder centavo: 100,00 em 3 partes', function () {
    $partes = Money::ofCents(10000)->split(3);

    expect(array_map(fn (Money $m) => $m->cents(), $partes))->toBe([3334, 3333, 3333]);
    expect(somaCentavos($partes))->toBe(10000);
});

it('a soma do rateio sempre fecha com o total', function (int $total, int $partes) {
    $resultado = Money::ofCents($total)->split($partes);

    expect($resultado)->toHaveCount($partes);
    expect(somaCentavos($resultado))->toBe($total);
    $centavos = array_map(fn (Money $m) => $m->cents(), $resultado);
    expect(max($centavos) - min($centavos))->toBeLessThanOrEqual(1);
})->with([[1, 3], [2, 3], [10000, 7], [999, 10], [0, 4], [-10000, 3], [-1, 2], [123456789, 13]]);

it('rateia por pesos proporcionais', function () {
    $partes = Money::ofCents(10000)->allocate([1, 2, 3]);

    expect(array_map(fn (Money $m) => $m->cents(), $partes))->toBe([1667, 3333, 5000]);
    expect(somaCentavos($partes))->toBe(10000);
});

it('peso zero nao recebe centavo, nem do resto', function () {
    $partes = Money::ofCents(101)->allocate([0, 1, 1]);

    expect(array_map(fn (Money $m) => $m->cents(), $partes))->toBe([0, 51, 50]);
});

it('rateio de negativo preserva a soma e o sinal', function () {
    $partes = Money::ofCents(-100)->allocate([1, 1, 1]);

    expect(array_map(fn (Money $m) => $m->cents(), $partes))->toBe([-34, -33, -33]);
});

it('rejeita rateio invalido', function (Closure $operacao) {
    expect($operacao)->toThrow(InvalidMoneyException::class);
})->with([
    'zero partes' => [fn () => Money::ofCents(100)->split(0)],
    'partes negativas' => [fn () => Money::ofCents(100)->split(-1)],
    'sem pesos' => [fn () => Money::ofCents(100)->allocate([])],
    'peso negativo' => [fn () => Money::ofCents(100)->allocate([1, -1])],
    'soma zero' => [fn () => Money::ofCents(100)->allocate([0, 0])],
    'soma de pesos estoura' => [fn () => Money::ofCents(100)->allocate([PHP_INT_MAX, 1])],
    'produto estoura' => [fn () => Money::ofCents(PHP_INT_MAX)->allocate([2, 2])],
]);
