<?php

use App\Domain\Credit\Models\CustomerDebt;
use App\Domain\Finance\Actions\CheckoutCart;
use App\Domain\Finance\Actions\VoidStoreEntry;
use App\Domain\Finance\Card\PaymentChoice;
use App\Domain\Finance\Data\SaleDiscount;
use App\Domain\Finance\Models\StoreCheckout;
use App\Domain\Finance\Models\StoreSale;
use App\Domain\Identity\Models\User;
use App\Domain\Printing\EscPos\Ticket;
use App\Domain\Printing\PlainTickets;
use App\Domain\Reports\PeriodChoice;
use App\Domain\Reports\StoreReport;
use App\Livewire\Finance\Cart;
use App\Livewire\Finance\Sales;
use App\Livewire\Reports\Index;
use App\Support\Money\Money;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;
use Tests\Support\StockFixture as K;
use Tests\Support\TransitionFixture as X;

// D-120: desconto na venda inteira, em reais ou porcentagem, com o nome de quem deu; preco do estoque travado.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

/** @param  list<array{item?: string, quantity: string, price: string, kind?: string, description?: string, cost?: string}>  $linhas */
function venderComDesconto(User $ator, array $linhas, SaleDiscount $d, ?PaymentChoice $escolha = null, string $cliente = ''): StoreCheckout
{
    return F::em($ator->store_id, fn () => app(CheckoutCart::class)->handle($ator, $linhas, 'pix', bin2hex(random_bytes(16)), $cliente, $escolha ?? new PaymentChoice, $d));
}

/** @return array{kind: string, description: string, quantity: string, price: string, cost: string} */
function avulsa(string $preco, string $qtd = '1', string $custo = ''): array
{
    return ['kind' => 'accessory', 'description' => 'Item avulso', 'quantity' => $qtd, 'price' => $preco, 'cost' => $custo];
}

it('R$ 200 com R$ 40 de desconto: guarda os tres valores e quem deu; o lucro usa o valor com desconto', function () {
    $atd = S::atendente();
    $item = K::item(X::admin(), 5, preco: '200,00', custo: '90,00');
    $lucro = fn (): int => F::em(F::LOJA_A, fn () => StoreReport::build(PeriodChoice::currentMonth()->period)->operations->netResult->cents());
    $antes = $lucro();
    $f = venderComDesconto($atd, [['item' => $item->public_id, 'quantity' => '1', 'price' => '200,00']], new SaleDiscount('valor', '40,00'));
    F::em(F::LOJA_A, function () use ($f, $atd): void {
        $v = $f->sales()->sole();
        expect($f->total->format())->toBe('R$ 160,00')->and($f->discount_amount->format())->toBe('R$ 40,00')->and($f->recorded_by_user_id)->toBe($atd->id)
            ->and($v->unit_price->format())->toBe('R$ 200,00')->and($v->discount_amount->format())->toBe('R$ 40,00')->and($v->amount->format())->toBe('R$ 160,00');
    });
    expect($lucro() - $antes)->toBe(7000);
});

it('porcentagem arredonda no centavo e as partes de cada item somam o desconto exato', function (array $precos, string $pct, string $desconto, string $total) {
    $f = venderComDesconto(S::atendente(), array_map(fn (string $p): array => avulsa($p), $precos), new SaleDiscount('porcentagem', $pct));
    F::em(F::LOJA_A, function () use ($f, $desconto, $total): void {
        $vendas = $f->sales()->get();
        $soma = fn (string $campo): string => $vendas->reduce(fn (Money $s, StoreSale $v): Money => $s->add($v->{$campo}), Money::zero())->toDecimalString();
        expect($f->discount_amount->toDecimalString())->toBe($desconto)->and($f->total->toDecimalString())->toBe($total)
            ->and($soma('discount_amount'))->toBe($desconto)->and($soma('amount'))->toBe($total)
            ->and($vendas->every(fn (StoreSale $v): bool => $v->amount->isPositive()))->toBeTrue();
    });
})->with([
    '10% de 100' => [['100,00'], '10', '10.00', '90.00'],
    '33,33% de tres itens' => [['10,00', '10,00', '10,01'], '33,33%', '10.00', '20.01'],
    'meio centavo sobe' => [['0,05', '0,05'], '15', '0.02', '0.08'],
    'item de um centavo nao zera' => [['0,01', '99,99'], '50', '50.00', '50.00'],
    '99,99%' => [['100,00'], '99.99', '99.99', '0.01'],
]);

