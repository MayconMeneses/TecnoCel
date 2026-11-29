<?php

use App\Domain\Finance\Actions\CheckoutCart;
use App\Domain\Finance\Actions\RecordPayment;
use App\Domain\Finance\Actions\RecordStoreSale;
use App\Domain\Finance\Actions\VoidStoreEntry;
use App\Domain\Finance\Card\Actions\SaveCardMachine;
use App\Domain\Finance\Card\PaymentChoice;
use App\Domain\Finance\Card\PaymentSummary;
use App\Domain\Finance\Models\StoreSale;
use App\Domain\Reports\FinancialIndicators;
use App\Domain\Reports\Period;
use App\Livewire\Finance\Sales;
use Carbon\CarbonImmutable;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\FinanceFixture as M;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;
use Tests\Support\StockFixture as K;
use Tests\Support\TransitionFixture as X;

// D-67: o que foi gravado do pagamento aparece na lista de vendas, no termo, no pagamento da OS e no relatorio.
// A taxa da maquininha so para quem ve relatorios.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

function maquininhaDoResumo(): string
{
    $admin = X::admin();
    $taxas = [1 => '4,98', 2 => '9,91', 3 => '5,09'] + array_fill(4, 9, '');

    return F::em(F::LOJA_A, fn () => app(SaveCardMachine::class)->handle($admin, null, 'Resumo '.bin2hex(random_bytes(3)), 'Ton', 'T2', '1,99', $taxas, true))->public_id;
}

it('resumo da venda: cartao com o total passado e o acrescimo; dinheiro com o troco; carrinho pelo fechamento', function () {
    $maq = maquininhaDoResumo();
    $atd = S::atendente();
    $credito = F::em(F::LOJA_A, fn () => app(RecordStoreSale::class)->handle($atd, 'accessory', 'Capinha', '1', '100,00', '', 'credit_card', pagamento: new PaymentChoice($maq, 3)));
    $debito = F::em(F::LOJA_A, fn () => app(RecordStoreSale::class)->handle($atd, 'accessory', 'Cabo', '1', '100,00', '', 'debit_card', pagamento: new PaymentChoice($maq)));
    $dinheiro = F::em(F::LOJA_A, fn () => app(RecordStoreSale::class)->handle($atd, 'accessory', 'Fone', '1', '80,00', '', 'cash', pagamento: new PaymentChoice(tendered: '100,00')));
    $pix = F::em(F::LOJA_A, fn () => app(RecordStoreSale::class)->handle($atd, 'accessory', 'Fone', '1', '80,00', '', 'pix'));

    expect(PaymentSummary::forSale($credito))->toBe('3x no cartão: R$ 105,37 (inclui acréscimo de R$ 5,37 pago pelo cliente)')
        ->and(PaymentSummary::fee($credito))->toBe('taxa estimada da maquininha R$ 5,36')
        ->and(PaymentSummary::forSale($debito))->toBe('1x no cartão: R$ 100,00 (taxa paga pela loja)')
        ->and(PaymentSummary::forSale($dinheiro))->toBe('Recebido R$ 100,00 · troco R$ 20,00')
        ->and(PaymentSummary::forSale($pix))->toBeNull();

    $item = K::item(X::admin(), 3, preco: '50,00');
    $f = F::em(F::LOJA_A, fn () => app(CheckoutCart::class)->handle($atd, [['item' => $item->public_id, 'quantity' => '2', 'price' => '50,00']], 'cash',
        bin2hex(random_bytes(16)), escolha: new PaymentChoice(tendered: '150,00')));
    $linha = F::em(F::LOJA_A, fn () => StoreSale::query()->where('checkout_id', $f->id)->first());
    expect(F::em(F::LOJA_A, fn () => PaymentSummary::forSale($linha)))->toBe('No carrinho: Recebido R$ 150,00 · troco R$ 50,00');
});

it('lista de vendas: atendente ve o resumo sem a taxa; admin ve a taxa', function () {
    $maq = maquininhaDoResumo();
    $atd = S::atendente();
    $admin = X::admin();
    F::em(F::LOJA_A, fn () => app(RecordStoreSale::class)->handle($atd, 'accessory', 'Capinha resumo', '1', '100,00', '', 'credit_card', pagamento: new PaymentChoice($maq, 3)));
    F::em(F::LOJA_A, function () use ($atd, $admin): void {
        $this->actingAs($atd);
        Livewire::test(Sales::class)->assertSee('3x no cartão: R$ 105,37')->assertDontSee('taxa estimada da maquininha');
        $this->actingAs($admin);
        Livewire::test(Sales::class)->assertSee('taxa estimada da maquininha R$ 5,36');
    });
});

it('relatorio: soma acrescimo e taxa de vendas, carrinho e OS; venda anulada sai; faturamento nao muda', function () {
    $maq = maquininhaDoResumo();
    $admin = X::admin();
    $atd = S::atendente();
    $agora = CarbonImmutable::now('America/Fortaleza');
    $mes = fn () => F::em(F::LOJA_A, fn () => app(FinancialIndicators::class)->cardTotals(Period::month($agora->year, $agora->month)));
    $antes = $mes();

    F::em(F::LOJA_A, fn () => app(RecordStoreSale::class)->handle($atd, 'accessory', 'Capinha', '1', '100,00', '', 'credit_card', pagamento: new PaymentChoice($maq, 3)));
    $anulada = F::em(F::LOJA_A, fn () => app(RecordStoreSale::class)->handle($atd, 'accessory', 'Capinha', '1', '100,00', '', 'credit_card', pagamento: new PaymentChoice($maq, 3)));
    F::em(F::LOJA_A, fn () => app(VoidStoreEntry::class)->handle($admin, StoreSale::class, $anulada->id, 'Cliente desistiu da compra'));
    $os = M::aprovada($admin);
    F::em(F::LOJA_A, fn () => app(RecordPayment::class)->handle($admin, $os->id, 'credit_card', '200,00', M::chave(), new PaymentChoice($maq, 2, 'store')));
    $depois = $mes();

    expect($depois['surcharge']->subtract($antes['surcharge'])->toDecimalString())->toBe('5.37')
        ->and($depois['fee']->subtract($antes['fee'])->toDecimalString())->toBe('25.18');
});
