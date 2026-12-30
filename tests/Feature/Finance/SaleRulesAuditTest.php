<?php

use App\Domain\Devices\StorageText;
use App\Domain\Finance\Actions\CheckoutCart;
use App\Domain\Finance\Actions\RecordStoreSale;
use App\Domain\Finance\Models\StoreSale;
use App\Domain\ServiceOrders\Actions\SearchServiceOrders;
use App\Domain\Stock\Actions\CreateStockItem;
use App\Livewire\Finance\Cart;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;
use Tests\Support\StockFixture as K;
use Tests\Support\TransitionFixture as X;

// Auditoria de 2026-11-27: defeitos achados na leitura do codigo de venda, carrinho e busca, cada um com o caso que o
// reproduz. Valores e textos do aparelho saem do servidor; o que vem do navegador so escolhe.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

it('carrinho: o mesmo item em duas linhas com precos diferentes e recusado; com o mesmo preco, soma', function () {
    $atd = S::atendente();
    // D-120: so o item sem preco cadastrado aceita preco digitado, entao so ele pode chegar com dois precos.
    $item = K::item(X::admin(), 10, preco: '');
    $linha = fn (string $q, string $p): array => ['item' => $item->public_id, 'quantity' => $q, 'price' => $p];

    expect(fn () => F::em(F::LOJA_A, fn () => app(CheckoutCart::class)->handle($atd, [$linha('2', '20,00'), $linha('1', '15,00')], 'pix', bin2hex(random_bytes(16)))))
        ->toThrow(ValidationException::class, 'duas linhas com preços diferentes');
    $f = F::em(F::LOJA_A, fn () => app(CheckoutCart::class)->handle($atd, [$linha('2', '20,00'), $linha('1', '20,00')], 'pix', bin2hex(random_bytes(16))));

    expect($f->total->format())->toBe('R$ 60,00')->and(K::saldo($item))->toBe(7);
});

it('venda de relogio ou fone nao pede cliente (nao tem termo); celular pede; o cliente nunca fica para a venda seguinte', function () {
    $atd = S::atendente();
    $cliente = C::criar(F::LOJA_A);

    F::em(F::LOJA_A, function () use ($atd, $cliente): void {
        $this->actingAs($atd);
        Livewire::test(Cart::class)
            ->set('kind', 'device')->set('deviceType', 'audio')->set('deviceBrand', 'JBL')->set('deviceModel', 'Tune 520BT')->set('deviceCondition', 'new')
            ->set('unitPrice', '250,00')->call('addItem')->call('checkout')->assertHasNoErrors()->assertSet('termUrls', [])
            ->set('kind', 'device')->set('deviceBrand', 'Samsung')->set('deviceModel', 'Galaxy A15')->set('deviceCondition', 'new')->set('unitPrice', '900,00')
            ->call('addItem')->call('checkout')->assertHasErrors('customer')
            ->call('remove', 0)->call('pickBuyer', $cliente->public_id)->set('kind', 'device')->set('deviceType', 'watch')->set('deviceBrand', 'Apple')->set('deviceModel', 'Apple Watch SE (2ª geração)')
            ->set('deviceCondition', 'used')->set('unitPrice', '800,00')->call('addItem')->call('checkout')->assertHasNoErrors()->assertSet('buyer', '');
    });
});

it('carrinho: quem decide se o aparelho pede cliente e o estoque, nao a linha que vem do navegador', function () {
    $atd = S::atendente();
    $admin = X::admin();
    $aparelho = K::aparelho($admin);
    $relogio = F::em(F::LOJA_A, fn () => app(CreateStockItem::class)->handle($admin, ['kind' => 'device', 'unitCost' => '300,00', 'salePrice' => '500,00'], [
        'type' => 'watch', 'brand' => 'Samsung', 'model' => 'Galaxy Watch7', 'condition' => 'new',
    ]));
    $linha = fn ($i, bool $device): array => ['item' => $i->public_id, 'name' => $i->name, 'quantity' => '1', 'price' => '500,00', 'device' => $device];

    F::em(F::LOJA_A, function () use ($atd, $linha, $aparelho, $relogio): void {
        $this->actingAs($atd);
        Livewire::test(Cart::class)->set('lines', [$linha($aparelho, false)])->call('checkout')->assertHasErrors('customer');
        Livewire::test(Cart::class)->set('lines', [$linha($relogio, true)])->call('checkout')->assertHasNoErrors()->assertSet('termUrls', []);
    });
    expect(K::saldo($aparelho))->toBe(1)->and(K::saldo($relogio))->toBe(0);
});

it('identificador invalido vindo da tela nao derruba a pagina: e so ignorado', function () {
    $atd = S::atendente();

    F::em(F::LOJA_A, function () use ($atd): void {
        $this->actingAs($atd);
        Livewire::test(Cart::class)->call('pickBuyer', str_repeat('-', 36))->assertSet('buyer', '')
            ->set('stockItem', str_repeat('-', 36))->assertOk()
            ->set('kind', 'device')->set('deviceBrand', 'Samsung')->set('deviceModel', 'Galaxy A15')->set('deviceCondition', 'new')->set('unitPrice', '900,00')
            ->call('addItem')->call('checkout')->assertHasErrors();
        Livewire::test(Cart::class)->set('lines', [['item' => 'nao-e-uuid', 'name' => 'x', 'quantity' => '1', 'price' => '10,00', 'device' => true]])
            ->call('checkout')->assertHasErrors('cart');
    });
});

it('armazenamento tem uma escrita so: 128gb, 128 G e 128 GB gravam 128 GB', function () {
    expect(array_map(StorageText::normalize(...), ['128gb', ' 128  G ', '128 GB', '1tb', '2 T', '64 gb ram', '']))
        ->toBe(['128 GB', '128 GB', '128 GB', '1 TB', '2 TB', '64 gb ram', '']);

    $admin = X::admin();
    F::em(F::LOJA_A, fn () => app(RecordStoreSale::class)->handle($admin, 'device', '', '1', '900,00', '', 'pix',
        ['type' => 'phone', 'brand' => 'Samsung', 'model' => 'Galaxy A15', 'condition' => 'new', 'storage' => '128gb']));
    $venda = F::em(F::LOJA_A, fn () => StoreSale::query()->orderByDesc('id')->firstOrFail());

    expect($venda->device_storage)->toBe('128 GB')->and($venda->description)->toBe('Samsung Galaxy A15 128 GB');
});

it('busca por protocolo traz so a OS daquele numero e ano, nao clientes cujo telefone tem os mesmos digitos', function () {
    $os = S::criar(F::LOJA_A);
    $yy = substr((string) $os->number_year, -2);
    $digitos = str_pad((string) $os->number, 3, '0', STR_PAD_LEFT).$yy;
    $oito = substr($digitos.'0000', 0, 8);   // o telefone contem os digitos do protocolo
    $outra = S::criar(F::LOJA_A, cliente: C::criar(F::LOJA_A, 'Telefone parecido', '(85) 9'.substr($oito, 0, 4).'-'.substr($oito, 4, 4)));
    $admin = X::admin();

    $achados = F::em(F::LOJA_A, fn () => collect(app(SearchServiceOrders::class)->handle($admin, $os->protocol(), porPagina: 100)->items())->pluck('id')->all());

    expect($achados)->toContain($os->id)->not->toContain($outra->id);
});
