<?php

use App\Domain\Finance\Actions\CheckoutCart;
use App\Domain\Stock\Actions\AdjustStock;
use App\Domain\Stock\Actions\ArchiveStockItem;
use App\Domain\Stock\Actions\RecordStockEntry;
use App\Domain\Stock\KnownStockItems;
use App\Domain\Stock\Models\StockItem;
use App\Livewire\Stock\Create;
use App\Livewire\Stock\Show;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;
use Tests\Support\StockFixture as K;
use Tests\Support\TransitionFixture as X;

// D-116: o cadastro avisa que o produto ja existe, mesmo zerado, e leva para a reposicao.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

function cadastrarNoEstoque(string $nome, string $tipo = 'accessory'): StockItem
{
    $atd = S::atendente();
    F::em(F::LOJA_A, function () use ($nome, $tipo, $atd): void {
        test()->actingAs($atd);
        Livewire::test(Create::class)->set('kind', $tipo)->set('name', $nome)->call('save')->assertHasNoErrors()->assertRedirect();
    });

    return F::em(F::LOJA_A, fn () => StockItem::query()->where('name', $nome)->latest('id')->firstOrFail());
}

it('escrever o nome mostra o item zerado, sem ligar para acento, e o link leva para a entrada', function () {
    $marca = 'Zq'.bin2hex(random_bytes(4));
    $item = cadastrarNoEstoque("Película {$marca} fosca");
    $admin = X::admin();
    $atd = S::atendente();
    F::em(F::LOJA_A, fn () => app(AdjustStock::class)->handle($admin, $item->id, '-1', 'Zerar para o teste'));
    F::em(F::LOJA_A, function () use ($marca, $item, $atd): void {
        $this->actingAs($atd);
        Livewire::test(Create::class)->assertDontSee('É um destes produtos?')
            ->set('name', "pelicula {$marca}")->assertSee('É um destes produtos?')->assertSee('estoque zerado')
            ->assertSee(route('estoque.show', ['item' => $item->public_id]).'#titulo-entrada')
            ->set('kind', 'part')->assertDontSee('estoque zerado');
    });
});

it('nome igual pergunta antes de gravar; responder que e outro cadastra; o saldo do primeiro nao muda', function () {
    $nome = 'Cabo Zq'.bin2hex(random_bytes(4));
    $item = cadastrarNoEstoque($nome);
    $total = fn () => F::em(F::LOJA_A, fn () => StockItem::query()->where('name', 'ilike', $nome)->count());
    $atd = S::atendente();
    F::em(F::LOJA_A, function () use ($nome, $atd): void {
        $this->actingAs($atd);
        $t = Livewire::test(Create::class)->set('name', '  '.mb_strtoupper($nome).' ')->call('save')->assertNoRedirect()
            ->assertSee('Já existe um produto com este nome. É o mesmo?');
        expect(StockItem::query()->where('name', 'ilike', $nome)->count())->toBe(1);
        $t->call('save', true)->assertHasNoErrors()->assertRedirect();
    });
    expect($total())->toBe(2)->and(K::saldo($item))->toBe(1);
});

it('o codigo de barras e o IMEI tambem acham o item, e o arquivado volta com a entrada', function () {
    $item = K::item($admin = X::admin(), 1, barcode: 'FONE'.bin2hex(random_bytes(5)));
    [$zerar, $arquivar, $entrar] = [app(AdjustStock::class), app(ArchiveStockItem::class), app(RecordStockEntry::class)];
    $achar = fn (string $tipo, string $nome, string $codigo, string $imei) => F::em(F::LOJA_A, fn () => app(KnownStockItems::class)->handle($tipo, $nome, $codigo, $imei)->pluck('id')->all());
    F::em(F::LOJA_A, function () use ($zerar, $arquivar, $admin, $item): void {
        $zerar->handle($admin, $item->id, '-1', 'Zerar para o teste');
        $arquivar->handle($admin, $item->id);
    });
    expect($achar('part', '', (string) $item->barcode, ''))->toBe([$item->id])->and($achar('accessory', 'ab', '', ''))->toBe([]);
    F::em(F::LOJA_A, fn () => $entrar->handle($admin, $item->id, '4', ''));
    expect(F::em(F::LOJA_A, fn () => $item->refresh()->archived_at))->toBeNull()->and(K::saldo($item))->toBe(4);
});

it('item de outra loja nunca aparece nem faz perguntar', function () {
    $b = K::item(X::admin(F::LOJA_B), 1, barcode: 'FONE'.bin2hex(random_bytes(5)));
    F::em(F::LOJA_A, function () use ($b): void {
        $k = app(KnownStockItems::class);
        expect($k->handle('accessory', $b->name, (string) $b->barcode, ''))->toBeEmpty()->and($k->sameName($b->kind->value, $b->name))->toBeFalse();
    });
});

it('repor o fone que zerou usa o mesmo cadastro, e o custo novo nao muda o lucro das vendas antigas', function () {
    $fone = K::item($admin = X::admin(), 10, barcode: 'FONE'.bin2hex(random_bytes(5)), custo: '20,00');
    $total = F::em(F::LOJA_A, fn () => StockItem::query()->count());
    $vender = fn (string $qtd) => F::em(F::LOJA_A, fn () => app(CheckoutCart::class)->handle($admin, [['item' => $fone->public_id, 'quantity' => $qtd, 'price' => '50,00']], 'pix', bin2hex(random_bytes(16)))->sales()->firstOrFail());
    $antiga = $vender('10');
    expect(K::saldo($fone))->toBe(0);
    F::em(F::LOJA_A, function () use ($admin, $fone): void {
        $this->actingAs($admin);
        Livewire::test(Create::class)->set('barcode', (string) $fone->barcode)->assertSee($fone->name)->assertSee('estoque zerado');
        Livewire::test(Show::class, ['item' => $fone->public_id])->set('entryQuantity', '10')->set('entryCost', '25,00')->call('entry')->assertHasNoErrors()->assertSee('Entrada registrada.');
    });
    $nova = $vender('1');
    expect(K::saldo($fone))->toBe(9)->and(F::em(F::LOJA_A, fn () => StockItem::query()->count()))->toBe($total)
        ->and(F::em(F::LOJA_A, fn () => $antiga->refresh()->unit_cost?->toDecimalString()))->toBe('20.00')
        ->and($nova->unit_cost?->toDecimalString())->toBe('25.00')
        ->and(F::em(F::LOJA_A, fn () => $fone->refresh()->only(['name', 'barcode', 'photo_version'])))->toBe(['name' => $fone->name, 'barcode' => $fone->barcode, 'photo_version' => $fone->photo_version]);
});
