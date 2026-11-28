<?php

use App\Domain\Finance\Actions\CheckoutCart;
use App\Domain\Finance\Actions\RecordPayment;
use App\Domain\Finance\Actions\RecordStoreSale;
use App\Domain\Finance\Card\Actions\SaveCardMachine;
use App\Domain\Finance\Card\Models\CardMachine;
use App\Domain\Finance\Card\PaymentChoice;
use App\Domain\Finance\Models\StoreSale;
use App\Domain\Identity\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Support\AuthFixture as A;
use Tests\Support\FinanceFixture as M;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;
use Tests\Support\StockFixture as K;
use Tests\Support\TransitionFixture as X;

// D-67: detalhes do pagamento gravados ao lado do valor. O valor (faturamento, D-04) continua o preco; acrescimo do
// cliente, taxa estimada, parcelas e valor entregue saem do servidor, com as taxas da maquininha guardada.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

function maquininha(User $admin, bool $ativa = true): CardMachine
{
    $taxas = [1 => '4,98', 2 => '9,91', 3 => '5,09'] + array_fill(4, 9, '');

    return F::em($admin->store_id, fn () => app(SaveCardMachine::class)->handle($admin, null, 'Ton '.bin2hex(random_bytes(3)), 'Ton', 'T2', '1,99', $taxas, $ativa));
}

/** @return array<string, mixed> */
function detalhes(string $tabela, int $id, int $loja = F::LOJA_A): array
{
    return (array) F::em($loja, fn () => DB::table($tabela)->where('id', $id)
        ->first([$tabela === 'store_checkouts' ? 'total as amount' : 'amount', 'card_machine_id', 'card_installments', 'card_fee_payer', 'card_surcharge', 'card_fee', 'cash_tendered']));
}

it('venda no credito 3x com o juros do cliente: valor fica o preco, acrescimo e taxa ao lado', function () {
    $m = maquininha(X::admin());
    $atd = S::atendente();
    $v = F::em(F::LOJA_A, fn () => app(RecordStoreSale::class)->handle($atd, 'accessory', 'Capinha', '1', '100,00', '', 'credit_card', pagamento: new PaymentChoice($m->public_id, 3, 'customer')));

    expect(detalhes('store_sales', $v->id))->toMatchArray(['amount' => '100.00', 'card_machine_id' => $m->id, 'card_installments' => 3,
        'card_fee_payer' => 'customer', 'card_surcharge' => '5.37', 'card_fee' => '5.36', 'cash_tendered' => null]);
});

it('debito e sempre 1x pago pela loja; cartao sem maquininha grava como antes', function () {
    $m = maquininha(X::admin());
    $atd = S::atendente();
    $d = F::em(F::LOJA_A, fn () => app(RecordStoreSale::class)->handle($atd, 'accessory', 'Cabo', '2', '50,00', '', 'debit_card', pagamento: new PaymentChoice($m->public_id, 6, 'customer')));
    $sem = F::em(F::LOJA_A, fn () => app(RecordStoreSale::class)->handle($atd, 'accessory', 'Cabo', '1', '30,00', '', 'credit_card'));

    expect(detalhes('store_sales', $d->id))->toMatchArray(['amount' => '100.00', 'card_installments' => 1, 'card_fee_payer' => 'store', 'card_surcharge' => '0.00', 'card_fee' => '1.99'])
        ->and(detalhes('store_sales', $sem->id))->toMatchArray(['amount' => '30.00', 'card_machine_id' => null, 'card_fee' => null]);
});

