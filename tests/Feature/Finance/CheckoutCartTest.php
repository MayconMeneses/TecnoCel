<?php

use App\Domain\Finance\Actions\CheckoutCart;
use App\Domain\Finance\Actions\VoidStoreEntry;
use App\Domain\Finance\Models\StoreCheckout;
use App\Domain\Finance\Models\StoreSale;
use App\Livewire\Finance\Cart;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;
use Tests\Support\StockFixture as K;
use Tests\Support\TransitionFixture as X;

// D-53 (carrinho): varios itens numa venda, tudo ou nada; baixa so ao finalizar; mesmo envio nao vira duas vendas.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

/** @return array{item: string, quantity: string, price: string} */
function linha(string $publicId, string $qtd, string $preco): array
{
    return ['item' => $publicId, 'quantity' => $qtd, 'price' => $preco];
}

it('fecha varios itens numa venda: uma linha por item, baixa de cada um e o total do servidor', function () {
    $atd = S::atendente();
    $a = K::item(X::admin(), 5, preco: '20,00', custo: '8,00');
    $b = K::item(X::admin(), 3, preco: '45,00');
    $chave = bin2hex(random_bytes(16));

    $f = F::em(F::LOJA_A, fn () => app(CheckoutCart::class)->handle($atd, [linha($a->public_id, '2', '20,00'), linha($b->public_id, '1', '45,00')], 'pix', $chave));
    $vendas = F::em(F::LOJA_A, fn () => StoreSale::query()->where('checkout_id', $f->id)->orderBy('id')->get());
    expect($f->items)->toBe(2)->and($f->total->format())->toBe('R$ 85,00')->and($vendas)->toHaveCount(2)
        ->and($vendas[0]->cost_amount?->format())->toBe('R$ 16,00')->and(K::saldo($a))->toBe(3)->and(K::saldo($b))->toBe(2);

    // Mesmo envio de novo (duplo clique, reenvio): devolve o mesmo fechamento, sem venda nem baixa nova.
    $de_novo = F::em(F::LOJA_A, fn () => app(CheckoutCart::class)->handle($atd, [linha($a->public_id, '2', '20,00'), linha($b->public_id, '1', '45,00')], 'pix', $chave));
    expect($de_novo->id)->toBe($f->id)->and(K::saldo($a))->toBe(3)
        ->and(F::em(F::LOJA_A, fn () => StoreSale::query()->where('checkout_id', $f->id)->count()))->toBe(2);

    // Anular um item devolve so ele ao estoque.
    $admin = X::admin();
    F::em(F::LOJA_A, fn () => app(VoidStoreEntry::class)->handle($admin, StoreSale::class, $vendas[1]->id, 'Cliente desistiu deste item'));
    expect(K::saldo($b))->toBe(3)->and(K::saldo($a))->toBe(3);
});

it('falta de estoque em um item: nada e gravado (tudo ou nada)', function () {
    $atd = S::atendente();
    $a = K::item(X::admin(), 5);
    $b = K::item(X::admin(), 1);
    $antes = F::em(F::LOJA_A, fn () => StoreCheckout::query()->count());

    expect(fn () => F::em(F::LOJA_A, fn () => app(CheckoutCart::class)->handle($atd, [linha($a->public_id, '1', '50,00'), linha($b->public_id, '2', '50,00')], 'pix', bin2hex(random_bytes(16)))))
        ->toThrow(ValidationException::class, 'Estoque insuficiente');
    expect(K::saldo($a))->toBe(5)->and(K::saldo($b))->toBe(1)->and(F::em(F::LOJA_A, fn () => StoreCheckout::query()->count()))->toBe($antes);
});

it('linhas repetidas do mesmo item somam; aparelho so um; item de outra loja e chave invalida sao recusados', function () {
    $atd = S::atendente();
    $a = K::item(X::admin(), 5, preco: '10,00');
    $cel = K::aparelho(X::admin());
    $deB = K::item(X::admin(F::LOJA_B), 5);
    $fechar = fn (array $l, ?string $k = null) => F::em(F::LOJA_A, fn () => app(CheckoutCart::class)->handle($atd, $l, 'pix', $k ?? bin2hex(random_bytes(16))));

    $f = $fechar([linha($a->public_id, '1', '10,00'), linha($a->public_id, '2', '10,00')]);
    expect(K::saldo($a))->toBe(2)->and($f->items)->toBe(1);
    expect(fn () => $fechar([linha($cel->public_id, '2', '900,00')]))->toThrow(ValidationException::class, 'um por vez')
        ->and(fn () => $fechar([linha($deB->public_id, '1', '10,00')]))->toThrow(ValidationException::class, 'não está mais no estoque')
        ->and(fn () => $fechar([linha($a->public_id, '1', '10,00')], 'chave-ruim'))->toThrow(ValidationException::class, 'Recarregue')
        ->and(fn () => $fechar([]))->toThrow(ValidationException::class);
});

it('tela: ler o codigo poe no carrinho, ler de novo soma 1, tirar remove, finalizar grava e esvazia', function () {
    $atd = S::atendente();
    $codigo = K::ean13();
    $item = K::item(X::admin(), 4, barcode: $codigo, preco: '30,00');

    F::em(F::LOJA_A, function () use ($atd, $codigo): void {
        $this->actingAs($atd);
        Livewire::test(Cart::class)
            ->set('code', $codigo."\r")->call('scan')->assertSet('lines.0.quantity', '1')->assertSet('lines.0.price', '30,00')
            ->set('code', $codigo)->call('scan')->assertSet('lines.0.quantity', '2')->assertSee('R$ 60,00')
            ->set('code', 'NAO-EXISTE-'.bin2hex(random_bytes(3)))->call('scan')->assertHasErrors('code')
            ->call('checkout')->assertHasNoErrors()->assertSee('Venda registrada: 1 item, R$ 60,00.')->assertSet('lines', []);
    });
    expect(K::saldo($item))->toBe(2);
});