it('recusa desconto do valor todo, maior, negativo ou ilegivel, e nada e gravado', function (string $tipo, string $valor) {
    $atd = S::atendente();
    $conta = fn (): int => F::em(F::LOJA_A, fn () => StoreCheckout::query()->count());
    $antes = $conta();
    expect(fn () => venderComDesconto($atd, [avulsa('50,00'), avulsa('30,00')], new SaleDiscount($tipo, $valor)))->toThrow(ValidationException::class);
    expect($conta())->toBe($antes);
})->with([['valor', '80,00'], ['valor', '79,99'], ['valor', '100,00'], ['valor', '-5,00'], ['valor', 'abc'], ['porcentagem', '100'], ['porcentagem', '-1'], ['porcentagem', 'x']]);

it('fiado: a divida nasce do valor com desconto', function () {
    $cliente = C::criar(F::LOJA_A, 'Desconto Fiado '.bin2hex(random_bytes(3)));
    $f = venderComDesconto(S::atendente(), [avulsa('150,00'), avulsa('50,00')], new SaleDiscount('valor', '40,00'), new PaymentChoice(credit: true, paidNow: '60,00'), $cliente->public_id);
    F::em(F::LOJA_A, function () use ($f): void {
        expect($f->credit_amount->format())->toBe('R$ 100,00')
            ->and(CustomerDebt::query()->where('checkout_id', $f->id)->sole()->amount->format())->toBe('R$ 100,00')
            ->and($f->sales()->get()->reduce(fn (Money $s, StoreSale $v): Money => $s->add($v->credit_amount), Money::zero())->format())->toBe('R$ 100,00');
    });
});

it('preco do estoque e travado no servidor; item sem preco aceita o digitado', function () {
    $atd = S::atendente();
    $com = K::item(X::admin(), 5, preco: '100,00');
    $sem = K::item(X::admin(), 5, preco: '');
    foreach (['80,00', '120,00'] as $preco) {
        expect(fn () => venderComDesconto($atd, [['item' => $com->public_id, 'quantity' => '1', 'price' => $preco]], new SaleDiscount))
            ->toThrow(ValidationException::class, 'no estoque é R$ 100,00');
    }
    expect(venderComDesconto($atd, [['item' => $sem->public_id, 'quantity' => '1', 'price' => '80,00']], new SaleDiscount)->total->format())->toBe('R$ 80,00');
});

it('tela: mostra valor, desconto e total, ignora preco mexido no navegador e registra', function () {
    $atd = S::atendente();
    $item = K::item(X::admin(), 5, preco: '200,00');
    F::em(F::LOJA_A, function () use ($atd, $item): void {
        $this->actingAs($atd);
        Livewire::test(Cart::class)->call('putOne', $item->public_id)->assertSee('Dar desconto')->assertDontSeeHtml('data-cart-desconto')
            ->set('lines.0.price', '1,00')->assertSet('lines.0.price', '200,00')->assertSeeHtml('<strong data-cart-total>R$ 200,00</strong>')
            ->call('openDiscount')->set('discountValue', '40,00')
            ->assertSeeHtml('<span data-cart-valor>R$ 200,00</span>')->assertSeeHtml('<span data-cart-desconto>R$ 40,00</span>')->assertSeeHtml('<strong data-cart-total>R$ 160,00</strong>')
            ->set('discountKind', 'porcentagem')->assertSet('discountValue', '')->set('discountValue', '10')->assertSeeHtml('<strong data-cart-total>R$ 180,00</strong>')
            ->set('discountValue', '100')->assertSee('Informe a porcentagem de 0 a 99,99.')->call('checkout')->assertHasErrors('discount')
            ->set('discountValue', '20')->call('checkout')->assertHasNoErrors()->assertSee('R$ 160,00. Desconto: R$ 40,00.')
            ->assertSet('discountOpen', false)->assertSet('discountValue', '')->assertSet('lines', []);
        Livewire::test(Sales::class)->assertSee('Valor R$ 200,00 · Desconto R$ 40,00 · dado por '.$atd->name);
        Livewire::test(Cart::class)->call('putOne', $item->public_id)->call('openDiscount')->set('discountValue', '5')->call('remove', 0)->assertSet('discountValue', '');
    });
});