it('dinheiro guarda o valor recebido; recebido menor que o total e recusado sem gravar', function () {
    $atd = S::atendente();
    $v = F::em(F::LOJA_A, fn () => app(RecordStoreSale::class)->handle($atd, 'accessory', 'Fone', '1', '80,00', '', 'cash', pagamento: new PaymentChoice(tendered: '100,00')));
    expect(detalhes('store_sales', $v->id))->toMatchArray(['amount' => '80.00', 'cash_tendered' => '100.00', 'card_machine_id' => null]);

    $antes = F::em(F::LOJA_A, fn () => StoreSale::query()->count());
    try {
        F::em(F::LOJA_A, fn () => app(RecordStoreSale::class)->handle($atd, 'accessory', 'Fone', '1', '80,00', '', 'cash', pagamento: new PaymentChoice(tendered: '50,00')));
        $chaves = [];
    } catch (ValidationException $e) {
        $chaves = array_keys($e->errors());
    }
    expect($chaves)->toBe(['cashTendered'])->and(F::em(F::LOJA_A, fn () => StoreSale::query()->count()))->toBe($antes);
    expect(fn () => F::em(F::LOJA_A, fn () => app(RecordStoreSale::class)->handle($atd, 'accessory', 'Fone', '1', '80,00', '', 'cash', pagamento: new PaymentChoice(tendered: '99999999999999'))))
        ->toThrow(ValidationException::class);
});

it('recusa maquininha parada, de outra loja e parcela que a maquininha nao oferece', function () {
    $parada = maquininha(X::admin(), false);
    $daOutra = maquininha(X::admin(F::LOJA_B));
    $ativa = maquininha(X::admin());
    $atd = S::atendente();
    $erro = function (PaymentChoice $c) use ($atd): array {
        try {
            F::em(F::LOJA_A, fn () => app(RecordStoreSale::class)->handle($atd, 'accessory', 'Cabo', '1', '30,00', '', 'credit_card', pagamento: $c));
        } catch (ValidationException $e) {
            return array_keys($e->errors());
        }

        return [];
    };

    expect($erro(new PaymentChoice($parada->public_id, 1)))->toBe(['cardMachine'])
        ->and($erro(new PaymentChoice($daOutra->public_id, 1)))->toBe(['cardMachine'])
        ->and($erro(new PaymentChoice('nao-e-uuid', 1)))->toBe(['cardMachine'])
        ->and($erro(new PaymentChoice($ativa->public_id, 4)))->toBe(['installments']);
});

it('carrinho: detalhes no fechamento, sobre o total do carrinho', function () {
    $m = maquininha(X::admin());
    $a = K::item(X::admin(), 5, preco: '40,00');
    $b = K::item(X::admin(), 5, preco: '60,00');
    $linhas = [['item' => $a->public_id, 'quantity' => '1', 'price' => '40,00'], ['item' => $b->public_id, 'quantity' => '1', 'price' => '60,00']];
    $atd = S::atendente();
    $f = F::em(F::LOJA_A, fn () => app(CheckoutCart::class)->handle($atd, $linhas, 'credit_card', bin2hex(random_bytes(16)), escolha: new PaymentChoice($m->public_id, 3, 'customer')));

    expect(detalhes('store_checkouts', $f->id))->toMatchArray(['amount' => '100.00', 'card_installments' => 3, 'card_surcharge' => '5.37', 'card_fee' => '5.36']);
});

it('pagamento da OS no credito com o juros da loja: sem acrescimo, taxa sobre o valor', function () {
    $admin = X::admin();
    $m = maquininha($admin);
    $os = M::aprovada($admin);
    $p = F::em(F::LOJA_A, fn () => app(RecordPayment::class)->handle($admin, $os->id, 'credit_card', '200,00', M::chave(), new PaymentChoice($m->public_id, 2, 'store')));

    expect(detalhes('payments', $p->id))->toMatchArray(['amount' => '200.00', 'card_installments' => 2, 'card_fee_payer' => 'store', 'card_surcharge' => '0.00', 'card_fee' => '19.82']);
});

it('venda gravada nao muda: a trava de somente insercao cobre as colunas novas', function () {
    $m = maquininha(X::admin());
    $atd = S::atendente();
    $v = F::em(F::LOJA_A, fn () => app(RecordStoreSale::class)->handle($atd, 'accessory', 'Capinha', '1', '100,00', '', 'credit_card', pagamento: new PaymentChoice($m->public_id, 3)));

    expect(fn () => F::em(F::LOJA_A, fn () => DB::table('store_sales')->where('id', $v->id)->update(['card_fee' => '0.00'])))
        ->toThrow(QueryException::class);
});
