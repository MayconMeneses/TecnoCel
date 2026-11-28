<?php

use App\Domain\Finance\Card\Actions\SaveCardMachine;
use App\Domain\Finance\Models\Payment;
use App\Domain\Finance\Models\StoreSale;
use App\Domain\Settings\Actions\UpdatePixSettings;
use App\Livewire\Finance\Payments;
use App\Livewire\Finance\Sales;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\FinanceFixture as M;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;
use Tests\Support\TransitionFixture as X;

// D-67: o bloco de pagamento nas telas. Credito mostra as parcelas da tabela da maquininha e o total a passar; a taxa
// e o liquido so para o admin; Pix mostra o QR com o valor e o copia e cola; dinheiro mostra o troco.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

function maquininhaDaTela(): string
{
    $admin = X::admin();
    $taxas = [1 => '4,98', 2 => '9,91', 3 => '5,09'] + array_fill(4, 9, '');

    return F::em(F::LOJA_A, fn () => app(SaveCardMachine::class)->handle($admin, null, 'Tela '.bin2hex(random_bytes(3)), 'Ton', 'T2', '1,99', $taxas, true))->public_id;
}

it('venda no credito: atendente ve as parcelas e o total a passar, sem a taxa; a venda grava as parcelas', function () {
    $maq = maquininhaDaTela();
    $atd = S::atendente();
    F::em(F::LOJA_A, function () use ($atd, $maq): void {
        $this->actingAs($atd);
        Livewire::test(Sales::class)->set('description', 'Capinha')->set('unitPrice', '100,00')->set('method', 'credit_card')
            ->set('payMachine', $maq)->assertSee('1x de R$ 35,13 + 2x de R$ 35,12')->assertSee('total R$ 105,37')
            ->set('payInstallments', '3')->assertSeeHtml('data-passar-maquininha')->assertSee('R$ 105,37')->assertDontSee('Taxa estimada')
            ->set('payPayer', 'store')->assertSee('total R$ 100,00')
            ->set('payPayer', 'customer')->call('record')->assertHasNoErrors()->assertSet('payMachine', '');
    });
    $venda = F::em(F::LOJA_A, fn () => StoreSale::query()->where('recorded_by_user_id', $atd->id)->latest('id')->first());
    expect($venda->card_installments)->toBe(3)->and($venda->card_surcharge->toDecimalString())->toBe('5.37')->and($venda->amount->toDecimalString())->toBe('100.00');
});

it('admin ve a taxa estimada e o que a loja recebe; debito mostra 1x', function () {
    $maq = maquininhaDaTela();
    $admin = X::admin();
    F::em(F::LOJA_A, function () use ($admin, $maq): void {
        $this->actingAs($admin);
        Livewire::test(Sales::class)->set('description', 'Capinha')->set('unitPrice', '100,00')->set('method', 'credit_card')
            ->set('payMachine', $maq)->set('payInstallments', '3')->assertSee('Taxa estimada: R$ 5,36')->assertSee('a loja recebe R$ 100,01')
            ->set('method', 'debit_card')->assertSee('Taxa estimada: R$ 1,99')->assertDontSeeHtml('data-parcelas');
    });
});

it('Pix mostra o QR com o valor e o copia e cola; dinheiro mostra o troco', function () {
    $admin = X::admin();
    F::em(F::LOJA_A, fn () => app(UpdatePixSettings::class)->handle($admin, 'painel@exemplo.com', 'Loja Teste', 'Fortaleza'));
    F::em(F::LOJA_A, function () use ($admin): void {
        $this->actingAs($admin);
        Livewire::test(Sales::class)->set('description', 'Película')->set('quantity', '2')->set('unitPrice', '25,00')->set('method', 'pix')
            ->assertSeeHtml('data-pix-copia')->assertSeeHtml('540550.00')->assertSee('Pix de R$ 50,00')
            ->set('method', 'cash')->set('payTendered', '100,00')->assertSeeHtml('Troco: <strong>R$ 50,00</strong>')
            ->set('payTendered', '20,00')->call('record')->assertHasErrors('cashTendered');
    });
    F::em(F::LOJA_A, fn () => app(UpdatePixSettings::class)->handle($admin, '', '', ''));
});

it('pagamento da OS: credito com a maquininha grava as parcelas no pagamento', function () {
    $maq = maquininhaDaTela();
    $admin = X::admin();
    $os = M::aprovada($admin);
    F::em(F::LOJA_A, function () use ($admin, $os, $maq): void {
        $this->actingAs($admin);
        Livewire::test(Payments::class, ['orderId' => $os->id])->set('method', 'credit_card')->set('amount', '200,00')
            ->set('payMachine', $maq)->set('payInstallments', '2')->assertSee('Passe na maquininha')->call('record')->assertHasNoErrors();
    });
    $p = F::em(F::LOJA_A, fn () => Payment::query()->where('service_order_id', $os->id)->latest('id')->first());
    expect($p->card_installments)->toBe(2)->and($p->amount->toDecimalString())->toBe('200.00');
});
