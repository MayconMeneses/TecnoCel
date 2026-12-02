<?php

use App\Domain\Credit\Models\CustomerDebt;
use App\Domain\Finance\Actions\CheckoutCart;
use App\Domain\Finance\Card\PaymentChoice;
use App\Domain\Finance\Models\StoreSale;
use App\Livewire\Finance\Cart;
use App\Livewire\Finance\Sales;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;
use Tests\Support\StockFixture as K;
use Tests\Support\TransitionFixture as X;

// D-74: toda venda pelo carrinho. Aparelho digitado, item da lista do estoque e item avulso numa venda so, com um
// pagamento; as mesmas regras da venda de um item; o mesmo IMEI duas vezes e recusado.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

/** @return array<string, mixed> aparelho digitado (avulso) */
function aparelhoDigitado(string $imei, string $preco = '1.200,00'): array
{
    return ['kind' => 'device', 'description' => '', 'quantity' => '1', 'price' => $preco, 'cost' => '900,00',
        'device' => ['type' => 'phone', 'brand' => 'Samsung', 'model' => 'Galaxy A06', 'condition' => 'new', 'imei' => $imei, 'storage' => '128 GB']];
}

it('celular digitado, capinha do estoque e pendrive avulso numa venda so, com um pagamento', function () {
    $atd = S::atendente();
    $capinha = K::item(X::admin(), 4, preco: '35,00', custo: '10,00');
    $cliente = C::criar(F::LOJA_A, 'Carrinho Misto '.bin2hex(random_bytes(2)));
    $imei = K::imei();
    $linhas = [aparelhoDigitado($imei), ['item' => $capinha->public_id, 'quantity' => '1', 'price' => '35,00'],
        ['kind' => 'accessory', 'description' => 'Pendrive 64 GB', 'quantity' => '2', 'price' => '40,00', 'cost' => '15,00']];

    $f = F::em(F::LOJA_A, fn () => app(CheckoutCart::class)->handle($atd, $linhas, 'pix', bin2hex(random_bytes(16)), $cliente->public_id));
    $vendas = F::em(F::LOJA_A, fn () => StoreSale::query()->where('checkout_id', $f->id)->orderBy('id')->get());

    expect($f->items)->toBe(3)->and($f->total->format())->toBe('R$ 1.315,00')->and($vendas)->toHaveCount(3)
        ->and($vendas->pluck('customer_id')->unique()->all())->toBe([$cliente->id])
        ->and($vendas->firstWhere('stock_item_id', $capinha->id)?->cost_amount?->format())->toBe('R$ 10,00')
        ->and($vendas->firstWhere('device_imei', $imei)?->stock_item_id)->toBeNull()
        ->and($vendas->firstWhere('description', 'Pendrive 64 GB')?->cost_amount?->format())->toBe('R$ 30,00')
        ->and(K::saldo($capinha))->toBe(3);
});

it('fiado no carrinho misto: uma divida com tudo o que foi comprado, repartida nas linhas', function () {
    $atd = S::atendente();
    $capinha = K::item(X::admin(), 2, preco: '30,00');
    $cliente = C::criar(F::LOJA_A, 'Carrinho Fiado '.bin2hex(random_bytes(2)));
    $linhas = [['item' => $capinha->public_id, 'quantity' => '1', 'price' => '30,00'],
        ['kind' => 'accessory', 'description' => 'Pendrive', 'quantity' => '1', 'price' => '70,00']];

    $f = F::em(F::LOJA_A, fn () => app(CheckoutCart::class)->handle($atd, $linhas, 'pix', bin2hex(random_bytes(16)), $cliente->public_id,
        new PaymentChoice(credit: true, paidNow: '20,00')));
    $divida = F::em(F::LOJA_A, fn () => CustomerDebt::query()->where('checkout_id', $f->id)->firstOrFail());
    $fiados = F::em(F::LOJA_A, fn () => StoreSale::query()->where('checkout_id', $f->id)->get()->map(fn (StoreSale $v): string => $v->credit_amount->toDecimalString())->sort()->values()->all());

    expect($divida->amount->toDecimalString())->toBe('80.00')->and($divida->description)->toContain('Pendrive')->toContain($capinha->name)
        ->and($fiados)->toBe(['24.00', '56.00']);
});

