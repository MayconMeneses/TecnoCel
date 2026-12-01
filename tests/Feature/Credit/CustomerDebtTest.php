<?php

use App\Domain\Credit\Actions\ReceiveDebtPayment;
use App\Domain\Credit\Actions\WriteOffDebt;
use App\Domain\Credit\Models\CustomerDebt;
use App\Domain\Customers\Actions\DeleteCustomer;
use App\Domain\Finance\Actions\CheckoutCart;
use App\Domain\Finance\Actions\RecordStoreSale;
use App\Domain\Finance\Actions\VoidStoreEntry;
use App\Domain\Finance\Card\Actions\SaveCardMachine;
use App\Domain\Finance\Card\PaymentChoice;
use App\Domain\Finance\Models\StoreSale;
use App\Domain\Reports\Period;
use App\Domain\Reports\StoreReport;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;
use Tests\Support\StockFixture as K;
use Tests\Support\TransitionFixture as X;

// D-72: fiado na venda e no carrinho. A venda fica com o preco; a parte fiada abre a divida do cliente; o bloco de
// pagamento vale so para o pago agora; receber nao passa do saldo e fecha quando zera; abater so o admin com senha.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

function fiado(string $pago = '', string $data = ''): PaymentChoice
{
    return new PaymentChoice(credit: true, paidNow: $pago, dueOn: $data);
}

function chaveFiado(): string
{
    return bin2hex(random_bytes(16));
}

/** @return list<string> */
function errosDe(callable $f): array
{
    try {
        $f();
    } catch (ValidationException $e) {
        return array_keys($e->errors());
    }

    return [];
}

it('venda fiada em parte: o preco fica na venda, a parte fiada abre a divida do cliente', function () {
    $atd = S::atendente();
    $cliente = C::criar(F::LOJA_A);
    $hoje = now('America/Fortaleza')->addDays(10)->format('Y-m-d');
    $v = F::em(F::LOJA_A, fn () => app(RecordStoreSale::class)->handle($atd, 'accessory', 'Fone', '1', '300,00', '', 'pix', customer: $cliente->public_id, pagamento: fiado('100,00', $hoje)));
    $divida = F::em(F::LOJA_A, fn () => CustomerDebt::query()->where('store_sale_id', $v->id)->first());

    expect($v->amount->toDecimalString())->toBe('300.00')->and($v->credit_amount->toDecimalString())->toBe('200.00')->and($v->method->value)->toBe('pix')
        ->and($divida->customer_id)->toBe($cliente->id)->and($divida->amount->toDecimalString())->toBe('200.00')
        ->and($divida->due_on->format('Y-m-d'))->toBe($hoje)->and($divida->description)->toBe('1 × Fone');
});

it('tudo fiado fica sem forma de pagamento; sem cliente, pago maior que o total e data no passado sao recusados', function () {
    $atd = S::atendente();
    $cliente = C::criar(F::LOJA_A);
    $v = F::em(F::LOJA_A, fn () => app(RecordStoreSale::class)->handle($atd, 'accessory', 'Capa', '2', '25,00', '', 'pix', customer: $cliente->public_id, pagamento: fiado()));
    expect($v->method)->toBeNull()->and($v->credit_amount->toDecimalString())->toBe('50.00');

    $vender = fn (PaymentChoice $c, string $cli = '') => F::em(F::LOJA_A, fn () => app(RecordStoreSale::class)->handle($atd, 'accessory', 'Capa', '1', '50,00', '', 'pix', customer: $cli, pagamento: $c));
    expect(errosDe(fn () => $vender(fiado())))->toContain('customer')
        ->and(errosDe(fn () => $vender(fiado('50,00'), $cliente->public_id)))->toContain('paidNow')
        ->and(errosDe(fn () => $vender(fiado('', '2020-01-01'), $cliente->public_id)))->toContain('dueOn');
});

it('o cartao vale so para o pago agora: acrescimo calculado sobre a parte paga', function () {
    $admin = X::admin();
    $taxas = [1 => '4,98', 2 => '9,91', 3 => '5,09'] + array_fill(4, 9, '');
    $maq = F::em(F::LOJA_A, fn () => app(SaveCardMachine::class)->handle($admin, null, 'Fiado '.bin2hex(random_bytes(3)), 'Ton', 'T2', '1,99', $taxas, true));
    $cliente = C::criar(F::LOJA_A);
    $atd = S::atendente();
    $v = F::em(F::LOJA_A, fn () => app(RecordStoreSale::class)->handle($atd, 'accessory', 'Tela', '1', '300,00', '', 'credit_card', customer: $cliente->public_id,
        pagamento: new PaymentChoice($maq->public_id, 3, 'customer', credit: true, paidNow: '100,00')));

    expect($v->card_surcharge->toDecimalString())->toBe('5.37')->and($v->credit_amount->toDecimalString())->toBe('200.00');
});

