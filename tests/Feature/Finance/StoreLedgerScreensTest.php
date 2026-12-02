<?php

use App\Domain\Finance\Models\StoreExpense;
use App\Domain\Finance\Models\StoreSale;
use App\Livewire\Finance\Cart;
use App\Livewire\Finance\Expenses;
use App\Livewire\Finance\Sales;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;
use Tests\Support\TransitionFixture as X;

// D-42 (telas): /vendas para administrador e atendente; /despesas so administrador; tecnico em nenhuma. O menu so
// mostra o que a pessoa pode abrir.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

it('acesso pela rota e pelo menu conforme o papel', function () {
    [$admin, $atd, $tec] = [X::admin(), S::atendente(), X::tecnico()];

    C::como($admin);
    $this->get(route('vendas.index'))->assertOk()->assertSee('Adicionar ao carrinho');
    $this->get(route('despesas.index'))->assertOk()->assertSee('Lançar despesa');
    $this->get(route('painel'))->assertSee(route('vendas.index'))->assertSee(route('despesas.index'));

    C::como($atd);
    $this->get(route('vendas.index'))->assertOk();
    $this->get(route('despesas.index'))->assertForbidden();
    $this->get(route('painel'))->assertSee(route('vendas.index'))->assertDontSee(route('despesas.index'));

    C::como($tec);
    $this->get(route('vendas.index'))->assertForbidden();
    $this->get(route('despesas.index'))->assertForbidden();
});

it('atendente registra venda pela tela; o total do mes aparece e ele nao ve o botao de anular', function () {
    $atd = S::atendente();
    $item = 'Carregador turbo '.bin2hex(random_bytes(4));   // livro so de insercao: nome unico por rodada

    F::em(F::LOJA_A, function () use ($atd, $item): void {
        $this->actingAs($atd);
        Livewire::test(Cart::class)
            ->set('kind', 'accessory')->set('description', $item)->set('quantity', '2')->set('unitPrice', '45,00')->call('addItem')->set('cartMethod', 'cash')
            ->call('checkout')->assertHasNoErrors()->assertSee('Venda registrada: 1 item, R$ 90,00.');
        Livewire::test(Sales::class)->assertSee('2 × '.$item)->assertDontSee('Anular venda');
        expect(StoreSale::query()->where('description', $item)->sole()->amount->cents())->toBe(9000);
    });
});

it('administrador lanca despesa pela tela e a anula com motivo', function () {
    $admin = X::admin();
    $item = 'Fibra 500 mega '.bin2hex(random_bytes(4));

    F::em(F::LOJA_A, function () use ($admin, $item): void {
        $this->actingAs($admin);
        $tela = Livewire::test(Expenses::class)
            ->set('category', 'internet')->set('description', $item)->set('amount', '129,90')
            ->call('record')->assertHasNoErrors()->assertSee('Despesa lançada: R$ 129,90.');
        $d = StoreExpense::query()->where('description', $item)->sole();
        $tela->set("voidReasons.{$d->id}", 'Valor errado')->call('void', $d->id)->assertHasNoErrors()->assertSee('Despesa anulada.');
        expect($d->refresh()->voided_at)->not->toBeNull();
    });
});

it('erros de validacao aparecem junto do campo e nada e gravado', function () {
    $admin = X::admin();

    F::em(F::LOJA_A, function () use ($admin): void {
        $this->actingAs($admin);
        Livewire::test(Cart::class)->set('description', 'X')->set('unitPrice', 'abc')->call('addItem')
            ->assertHasErrors(['description', 'unitPrice'])->assertCount('lines', 0);
        Livewire::test(Expenses::class)->set('amount', '0')->set('day', now('America/Fortaleza')->addDays(2)->format('Y-m-d'))->call('record')
            ->assertHasErrors(['category', 'description', 'amount', 'day']);
        expect(StoreSale::query()->where('description', 'X')->count())->toBe(0);
    });
});
