<?php

use App\Domain\Finance\Actions\RecordServiceOrderCost;
use App\Domain\Finance\Actions\VoidServiceOrderCost;
use App\Domain\Finance\Actions\VoidStoreEntry;
use App\Domain\Finance\Models\StoreSale;
use App\Domain\Stock\Actions\ArchiveStockItem;
use App\Domain\Stock\Actions\CreateStockItem;
use App\Domain\Stock\Actions\RecordStockEntry;
use App\Domain\Stock\Actions\RemoveStockItem;
use App\Domain\Stock\KnownStockItems;
use App\Domain\Stock\Models\StockItem;
use App\Domain\Stock\SaleShelf;
use App\Livewire\Finance\Cart;
use App\Livewire\Stock\Index;
use App\Livewire\Stock\Show;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Support\CustomerFixture as C;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;
use Tests\Support\StockFixture as K;
use Tests\Support\TransitionFixture as X;

// D-117 (corrigir o nome) e D-118 (apagar produto). O historico e as vendas antigas nunca mudam.
beforeEach(fn () => R::senhaRecente());

function produtoParaApagar(string $nome, string $codigo, int $qtd = 5): StockItem
{
    $admin = X::admin();

    return F::em(F::LOJA_A, fn () => app(CreateStockItem::class)->handle($admin, ['kind' => 'accessory', 'name' => $nome, 'barcode' => $codigo,
        'quantity' => (string) $qtd, 'minQuantity' => '', 'unitCost' => '20,00', 'salePrice' => '35,00'], []));
}

it('apaga: some das telas, zera o saldo, libera o codigo e a venda antiga continua igual', function () {
    $nome = 'Fone apagar '.uniqid();
    $codigo = K::ean13();
    $i = produtoParaApagar($nome, $codigo);
    $admin = X::admin();
    F::em(F::LOJA_A, function () use ($i, $nome, $admin): void {
        $this->actingAs($admin);
        Livewire::test(Cart::class)->call('abandon')->call('putOne', $i->public_id)->call('checkout')->assertHasNoErrors();
        $antes = StoreSale::query()->where('stock_item_id', $i->id)->firstOrFail()->getRawOriginal();
        Livewire::test(Show::class, ['item' => $i])->assertSee('Apagar produto')->call('remove')->assertRedirect(route('estoque.index'));

        $depois = StockItem::query()->withSum('movements', 'quantity_delta')->findOrFail($i->id);
        expect($depois->balance())->toBe(0)->and($depois->barcode)->toBeNull()->and($depois->removed_at)->not->toBeNull()->and($depois->name)->toBe($nome);
        expect(StoreSale::query()->where('stock_item_id', $i->id)->firstOrFail()->getRawOriginal())->toBe($antes);
        expect(app(SaleShelf::class)->handle(SaleShelf::TODOS, $nome)['items'])->toHaveCount(0);
        expect(app(KnownStockItems::class)->handle('accessory', $nome, '', ''))->toHaveCount(0);
        expect(app(KnownStockItems::class)->sameName('accessory', $nome))->toBeFalse();
        Livewire::test(Index::class)->set('archived', true)->set('search', $nome)->assertDontSee('href="'.route('estoque.show', ['item' => $i->public_id]), false);
        expect(DB::table('audit_entries')->where('action', 'stock_item_removed')->where('subject_id', $i->id)->count())->toBe(1);
    });
    C::como($admin);
    $this->get(route('estoque.show', ['item' => $i->public_id]))->assertNotFound();
    expect(produtoParaApagar($nome, $codigo)->id)->not->toBe($i->id);
});

it('so o administrador apaga, com a senha recente, e nunca o item de outra loja', function () {
    $i = produtoParaApagar('Cabo apagar '.uniqid(), K::ean13());
    $atd = S::atendente();
    $admin = X::admin();
    F::em(F::LOJA_A, function () use ($i, $atd): void {
        $this->actingAs($atd);
        Livewire::test(Show::class, ['item' => $i])->assertDontSee('Apagar produto');
        expect(fn () => app(RemoveStockItem::class)->handle($atd, $i->id))->toThrow(AuthorizationException::class);
    });
    $outro = X::admin(F::LOJA_B);
    F::em(F::LOJA_B, fn () => expect(fn () => app(RemoveStockItem::class)->handle($outro, $i->id))->toThrow(Exception::class));
    session()->forget('auth.password_confirmed_at');
    F::em(F::LOJA_A, function () use ($i, $admin): void {
        $this->actingAs($admin);
        Livewire::test(Show::class, ['item' => $i])->call('remove')->assertRedirect(route('password.confirm'));
        expect(StockItem::query()->findOrFail($i->id)->removed_at)->toBeNull();
    });
});

it('aparelho apagado volta ao estoque pelo mesmo IMEI', function () {
    $admin = X::admin();
    $d = K::aparelho($admin);
    F::em(F::LOJA_A, function () use ($d, $admin): void {
        app(RemoveStockItem::class)->handle($admin, $d->id);
        expect(app(KnownStockItems::class)->handle('device', '', '', (string) $d->device_imei))->toHaveCount(1);
        app(RecordStockEntry::class)->handle($admin, $d->id, '1', '500,00');
        $volta = StockItem::query()->withSum('movements', 'quantity_delta')->findOrFail($d->id);
        expect($volta->removed_at)->toBeNull()->and($volta->archived_at)->toBeNull()->and($volta->balance())->toBe(1);
    });
});