it('carrinho fiado: a parte fiada e repartida nas linhas e a divida fica no fechamento', function () {
    $admin = X::admin();
    $a = K::item($admin, 5, preco: '40,00');
    $b = K::item($admin, 5, preco: '60,00');
    $cliente = C::criar(F::LOJA_A);
    $atd = S::atendente();
    $linhas = [['item' => $a->public_id, 'quantity' => '1', 'price' => '40,00'], ['item' => $b->public_id, 'quantity' => '1', 'price' => '60,00']];
    $f = F::em(F::LOJA_A, fn () => app(CheckoutCart::class)->handle($atd, $linhas, 'pix', chaveFiado(), $cliente->public_id, fiado()));
    $vendas = F::em(F::LOJA_A, fn () => StoreSale::query()->where('checkout_id', $f->id)->get());
    $divida = F::em(F::LOJA_A, fn () => CustomerDebt::query()->where('checkout_id', $f->id)->first());

    expect($f->method)->toBeNull()->and($f->credit_amount->toDecimalString())->toBe('100.00')
        ->and($vendas->every(fn (StoreSale $s): bool => $s->method === null && $s->credit_amount->equals($s->amount)))->toBeTrue()
        ->and($divida->amount->toDecimalString())->toBe('100.00')->and($divida->description)->toContain('1 × ');
});

it('receber: parte, depois o resto fecha; passar do saldo, chave repetida e tecnico', function () {
    $atd = S::atendente();
    $cliente = C::criar(F::LOJA_A);
    $v = F::em(F::LOJA_A, fn () => app(RecordStoreSale::class)->handle($atd, 'accessory', 'Fone', '1', '300,00', '', 'pix', customer: $cliente->public_id, pagamento: fiado('100,00')));
    $id = F::em(F::LOJA_A, fn () => CustomerDebt::query()->where('store_sale_id', $v->id)->value('public_id'));
    $receber = fn (string $valor, string $chave, $ator = null) => F::em(F::LOJA_A, fn () => app(ReceiveDebtPayment::class)->handle($ator ?? $atd, $id, 'cash', $valor, $chave));

    $chave = chaveFiado();
    $receber('50,00', $chave);
    $receber('50,00', $chave);   // duplo clique
    expect(F::em(F::LOJA_A, fn () => CustomerDebt::query()->where('public_id', $id)->first()->balance()->toDecimalString()))->toBe('150.00')
        ->and(errosDe(fn () => $receber('150,01', chaveFiado())))->toContain('amount');
    $receber('150,00', chaveFiado());
    expect(F::em(F::LOJA_A, fn () => CustomerDebt::query()->where('public_id', $id)->value('closed_reason')))->toBe('quitado');

    $tec = X::tecnico();
    expect(fn () => $receber('1,00', chaveFiado(), $tec))->toThrow(AuthorizationException::class);
});

it('abater: so o admin, com motivo; zera e fecha; o atendente nao abate', function () {
    $atd = S::atendente();
    $cliente = C::criar(F::LOJA_A);
    $v = F::em(F::LOJA_A, fn () => app(RecordStoreSale::class)->handle($atd, 'accessory', 'Fone', '1', '80,00', '', 'pix', customer: $cliente->public_id, pagamento: fiado()));
    $id = F::em(F::LOJA_A, fn () => CustomerDebt::query()->where('store_sale_id', $v->id)->value('public_id'));

    expect(fn () => F::em(F::LOJA_A, fn () => app(WriteOffDebt::class)->handle($atd, $id, '80,00', 'Cliente fiel, perdoado')))->toThrow(AuthorizationException::class);
    $admin = X::admin();
    expect(errosDe(fn () => F::em(F::LOJA_A, fn () => app(WriteOffDebt::class)->handle($admin, $id, '80,00', 'x'))))->toContain('writeoffReason');
    F::em(F::LOJA_A, fn () => app(WriteOffDebt::class)->handle($admin, $id, '80,00', 'Cliente fiel, perdoado'));
    expect(F::em(F::LOJA_A, fn () => CustomerDebt::query()->where('public_id', $id)->value('closed_at')))->not->toBeNull();
});

