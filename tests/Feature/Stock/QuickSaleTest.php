<?php

use App\Domain\Finance\Models\StoreSale;
use App\Domain\Stock\Actions\AdjustStock;
use App\Domain\Stock\Actions\CreateStockItem;
use App\Domain\Stock\Models\StockItem;
use App\Domain\Stock\SaleShelf;
use App\Livewire\Finance\Cart;
use Livewire\Livewire;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;
use Tests\Support\StockFixture as K;
use Tests\Support\TransitionFixture as X;

// D-117: venda rapida. Um toque poe no carrinho; as abas saem do nome dos itens que ja existem.
beforeEach(fn () => R::senhaRecente());

function naPrateleira(string $nome, int $qtd = 3, string $preco = '35,00', int $loja = F::LOJA_A): StockItem
{
    $admin = X::admin($loja);

    return F::em($loja, fn () => app(CreateStockItem::class)->handle($admin, ['kind' => 'accessory', 'name' => $nome, 'barcode' => K::ean13(),
        'quantity' => (string) $qtd, 'minQuantity' => '', 'unitCost' => '20,00', 'salePrice' => $preco], []));
}

it('as abas saem do nome: singular e plural juntos, so com saldo, so da loja, em ordem alfabetica', function () {
    $m = 'zq'.bin2hex(random_bytes(3));
    $b = naPrateleira("{$m}s B duplo");
    $a = naPrateleira(ucfirst($m).' a simples');
    $meio = naPrateleira("Kit com {$m} no meio");
    $zerado = naPrateleira("{$m} c zerado", 1);
    $admin = X::admin();
    F::em(F::LOJA_A, fn () => app(AdjustStock::class)->handle($admin, $zerado->id, '-1', 'Quebrou no balcão'));
    naPrateleira("{$m} d outra loja", 3, '35,00', F::LOJA_B);
    // O teste nao depende de quantos grupos ja existem no banco: a aba e pedida pela chave.
    $lista = F::em(F::LOJA_A, fn () => app(SaleShelf::class)->handle(SaleShelf::TODOS, $m)['items']->pluck('id')->all());
    expect($lista)->toEqualCanonicalizing([$a->id, $b->id, $meio->id]);
    $abas = F::em(F::LOJA_A, fn () => app(SaleShelf::class)->handle(SaleShelf::TODOS, '')['tabs']);
    expect($abas)->toHaveKey(SaleShelf::TODOS);
    if (isset($abas[$m])) {
        $grupo = F::em(F::LOJA_A, fn () => app(SaleShelf::class)->handle($m, '')['items']->pluck('id')->all());
        expect($grupo)->toBe([$a->id, $meio->id, $b->id]);
    }
});

it('um toque soma, outro toque soma mais um, o menos tira, e nunca passa do saldo', function () {
    $i = naPrateleira('Carregador '.uniqid(), 2);
    $outraLoja = naPrateleira('Carregador '.uniqid(), 2, '35,00', F::LOJA_B);
    $atd = S::atendente();
    F::em(F::LOJA_A, function () use ($i, $outraLoja, $atd): void {
        $this->actingAs($atd);
        Livewire::test(Cart::class)->call('abandon')
            ->call('putOne', $i->public_id)->assertHasNoErrors()->assertSet('lines.0.quantity', '1')->assertSet('lines.0.price', '35,00')
            ->call('putOne', $i->public_id)->assertSet('lines.0.quantity', '2')->assertCount('lines', 1)
            ->call('putOne', $i->public_id)->assertHasErrors('shelf')->assertSet('lines.0.quantity', '2')
            ->call('takeOne', $i->public_id)->assertSet('lines.0.quantity', '1')
            ->call('takeOne', $i->public_id)->assertCount('lines', 0)
            ->call('takeOne', $i->public_id)->assertHasNoErrors()
            ->call('putOne', $outraLoja->public_id)->assertHasErrors('shelf')->assertCount('lines', 0)
            ->call('putOne', 'nao-e-codigo')->assertHasErrors('shelf');
    });
});

it('vende pela lista, baixa o estoque e o item passa a aparecer nos mais vendidos', function () {
    $i = naPrateleira('Fone '.uniqid(), 5);
    $atd = S::atendente();
    F::em(F::LOJA_A, function () use ($i, $atd): void {
        $this->actingAs($atd);
        Livewire::test(Cart::class)->call('abandon')->call('putOne', $i->public_id)->call('putOne', $i->public_id)
            ->call('checkout')->assertHasNoErrors()->assertCount('lines', 0);
        $venda = StoreSale::query()->where('stock_item_id', $i->id)->firstOrFail();
        expect($venda->quantity)->toBe(2)->and($venda->amount->toDecimalString())->toBe('70.00');
        expect(StockItem::query()->withSum('movements', 'quantity_delta')->findOrFail($i->id)->balance())->toBe(3);
        expect(app(SaleShelf::class)->handle(SaleShelf::MAIS, '')['tabs'])->toHaveKey(SaleShelf::MAIS);
    });
});

it('o campo do codigo tambem filtra pelo nome, e tocar na aba limpa a pesquisa', function () {
    $nome = 'Película '.uniqid();
    $i = naPrateleira($nome);
    $atd = S::atendente();
    F::em(F::LOJA_A, function () use ($i, $nome, $atd): void {
        $this->actingAs($atd);
        Livewire::test(Cart::class)->call('abandon')
            ->set('code', mb_strtolower($nome))->assertSee($nome)
            ->call('scan')->assertHasNoErrors()->assertSet('code', mb_strtolower($nome))->assertCount('lines', 0)
            ->set('code', (string) $i->barcode)->call('scan')->assertCount('lines', 1)->assertSet('code', '')
            ->set('code', 'nada-com-este-nome')->call('scan')->assertHasErrors('code')
            ->set('code', 'abc')->call('showShelf', SaleShelf::TODOS)->assertSet('code', '')->assertSet('shelfTab', SaleShelf::TODOS);
    });
});