it('preco mudado no estoque com o carrinho aberto: avisa e mostra o novo antes de cobrar', function () {
    $atd = S::atendente();
    $item = K::item(X::admin(), 5, preco: '100,00');
    F::em(F::LOJA_A, function () use ($atd, $item): void {
        $this->actingAs($atd);
        $tela = Livewire::test(Cart::class)->call('putOne', $item->public_id);
        $item->forceFill(['sale_price' => Money::fromDecimalString('130.00')])->save();
        $tela->call('checkout')->assertHasErrors('cartPrice.0')->assertSet('lines.0.price', '130,00')->assertSeeHtml('<strong data-cart-total>R$ 130,00</strong>')
            ->call('checkout')->assertHasNoErrors();
    });
});

it('Relatorios: total e nome de quem deu; a venda anulada devolve o desconto', function () {
    $atd = S::atendente();
    $admin = X::admin();
    $meu = fn (): ?string => F::em(F::LOJA_A, fn () => collect(StoreReport::build(PeriodChoice::currentMonth()->period)->discounts['sellers'])->firstWhere('name', $atd->name)['amount'] ?? null)?->format();
    F::em(F::LOJA_A, fn () => $atd->forceFill(['name' => 'Vendedor '.bin2hex(random_bytes(4))])->save());
    $f = venderComDesconto($atd, [avulsa('200,00')], new SaleDiscount('valor', '40,00'));
    venderComDesconto($atd, [avulsa('100,00')], new SaleDiscount('porcentagem', '10'));
    venderComDesconto($atd, [avulsa('100,00')], new SaleDiscount);
    expect($meu())->toBe('R$ 50,00');
    F::em(F::LOJA_A, function () use ($admin, $atd): void {
        $this->actingAs($admin);
        Livewire::test(Index::class)->assertSeeHtml('data-ind="discounts"')->assertSee('por '.$atd->name);
    });
    F::em(F::LOJA_A, fn () => app(VoidStoreEntry::class)->handle($admin, StoreSale::class, $f->sales()->sole()->id, 'Cliente desistiu'));
    expect($meu())->toBe('R$ 10,00');
    $outra = X::admin(F::LOJA_B);
    expect(F::em(F::LOJA_B, fn () => collect(StoreReport::build(PeriodChoice::currentMonth()->period)->discounts['sellers'])->pluck('name')->all()))->not->toContain($atd->name)
        ->and($outra->store_id)->toBe(F::LOJA_B);
});

it('comprovante traz valor, desconto e total; sem desconto continua so o total', function () {
    $atd = S::atendente();
    $com = venderComDesconto($atd, [avulsa('200,00')], new SaleDiscount('valor', '40,00'));
    $sem = venderComDesconto($atd, [avulsa('200,00')], new SaleDiscount);
    $cupom = fn (StoreCheckout $f): string => F::em(F::LOJA_A, fn () => PlainTickets::receipt($f, new Ticket));
    expect($cupom($com))->toMatch('/Valor +R\$ ?200,00/')->toMatch('/Desconto +-R\$ ?40,00/')->toContain('160,00')
        ->and($cupom($sem))->not->toContain('Desconto');
});

it('o banco recusa conta que nao fecha e mudanca do desconto depois da venda', function () {
    $f = venderComDesconto(S::atendente(), [avulsa('200,00')], new SaleDiscount('valor', '40,00'));
    F::em(F::LOJA_A, function () use ($f): void {
        expect(fn () => DB::transaction(fn () => DB::table('store_sales')->where('checkout_id', $f->id)->update(['discount_amount' => '10.00'])))->toThrow(QueryException::class);
        $linha = (array) DB::table('store_sales')->where('checkout_id', $f->id)->first();
        unset($linha['id'], $linha['public_id']);
        expect(fn () => DB::transaction(fn () => DB::table('store_sales')->insert([...$linha, 'amount' => '200.00'])))->toThrow(QueryException::class, 'store_sales_amount_check');
    });
});
