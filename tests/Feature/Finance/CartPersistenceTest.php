<?php

use App\Domain\Finance\Models\StoreSale;
use App\Livewire\Finance\Cart;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;

// D-75: o carrinho fica na sessao do usuario ate finalizar ou desistir. Sair da tela (montar o componente de novo)
// traz os itens de volta; tirar um item vale para a proxima vez; desistir esvazia; duas abas fecham a venda uma vez so.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

it('sair da tela e voltar: os itens e a chave do carrinho continuam', function () {
    $atd = S::atendente();
    $nome = 'Capa guardada '.bin2hex(random_bytes(2));
    F::em(F::LOJA_A, function () use ($atd, $nome): void {
        $this->actingAs($atd);
        $antes = Livewire::test(Cart::class)->set('description', $nome)->set('unitPrice', '30,00')->call('addItem')->assertSee($nome);
        $chave = $antes->get('requestKey');
        $depois = Livewire::test(Cart::class)->assertSee($nome)->assertSee('R$ 30,00');
        expect($depois->get('lines'))->toHaveCount(1)->and($depois->get('requestKey'))->toBe($chave);
    });
});

it('tirar um item vale para a volta; desistir esvazia o carrinho e troca a chave', function () {
    $atd = S::atendente();
    $a = 'Item fica '.bin2hex(random_bytes(2));
    $b = 'Item sai '.bin2hex(random_bytes(2));
    F::em(F::LOJA_A, function () use ($atd, $a, $b): void {
        $this->actingAs($atd);
        $tela = Livewire::test(Cart::class)->set('description', $a)->set('unitPrice', '10,00')->call('addItem')
            ->set('description', $b)->set('unitPrice', '20,00')->call('addItem')->call('remove', 1);
        $chave = $tela->get('requestKey');
        Livewire::test(Cart::class)->assertSee($a)->assertDontSee($b)
            ->call('abandon')->assertSet('lines', [])->assertSee('Venda desistida: o carrinho foi esvaziado.');
        $volta = Livewire::test(Cart::class)->assertDontSee($a)->assertSeeHtml('data-carrinho-vazio');
        expect($volta->get('requestKey'))->not->toBe($chave)->toMatch('/^[0-9a-f]{32}$/');
    });
});

it('finalizar esvazia o carrinho guardado; a outra aba com o mesmo carrinho nao grava a venda de novo', function () {
    $atd = S::atendente();
    $nome = 'Duas abas '.bin2hex(random_bytes(2));
    F::em(F::LOJA_A, function () use ($atd, $nome): void {
        $this->actingAs($atd);
        Livewire::test(Cart::class)->set('description', $nome)->set('unitPrice', '25,00')->call('addItem');
        $abaA = Livewire::test(Cart::class)->assertSee($nome);
        $abaB = Livewire::test(Cart::class)->assertSee($nome);
        $abaA->call('checkout')->assertHasNoErrors()->assertSet('lines', []);
        $abaB->call('checkout')->assertHasNoErrors();
        expect(StoreSale::query()->where('description', $nome)->count())->toBe(1);
        Livewire::test(Cart::class)->assertDontSee($nome)->assertSeeHtml('data-carrinho-vazio');
    });
});
