<?php

use App\Domain\Stock\Models\StockItem;
use App\Livewire\Finance\Sales;
use App\Livewire\Stock\Create;
use App\Livewire\Stock\Show;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;
use Tests\Support\StockFixture as K;
use Tests\Support\TransitionFixture as X;

// D-50 (telas): aba Estoque ao lado de Vendas; leitura do codigo na venda; aparelho com campos proprios.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

it('acesso: administrador e atendente abrem o estoque; tecnico nao; item de outra loja responde 404', function () {
    [$admin, $atd, $tec] = [X::admin(), S::atendente(), X::tecnico()];
    $item = K::item($admin, 2);
    $itemB = K::item(X::admin(F::LOJA_B), 2);

    C::como($admin);
    $this->get(route('estoque.index'))->assertOk()->assertSee('Cadastrar item')->assertSee($item->name);
    $this->get(route('vendas.index'))->assertOk()->assertSee(route('estoque.index'));
    $this->get(route('estoque.show', ['item' => $item->public_id]))->assertOk()->assertSee('Ajustar saldo');
    $this->get(route('estoque.show', ['item' => $itemB->public_id]))->assertNotFound();

    C::como($atd);
    $this->get(route('estoque.index'))->assertOk();
    $this->get(route('estoque.novo'))->assertOk();
    $this->get(route('estoque.show', ['item' => $item->public_id]))->assertOk()->assertSee('Dar entrada')->assertDontSee('Ajustar saldo');

    C::como($tec);
    $this->get(route('estoque.index'))->assertForbidden();
    $this->get(route('estoque.show', ['item' => $item->public_id]))->assertForbidden();
});

it('venda: o codigo lido escolhe o item e traz o preco do servidor; ler de novo soma 1; codigo desconhecido avisa', function () {
    $atd = S::atendente();
    $codigo = K::ean13();
    $item = K::item(X::admin(), 5, barcode: $codigo, preco: '35,00');

    F::em(F::LOJA_A, function () use ($atd, $codigo, $item): void {
        $this->actingAs($atd);
        Livewire::test(Sales::class)
            ->set('code', $codigo."\r")->call('scan')
            ->assertSet('stockItem', $item->public_id)->assertSet('unitPrice', '35,00')->assertSet('quantity', '1')
            ->set('code', $codigo)->call('scan')->assertSet('quantity', '2')
            ->set('code', 'NAO-EXISTE-'.bin2hex(random_bytes(3)))->call('scan')->assertHasErrors('code')
            ->call('record')->assertHasNoErrors()->assertSee('Venda registrada: R$ 70,00.');
    });
    expect(K::saldo($item))->toBe(3);
});

it('venda de aparelho: campos de aparelho aparecem e a venda grava marca, modelo, estado e IMEI', function () {
    $atd = S::atendente();
    $imei = K::imei();

    F::em(F::LOJA_A, function () use ($atd, $imei): void {
        $this->actingAs($atd);
        Livewire::test(Sales::class)
            ->set('kind', 'device')->assertSee('Estado do aparelho')->assertSee('Valor do aparelho')->assertDontSee('Ex.: capinha')
            ->set('deviceBrand', 'Apple')->set('deviceModel', 'iPhone 12')->set('deviceCondition', 'refurbished')->set('deviceImei', $imei)
            ->set('unitPrice', '2.100,00')->call('record')->assertHasNoErrors()->assertSee('IMEI '.$imei)->assertSee('Seminovo');
    });
});

it('cadastro pela tela leva ao item; entrada pela tela soma; atendente nao ajusta', function () {
    $atd = S::atendente();
    $nome = 'Película 3D '.bin2hex(random_bytes(3));

    F::em(F::LOJA_A, function () use ($atd, $nome): void {
        $this->actingAs($atd);
        Livewire::test(Create::class)->set('kind', 'part')->set('name', $nome)->set('quantity', '4')->set('salePrice', '25,00')
            ->call('save')->assertHasNoErrors()->assertRedirect();
    });
    $item = F::em(F::LOJA_A, fn () => StockItem::query()->where('name', $nome)->firstOrFail());
    F::em(F::LOJA_A, function () use ($atd, $item): void {
        $this->actingAs($atd);
        Livewire::test(Show::class, ['item' => $item])->set('entryQuantity', '6')->call('entry')->assertHasNoErrors()->assertSee('Entrada registrada.')
            ->set('adjustDelta', '-1')->set('adjustReason', 'teste')->call('adjust')->assertForbidden();
    });
    expect(K::saldo($item))->toBe(10);
});
