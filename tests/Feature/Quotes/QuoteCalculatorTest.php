<?php

use App\Domain\Quotes\Data\QuoteDraftData;
use App\Domain\Quotes\QuoteCalculator;
use Illuminate\Validation\ValidationException;
use Tests\Support\QuoteFixture as Q;

// OS-012, FIN: desconto e arredondamento conforme FINANCIAL_RULES EX-05; tudo em centavos inteiros.

it('EX-05: servicos 400,00 + pecas 150,00, desconto de 10% = 55,00, cobrado 495,00', function () {
    $t = QuoteCalculator::totals(Q::dados(null, 'percent', '10'));

    expect($t->subtotal->toDecimalString())->toBe('550.00')
        ->and($t->discount->toDecimalString())->toBe('55.00')
        ->and($t->total->toDecimalString())->toBe('495.00');
});

it('EX-05: subtotal 123,45 com 10% arredonda meio para cima uma so vez (12,35) e cobra 111,10', function () {
    $t = QuoteCalculator::totals(Q::dados([Q::linha('Servico', '1', '123,45')], 'percent', '10'));

    expect($t->discount->toDecimalString())->toBe('12.35')
        ->and($t->total->toDecimalString())->toBe('111.10');
});

it('percentual com casas (7,5%) usa pontos-base: 550,00 x 7,5% = 41,25', function () {
    expect(QuoteCalculator::totals(Q::dados(null, 'percent', '7,5'))->discount->toDecimalString())->toBe('41.25');
});

it('EX-05: desconto fixo de 600,00 sobre 550,00 e recusado; igual ao subtotal zera o total', function () {
    expect(fn () => QuoteCalculator::totals(Q::dados(null, 'fixed', '600,00')))->toThrow(ValidationException::class, 'maior que o subtotal');
    expect(QuoteCalculator::totals(Q::dados(null, 'fixed', '550,00'))->total->isZero())->toBeTrue();
});

it('quantidade multiplica o preco: 3 x 19,99 = 59,97 sem erro de ponto flutuante', function () {
    expect(QuoteCalculator::totals(Q::dados([Q::linha('Capa', '3', '19,99', 'part')]))->subtotal->toDecimalString())->toBe('59.97');
});

it('entrada invalida junta os erros por campo: descricao, quantidade, preco, desconto e observacao', function () {
    $linhas = [Q::linha('a', '0', '-1,00'), Q::linha('Ok', '1001', '100.000,01'), Q::linha('Ok', '1,5', 'abc'), ['kind' => 'x', 'description' => 'Valido', 'quantity' => '1', 'unitPrice' => '1,00']];
    try {
        QuoteDraftData::fromInput($linhas, 'percent', '100,01', str_repeat('x', 1001));
        $this->fail('deveria recusar');
    } catch (ValidationException $e) {
        $chaves = array_keys($e->errors());
        expect($chaves)->toContain('items.0.description', 'items.0.quantity', 'items.0.unitPrice', 'items.1.quantity', 'items.1.unitPrice', 'items.2.quantity', 'items.2.unitPrice', 'items.3.kind', 'discountValue', 'notes');
    }
});

it('limita o orcamento a 50 itens e aceita ate o limite do preco unitario (100.000,00)', function () {
    expect(fn () => QuoteDraftData::fromInput(array_fill(0, 51, Q::linha()), 'none', '', ''))->toThrow(ValidationException::class);
    expect(QuoteCalculator::totals(Q::dados([Q::linha('Caro', '1000', '100.000,00')]))->subtotal->toDecimalString())->toBe('100000000.00');
});
