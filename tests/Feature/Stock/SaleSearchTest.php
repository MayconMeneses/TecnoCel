<?php

use App\Domain\Stock\Actions\AdjustStock;
use App\Domain\Stock\Actions\CreateStockItem;
use App\Domain\Stock\Models\StockItem;
use App\Livewire\Finance\Cart;
use Livewire\Livewire;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;
use Tests\Support\StockFixture as K;
use Tests\Support\TransitionFixture as X;

// D-115: pesquisa com sugestoes na venda, em pecas, acessorios e aparelhos.
beforeEach(fn () => R::senhaRecente());

function itemChamado(string $nome, string $tipo = 'accessory', int $qtd = 3, int $loja = F::LOJA_A): StockItem
{
    $admin = X::admin($loja);
    $base = $tipo === 'device' ? ['kind' => 'device'] : ['kind' => $tipo, 'name' => $nome, 'barcode' => K::ean13(), 'quantity' => (string) $qtd, 'minQuantity' => ''];

    return F::em($loja, fn () => app(CreateStockItem::class)->handle($admin, [...$base, 'unitCost' => '20,00', 'salePrice' => '35,00'],
        $tipo === 'device' ? ['brand' => 'Marca', 'model' => $nome, 'condition' => 'used', 'imei' => K::imei(), 'storage' => '128 GB'] : []));
}

it('sugere enquanto escreve, sem ligar para acento, maiuscula ou ordem das palavras, em cada tipo', function (string $tipo) {
    $m = 'zq'.bin2hex(random_bytes(3));
    $a = itemChamado("Película Câmera {$m} Azul", $tipo);
    $zerado = itemChamado("Película Câmera {$m} Zerada", $tipo, 1);
    $admin = X::admin();
    F::em(F::LOJA_A, fn () => app(AdjustStock::class)->handle($admin, $zerado->id, '-1', 'Quebrou no balcão'));
    itemChamado("Película Câmera {$m} Outra loja", $tipo, 3, F::LOJA_B);
    $atd = S::atendente();
    F::em(F::LOJA_A, function () use ($a, $m, $tipo, $atd): void {
        $this->actingAs($atd);
        Livewire::test(Cart::class)->set('kind', $tipo)
            ->set('stockSearch', "pelicula {$m}")->assertSee($a->name)->assertDontSee('Zerada')->assertDontSee('Outra loja')
            ->set('stockSearch', strtoupper("{$m} camera"))->assertSee($a->name)
            ->set('stockSearch', "{$m} verde")->assertDontSee($a->name)->assertSee('Nada encontrado com saldo')
            ->set('stockSearch', "pel {$m}")->call('pickStockItem', $a->public_id)->assertSet('stockItem', $a->public_id)->assertSet('stockSearch', '')
            ->assertSee('Trocar item')->call('addItem')->assertHasNoErrors()->assertSet('stockItem', '');
    });
})->with(['part', 'accessory', 'device']);

it('acha por codigo e IMEI, Enter escolhe o primeiro e Trocar item volta para a pesquisa', function () {
    $c = itemChamado('Cabo '.uniqid());
    $d = K::aparelho(X::admin());
    $atd = S::atendente();
    F::em(F::LOJA_A, function () use ($c, $d, $atd): void {
        $this->actingAs($atd);
        Livewire::test(Cart::class)->set('stockSearch', (string) $c->barcode)->call('pickFirstStockItem')->assertSet('stockItem', $c->public_id)->assertSet('unitPrice', '35,00')
            ->call('clearStockItem')->assertSet('stockItem', '')->assertSet('unitPrice', '')
            ->set('kind', 'device')->set('stockSearch', (string) $d->device_imei)->call('pickFirstStockItem')->assertSet('stockItem', $d->public_id)
            ->call('clearStockItem')->call('pickFirstStockItem')->assertSet('stockItem', '');
    });
});

it('no maximo oito sugestoes, quem comeca com o texto vem antes, e curinga nao vale como tudo', function () {
    $m = 'zq'.bin2hex(random_bytes(3));
    itemChamado("A de {$m}");
    foreach (range(1, 9) as $n) {
        itemChamado("{$m} {$n}");
    }
    $atd = S::atendente();
    F::em(F::LOJA_A, function () use ($m, $atd): void {
        $this->actingAs($atd);
        $tela = Livewire::test(Cart::class)->set('stockSearch', $m)->assertDontSee("{$m} 9")->assertDontSee("A de {$m}");
        $tela->assertSeeInOrder(["{$m} 1", "{$m} 2", "{$m} 8"]);
        $tela->set('stockSearch', "a de {$m}")->assertSee("A de {$m}")
            ->set('stockSearch', "% {$m}")->assertSee('Nada encontrado com saldo');
    });
});
