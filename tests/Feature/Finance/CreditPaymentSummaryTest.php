<?php

use App\Domain\Credit\Actions\ReceiveDebtPayment;
use App\Domain\Credit\Models\CustomerDebt;
use App\Domain\Finance\Actions\CheckoutCart;
use App\Domain\Finance\Actions\RecordStoreSale;
use App\Domain\Finance\Card\Actions\SaveCardMachine;
use App\Domain\Finance\Card\PaymentChoice;
use App\Domain\Finance\Card\PaymentSummary;
use App\Domain\Finance\Models\StoreSale;
use App\Domain\Reports\FinancialIndicators;
use App\Domain\Reports\Period;
use Carbon\CarbonImmutable;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\FinanceFixture as M;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;
use Tests\Support\StockFixture as K;
use Tests\Support\TransitionFixture as X;

// Auditoria de 2026-12-10 (itens 6 e 11): com fiado, o troco e o total no cartao contam so o pago na hora; a taxa do
// fiado recebido no cartao entra no relatorio.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

function maquininhaDoFiado(): string
{
    $admin = X::admin();
    $taxas = [1 => '4,98', 2 => '9,91', 3 => '5,09'] + array_fill(4, 9, '');

    return F::em(F::LOJA_A, fn () => app(SaveCardMachine::class)->handle($admin, null, 'Fiado '.bin2hex(random_bytes(3)), 'Ton', 'T2', '1,99', $taxas, true))->public_id;
}

it('item 6: venda com parte no fiado mostra o troco e o cartao so do pago na hora, avulsa e no carrinho', function () {
    $atd = S::atendente();
    $cliente = C::criar(F::LOJA_A);
    $maq = maquininhaDoFiado();
    $vender = fn (string $forma, PaymentChoice $c) => F::em(F::LOJA_A, fn () => app(RecordStoreSale::class)
        ->handle($atd, 'accessory', 'Tela', '1', '150,00', '', $forma, customer: $cliente->public_id, pagamento: $c)->refresh());

    expect(PaymentSummary::forSale($vender('cash', new PaymentChoice(tendered: '120,00', credit: true, paidNow: '100,00'))))->toBe('Recebido R$ 120,00 · troco R$ 20,00')
        ->and(PaymentSummary::forSale($vender('cash', new PaymentChoice(tendered: '100,00', credit: true, paidNow: '100,00'))))->toBe('Recebido R$ 100,00 · troco R$ 0,00')
        ->and(PaymentSummary::forSale($vender('credit_card', new PaymentChoice($maq, 3, 'customer', credit: true, paidNow: '100,00'))))
        ->toBe('3x no cartão: R$ 105,37 (inclui acréscimo de R$ 5,37 pago pelo cliente)');

    $item = K::item(X::admin(), 3, preco: '50,00');
    $f = F::em(F::LOJA_A, fn () => app(CheckoutCart::class)->handle($atd, [['item' => $item->public_id, 'quantity' => '2', 'price' => '50,00']], 'cash',
        M::chave(), $cliente->public_id, new PaymentChoice(tendered: '50,00', credit: true, paidNow: '40,00')));
    $linha = F::em(F::LOJA_A, fn () => StoreSale::query()->where('checkout_id', $f->id)->first());
    expect(F::em(F::LOJA_A, fn () => PaymentSummary::forSale($linha)))->toBe('No carrinho: Recebido R$ 50,00 · troco R$ 10,00');
});

it('item 11: a taxa e o acrescimo do fiado recebido no cartao entram no mes', function () {
    $atd = S::atendente();
    $cliente = C::criar(F::LOJA_A);
    $maq = maquininhaDoFiado();
    $v = F::em(F::LOJA_A, fn () => app(RecordStoreSale::class)->handle($atd, 'accessory', 'Fone', '1', '100,00', '', 'pix', customer: $cliente->public_id, pagamento: new PaymentChoice(credit: true)));
    $id = F::em(F::LOJA_A, fn () => CustomerDebt::query()->where('store_sale_id', $v->id)->value('public_id'));
    $agora = CarbonImmutable::now('America/Fortaleza');
    $mes = fn () => F::em(F::LOJA_A, fn () => app(FinancialIndicators::class)->cardTotals(Period::month($agora->year, $agora->month)));
    $antes = $mes();

    F::em(F::LOJA_A, fn () => app(ReceiveDebtPayment::class)->handle($atd, $id, 'credit_card', '100,00', M::chave(), new PaymentChoice($maq, 3)));
    $depois = $mes();

    expect($depois['surcharge']->subtract($antes['surcharge'])->toDecimalString())->toBe('5.37')
        ->and($depois['fee']->subtract($antes['fee'])->toDecimalString())->toBe('5.36');
});