it('corrige o nome sem mudar saldo, preco, codigo nem a venda antiga; aparelho nao muda de nome', function () {
    $i = produtoParaApagar('Carregadro '.uniqid(), K::ean13());
    $certo = 'Carregador '.uniqid();
    $admin = X::admin();
    $d = K::aparelho($admin);
    F::em(F::LOJA_A, function () use ($i, $d, $certo, $admin): void {
        $this->actingAs($admin);
        Livewire::test(Cart::class)->call('abandon')->call('putOne', $i->public_id)->call('checkout')->assertHasNoErrors();
        $descricao = StoreSale::query()->where('stock_item_id', $i->id)->firstOrFail()->description;
        Livewire::test(Show::class, ['item' => $i])->assertSet('editName', $i->name)->set('editName', '  '.$certo.'  ')->call('update')->assertHasNoErrors()
            ->set('editName', 'x')->call('update')->assertHasErrors('editName');
        $novo = StockItem::query()->withSum('movements', 'quantity_delta')->findOrFail($i->id);
        expect($novo->name)->toBe($certo)->and($novo->balance())->toBe(4)->and($novo->barcode)->toBe($i->barcode)->and($novo->sale_price?->toDecimalString())->toBe('35.00');
        expect(StoreSale::query()->where('stock_item_id', $i->id)->firstOrFail()->description)->toBe($descricao);
        Livewire::test(Show::class, ['item' => $d])->assertDontSee('Nome do item')->set('editName', 'Outro nome')->call('update')->assertHasNoErrors();
        expect(StockItem::query()->findOrFail($d->id)->name)->toBe($d->name);
    });
});

it('venda anulada depois de apagar: o produto volta ao estoque e a venda, com um de saldo e sem o codigo', function () {
    $nome = 'Fone volta '.uniqid();
    $codigo = K::ean13();
    $i = produtoParaApagar($nome, $codigo);
    $admin = X::admin();
    F::em(F::LOJA_A, function () use ($i, $admin): void {
        $this->actingAs($admin);
        Livewire::test(Cart::class)->call('abandon')->call('putOne', $i->public_id)->call('checkout')->assertHasNoErrors();
        app(RemoveStockItem::class)->handle($admin, $i->id);
    });
    $novo = produtoParaApagar('Outro '.$nome, $codigo);
    F::em(F::LOJA_A, function () use ($i, $novo, $nome, $codigo, $admin): void {
        $venda = StoreSale::query()->where('stock_item_id', $i->id)->firstOrFail();
        app(VoidStoreEntry::class)->handle($admin, StoreSale::class, $venda->id, 'Cliente devolveu');
        $volta = StockItem::query()->withSum('movements', 'quantity_delta')->findOrFail($i->id);
        expect($volta->removed_at)->toBeNull()->and($volta->archived_at)->toBeNull()->and($volta->balance())->toBe(1)
            ->and($volta->name)->toBe($nome)->and($volta->sale_price?->toDecimalString())->toBe('35.00')->and($volta->barcode)->toBeNull();
        expect(StockItem::query()->findOrFail($novo->id)->barcode)->toBe($codigo);
        expect(app(SaleShelf::class)->handle(SaleShelf::TODOS, $nome)['items']->pluck('id'))->toContain($i->id);
        Livewire::test(Index::class)->set('search', $nome)->assertSee('href="'.route('estoque.show', ['item' => $i->public_id]), false);
    });
});

it('custo da OS anulado depois de apagar a peca: ela volta ao estoque; item so arquivado continua arquivado', function () {
    $admin = X::admin();
    $os = X::os(F::LOJA_A, X::tecnico());
    [$peca, $arquivada] = [K::item($admin, 3, 'part'), K::item($admin, 1, 'part')];
    F::em(F::LOJA_A, function () use ($os, $peca, $arquivada, $admin): void {
        $lancar = fn (StockItem $p) => app(RecordServiceOrderCost::class)->handle($admin, $os->id, '', '', '1', '', $p->public_id);
        [$a, $b] = [$lancar($peca), $lancar($arquivada)];
        app(RemoveStockItem::class)->handle($admin, $peca->id);
        app(ArchiveStockItem::class)->handle($admin, $arquivada->id);
        app(VoidServiceOrderCost::class)->handle($admin, $a->id, 'Peça não usada');
        app(VoidServiceOrderCost::class)->handle($admin, $b->id, 'Peça não usada');
        $volta = StockItem::query()->withSum('movements', 'quantity_delta')->findOrFail($peca->id);
        expect($volta->removed_at)->toBeNull()->and($volta->archived_at)->toBeNull()->and($volta->balance())->toBe(1);
        expect(StockItem::query()->findOrFail($arquivada->id)->archived_at)->not->toBeNull();
    });
});