it('recusa: o mesmo IMEI duas vezes, IMEI que esta no estoque e item avulso invalido; nada e gravado', function () {
    $atd = S::atendente();
    $noEstoque = K::aparelho(X::admin());
    $imei = K::imei();
    $antes = F::em(F::LOJA_A, fn () => StoreSale::query()->count());
    $fechar = fn (array $linhas) => F::em(F::LOJA_A, fn () => app(CheckoutCart::class)->handle($atd, $linhas, 'pix', bin2hex(random_bytes(16))));
    $erro = function (callable $f): string {
        try {
            $f();
        } catch (ValidationException $e) {
            return (string) collect($e->errors())->flatten()->first();
        }

        return '';
    };

    expect($erro(fn () => $fechar([aparelhoDigitado($imei), aparelhoDigitado($imei)])))->toContain('duas vezes no carrinho')
        ->and($erro(fn () => $fechar([aparelhoDigitado($noEstoque->device_imei), ['item' => $noEstoque->public_id, 'quantity' => '1', 'price' => '900,00']])))->toContain('está no estoque')
        ->and($erro(fn () => $fechar([aparelhoDigitado($noEstoque->device_imei)])))->toContain('Item 1 do carrinho')->toContain('está no estoque')
        ->and($erro(fn () => $fechar([['kind' => 'accessory', 'description' => 'x', 'quantity' => '1', 'price' => '10,00']])))->toContain('2 a 200 caracteres')
        ->and($erro(fn () => $fechar([['kind' => 'device', 'description' => '', 'quantity' => '2', 'price' => '10,00', 'device' => ['brand' => 'Moto', 'model' => 'G', 'condition' => 'new']]])))->toContain('um por vez')
        ->and(F::em(F::LOJA_A, fn () => StoreSale::query()->count()))->toBe($antes);
});

it('tela: adicionar aparelho digitado, item da lista e avulso; cliente obrigatorio pelo termo; finalizar uma vez', function () {
    $atd = S::atendente();
    $capinha = K::item(X::admin(), 3, preco: '35,00');
    $cliente = C::criar(F::LOJA_A, 'Tela Carrinho '.bin2hex(random_bytes(2)));
    F::em(F::LOJA_A, function () use ($atd, $capinha, $cliente): void {
        $this->actingAs($atd);
        $tela = Livewire::test(Cart::class)->assertSee('Adicionar ao carrinho')
            ->set('kind', 'device')->set('deviceBrand', 'Samsung')->set('deviceModel', 'Galaxy A06')->set('deviceCondition', 'new')
            ->set('deviceImei', K::imei())->set('unitPrice', '1.200,00')->call('addItem')->assertHasNoErrors()
            ->set('kind', 'accessory')->set('stockItem', $capinha->public_id)->assertSet('unitPrice', '35,00')->call('addItem')->assertHasNoErrors()
            ->set('description', 'Pendrive 64 GB')->set('quantity', '2')->set('unitPrice', '40,00')->call('addItem')->assertHasNoErrors()
            ->set('description', 'x')->set('unitPrice', '10,00')->call('addItem')->assertHasErrors('description')
            ->assertCount('lines', 3)->assertSee('R$ 1.315,00')
            ->call('checkout')->assertHasErrors('customer')
            ->call('pickBuyer', $cliente->public_id)->call('checkout')->assertHasNoErrors()
            ->assertSee('Venda registrada: 3 itens, R$ 1.315,00.')->assertSeeHtml('data-termo')->assertCount('lines', 0);
    });
    expect(K::saldo($capinha))->toBe(2);
});

it('a tela Vendas so tem o carrinho (sem Registrar venda); tirar uma linha tira so ela', function () {
    $atd = S::atendente();
    F::em(F::LOJA_A, function () use ($atd): void {
        $this->actingAs($atd);
        Livewire::test(Sales::class)->assertSeeHtml('data-carrinho')->assertSeeHtml('data-item-carrinho')->assertDontSee('Registrar venda');
        Livewire::test(Cart::class)->set('description', 'Pendrive')->set('unitPrice', '40,00')->call('addItem')
            ->set('description', 'Capinha')->set('unitPrice', '20,00')->call('addItem')->assertCount('lines', 2)
            ->call('remove', 0)->assertCount('lines', 1)->assertSee('R$ 20,00')->assertDontSee('Pendrive');
    });
});
