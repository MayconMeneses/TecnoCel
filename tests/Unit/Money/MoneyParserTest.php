<?php

use App\Support\Money\InvalidMoneyException;
use App\Support\Money\Money;
use App\Support\Money\MoneyParser;

it('le entrada pt-BR valida', function (string $entrada, int $centavos) {
    expect(MoneyParser::parse($entrada)->cents())->toBe($centavos);
})->with([
    ['1.234,56', 123456],
    ['1234,56', 123456],
    ['0,5', 50],
    ['0,05', 5],
    ['0', 0],
    ['0,00', 0],
    ['1234', 123400],
    ['12,3', 1230],
    ['1.000.000,00', 100000000],
    ['-10,00', -1000],
    ['-1.234,56', -123456],
    ['R$ 1.234,56', 123456],
    ['  99,90  ', 9990],
    ['007,10', 710],
]);

it('rejeita formatos ambiguos ou invalidos', function (string $entrada) {
    expect(fn () => MoneyParser::parse($entrada))->toThrow(InvalidMoneyException::class);
    expect(MoneyParser::tryParse($entrada))->toBeNull();
})->with([
    'milhar ou decimal' => ['1.234'],
    'ponto decimal' => ['12.5'],
    'en-US' => ['1,234.56'],
    'milhar mal posicionado' => ['1.23,4'],
    'milhar curto' => ['1.2345,00'],
    'tres casas' => ['1,234'],
    'tres casas com milhar' => ['1.234,567'],
    'sem inteiro' => [',50'],
    'virgula solta' => ['12,'],
    'duas virgulas' => ['1,2,3'],
    'vazio' => [''],
    'so espacos' => ['   '],
    'letras' => ['abc'],
    'misto' => ['12a,50'],
    'sinal duplo' => ['--5'],
    'mais' => ['+5,00'],
    'notacao cientifica' => ['1e3'],
    'quebra de linha final' => ["10,00\n10"],
    'moeda errada' => ['US$ 10,00'],
]);

it('rejeita valor acima do inteiro suportado', function () {
    expect(fn () => MoneyParser::parse('99.999.999.999.999.999.999,99'))->toThrow(InvalidMoneyException::class);
});

it('formata em pt-BR', function (int $centavos, string $esperado) {
    expect(Money::ofCents($centavos)->format())->toBe($esperado);
    expect((string) Money::ofCents($centavos))->toBe($esperado);
})->with([
    [123456, 'R$ 1.234,56'],
    [0, 'R$ 0,00'],
    [5, 'R$ 0,05'],
    [100, 'R$ 1,00'],
    [99999, 'R$ 999,99'],
    [100000, 'R$ 1.000,00'],
    [123456789, 'R$ 1.234.567,89'],
    [-123456, '-R$ 1.234,56'],
    [-5, '-R$ 0,05'],
]);

it('formatar e ler de volta devolve o mesmo valor', function (int $centavos) {
    $m = Money::ofCents($centavos);

    expect(MoneyParser::parse($m->format())->equals($m))->toBeTrue();
})->with([0, 1, 99, 100, 123456, 100000000, -5, -123456]);