it('anular: venda fiada sem pagamento fecha a divida; com pagamento ou linha de carrinho fiado e recusada', function () {
    $admin = X::admin();
    $atd = S::atendente();
    $cliente = C::criar(F::LOJA_A);
    $vender = fn () => F::em(F::LOJA_A, fn () => app(RecordStoreSale::class)->handle($atd, 'accessory', 'Fone', '1', '90,00', '', 'pix', customer: $cliente->public_id, pagamento: fiado()));
    $anular = fn (int $vendaId) => F::em(F::LOJA_A, fn () => app(VoidStoreEntry::class)->handle($admin, StoreSale::class, $vendaId, 'Lançada errado'));

    $livre = $vender();
    $anular($livre->id);
    expect(F::em(F::LOJA_A, fn () => CustomerDebt::query()->where('store_sale_id', $livre->id)->value('closed_reason')))->toBe('venda_anulada');

    $paga = $vender();
    $id = F::em(F::LOJA_A, fn () => CustomerDebt::query()->where('store_sale_id', $paga->id)->value('public_id'));
    F::em(F::LOJA_A, fn () => app(ReceiveDebtPayment::class)->handle($atd, $id, 'pix', '10,00', chaveFiado()));
    expect(errosDe(fn () => $anular($paga->id)))->toContain('voidReason');

    $item = K::item($admin, 2, preco: '30,00');
    $f = F::em(F::LOJA_A, fn () => app(CheckoutCart::class)->handle($atd, [['item' => $item->public_id, 'quantity' => '1', 'price' => '30,00']], 'pix', chaveFiado(), $cliente->public_id, fiado()));
    $linha = F::em(F::LOJA_A, fn () => StoreSale::query()->where('checkout_id', $f->id)->value('id'));
    expect(errosDe(fn () => $anular($linha)))->toContain('voidReason');
});

it('o fiado de uma loja nao aparece na outra (RLS)', function () {
    $atd = S::atendente();
    $cliente = C::criar(F::LOJA_A);
    $v = F::em(F::LOJA_A, fn () => app(RecordStoreSale::class)->handle($atd, 'accessory', 'Fone', '1', '40,00', '', 'pix', customer: $cliente->public_id, pagamento: fiado()));

    expect(F::em(F::LOJA_B, fn () => DB::table('customer_debts')->where('store_sale_id', $v->id)->count()))->toBe(0);
});

it('faturamento (D-04): a venda conta so o pago na hora; o fiado conta quando recebido; o aberto fica fora', function () {
    $atd = S::atendente();
    $cliente = C::criar(F::LOJA_A);
    $agora = now('America/Fortaleza');
    $mes = fn () => F::em(F::LOJA_A, fn () => StoreReport::build(Period::month($agora->year, $agora->month)));
    $antes = $mes();

    $v = F::em(F::LOJA_A, fn () => app(RecordStoreSale::class)->handle($atd, 'accessory', 'Fone', '1', '300,00', '', 'pix', customer: $cliente->public_id, pagamento: fiado('100,00')));
    $id = F::em(F::LOJA_A, fn () => CustomerDebt::query()->where('store_sale_id', $v->id)->value('public_id'));
    F::em(F::LOJA_A, fn () => app(ReceiveDebtPayment::class)->handle($atd, $id, 'cash', '50,00', chaveFiado()));
    $depois = $mes();
    $delta = fn (string $campo) => match ($campo) {
        'sales' => $depois->operations->sales->subtract($antes->operations->sales),
        'received' => $depois->operations->creditReceived->subtract($antes->operations->creditReceived),
        'open' => $depois->creditOpen->subtract($antes->creditOpen),
        default => $depois->operations->totalRevenue->subtract($antes->operations->totalRevenue),
    };

    expect($delta('sales')->toDecimalString())->toBe('100.00')->and($delta('received')->toDecimalString())->toBe('50.00')
        ->and($delta('open')->toDecimalString())->toBe('150.00')->and($delta('total')->toDecimalString())->toBe('150.00');
});

it('cliente com fiado em aberto nao pode ser excluido; quitado, fica anonimizado com o historico', function () {
    $atd = S::atendente();
    $admin = X::admin();
    $cliente = C::criar(F::LOJA_A);
    $v = F::em(F::LOJA_A, fn () => app(RecordStoreSale::class)->handle($atd, 'accessory', 'Fone', '1', '40,00', '', 'pix', customer: $cliente->public_id, pagamento: fiado()));
    $excluir = fn () => F::em(F::LOJA_A, fn () => app(DeleteCustomer::class)->handle($admin, $cliente->id, 'Pediu a exclusão'));

    expect(errosDe($excluir))->toContain('deleteReason');
    $id = F::em(F::LOJA_A, fn () => CustomerDebt::query()->where('store_sale_id', $v->id)->value('public_id'));
    F::em(F::LOJA_A, fn () => app(ReceiveDebtPayment::class)->handle($atd, $id, 'pix', '40,00', chaveFiado()));
    expect($excluir())->toBe('anonymized');
});
