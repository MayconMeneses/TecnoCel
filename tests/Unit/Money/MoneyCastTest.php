<?php

use App\Support\Money\InvalidMoneyException;
use App\Support\Money\Money;
use App\Support\Money\MoneyCast;
use Illuminate\Database\Eloquent\Model;

function modeloDeTeste(): Model
{
    return new class extends Model {};
}

it('le NUMERIC como texto sem passar por float', function (string $banco, int $centavos) {
    $valor = (new MoneyCast)->get(modeloDeTeste(), 'total', $banco, []);

    expect($valor)->toBeInstanceOf(Money::class);
    expect($valor->cents())->toBe($centavos);
})->with([
    ['123.45', 12345],
    ['0.10', 10],
    ['0.5', 50],
    ['10', 1000],
    ['-0.05', -5],
    ['0.29', 29],
    ['1.15', 115],
    ['999999999999.99', 99999999999999],
]);

it('0.29 e 1.15 nao sofrem erro de ponto flutuante', function () {
    // (int) (0.29 * 100) daria 28 em float; o parsing de texto devolve 29.
    expect(Money::fromDecimalString('0.29')->cents())->toBe(29);
    expect(Money::fromDecimalString('1.15')->cents())->toBe(115);
});

it('grava string com duas casas', function (int $centavos, string $esperado) {
    expect((new MoneyCast)->set(modeloDeTeste(), 'total', Money::ofCents($centavos), []))->toBe($esperado);
})->with([[12345, '123.45'], [10, '0.10'], [0, '0.00'], [5, '0.05'], [-5, '-0.05'], [100, '1.00']]);

it('preserva nulo nos dois sentidos', function () {
    expect((new MoneyCast)->get(modeloDeTeste(), 'total', null, []))->toBeNull();
    expect((new MoneyCast)->set(modeloDeTeste(), 'total', null, []))->toBeNull();
});

it('recusa float, int e string como valor de gravacao', function (mixed $valor) {
    expect(fn () => (new MoneyCast)->set(modeloDeTeste(), 'total', $valor, []))->toThrow(InvalidArgumentException::class);
})->with([[1.5], [100], ['10.00']]);

it('recusa numero vindo do driver em vez de texto', function (mixed $valor) {
    expect(fn () => (new MoneyCast)->get(modeloDeTeste(), 'total', $valor, []))->toThrow(InvalidArgumentException::class);
})->with([[1.5], [100]]);

it('recusa texto decimal malformado', function (string $valor) {
    expect(fn () => (new MoneyCast)->get(modeloDeTeste(), 'total', $valor, []))->toThrow(InvalidMoneyException::class);
})->with(['', 'abc', '1,50', '1.234', '.5', '1e3', "1.00\n"]);

it('ida e volta preserva o valor', function () {
    $cast = new MoneyCast;
    $original = Money::ofCents(123456);
    $texto = $cast->set(modeloDeTeste(), 'total', $original, []);

    expect($cast->get(modeloDeTeste(), 'total', $texto, [])->equals($original))->toBeTrue();
});
