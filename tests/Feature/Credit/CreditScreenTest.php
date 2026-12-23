<?php

use App\Domain\Credit\Actions\MarkServiceOrderCredit;
use App\Domain\Credit\Actions\ReceiveDebtPayment;
use App\Domain\Credit\Actions\WriteOffDebt;
use App\Domain\Credit\Models\CustomerDebt;
use App\Domain\Customers\Models\Customer;
use App\Domain\Finance\Actions\RecordStoreSale;
use App\Domain\Finance\Card\PaymentChoice;
use App\Domain\Finance\Models\StoreSale;
use App\Domain\Identity\Models\User;
use App\Domain\Reports\CreditLedger;
use App\Domain\Reports\CreditReminder;
use App\Domain\ServiceOrders\Enums\ServiceOrderTransition as T;
use App\Livewire\Credit\Index;
use App\Livewire\Finance\Cart;
use App\Livewire\ServiceOrders\Delivery;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\FinanceFixture as M;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;
use Tests\Support\TransitionFixture as X;

// D-72: telas do fiado. Venda fiada pela tela, aba Fiado (pesquisa, receber, abater), entrega da OS no fiado e o aviso
// no painel aos 30 dias e de 15 em 15. O tecnico nao ve o fiado.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

/** @return array{0: Customer, 1: StoreSale, 2: User} */
function vendaFiada(string $nomeCliente, string $preco = '120,00', string $pago = '20,00'): array
{
    $atd = S::atendente();
    $cliente = C::criar(F::LOJA_A, $nomeCliente);
    $v = F::em(F::LOJA_A, fn () => app(RecordStoreSale::class)->handle($atd, 'accessory', 'Carregador', '1', $preco, '', 'pix', customer: $cliente->public_id,
        pagamento: new PaymentChoice(credit: true, paidNow: $pago)));

    return [$cliente, $v, $atd];
}

it('venda pela tela: marcar fiado pede o cliente, mostra quanto fica e quanto ele ja deve', function () {
    [$cliente] = vendaFiada('Fiado Tela '.bin2hex(random_bytes(2)));
    $atd = S::atendente();
    F::em(F::LOJA_A, function () use ($atd, $cliente): void {
        $this->actingAs($atd);
        Livewire::test(Cart::class)->set('description', 'Película')->set('unitPrice', '50,00')->call('addItem')->set('payCredit', true)
            ->assertSeeHtml('data-pagamento-fiado')->assertDontSee('@endif')->set('payPaidNow', '10,00')->assertSeeHtml('Fica no fiado: <strong>R$ 40,00</strong>')
            ->call('checkout')->assertHasErrors('customer')
            ->call('pickBuyer', $cliente->public_id)->assertSee('Este cliente já deve R$ 100,00 no fiado')
            ->call('checkout')->assertHasNoErrors()->assertSee('Ficou no fiado: R$ 40,00');
    });
});

it('aba Fiado: pesquisa pelo nome, recebe parte e o admin abate o resto; tecnico nao entra', function () {
    $nome = 'Pesquisa Fiado '.bin2hex(random_bytes(2));
    [, $v, $atd] = vendaFiada($nome);
    $id = F::em(F::LOJA_A, fn () => CustomerDebt::query()->where('store_sale_id', $v->id)->value('public_id'));
    $admin = X::admin();
    F::em(F::LOJA_A, function () use ($atd, $admin, $nome, $id): void {
        $this->actingAs($atd);
        Livewire::test(Index::class)->set('search', $nome)->assertSee($nome)->assertSee('R$ 100,00')->assertDontSee('Abater')
            ->set('search', 'nome que nao existe zz')->assertSee('Ninguém com esse nome está devendo.')
            ->set('search', $nome)->call('startReceive', $id)->set('amount', '30,00')->set('method', 'cash')->call('receive')
            ->assertHasNoErrors()->assertSee('Recebido R$ 30,00.')->assertSee('R$ 70,00');
        $this->actingAs($admin);
        Livewire::test(Index::class)->set('search', $nome)->call('startWriteOff', $id)->set('writeoffAmount', '70,00')
            ->set('writeoffReason', 'Desconto combinado')->call('writeOff')->assertHasNoErrors()->assertDontSee($nome);
    });
    C::como(X::tecnico());
    $this->get(route('fiado.index'))->assertForbidden();
});

it('OS entregue no fiado: guarda so a data combinada e aparece na aba com o saldo da OS', function () {
    $admin = X::admin();
    $os = X::agir($admin, M::aprovada($admin), T::CompleteService);
    $data = now('America/Fortaleza')->addDays(5)->format('Y-m-d');
    F::em(F::LOJA_A, function () use ($admin, $os, $data): void {
        $this->actingAs($admin);
        Livewire::test(Delivery::class, ['orderId' => $os->id])->set('receive', 'later')->set('deliveredToName', 'Maria da Silva')->set('credit', true)
            ->set('creditDueOn', $data)->call('deliver')->assertHasNoErrors();
    });
    $termo = F::em(F::LOJA_A, fn () => DB::table('service_order_credit_terms')->where('service_order_id', $os->id)->first());
    $item = collect(F::em(F::LOJA_A, fn () => app(CreditLedger::class)->open()))->firstWhere('orderId', $os->public_id);

    expect($termo->due_on)->toBe($data)->and($item)->not->toBeNull()->and($item['balance']->toDecimalString())->toBe('550.00')
        ->and($item['what'])->toContain('OS ');
    $atd = S::atendente();
    $naoEntregue = M::aprovada($admin);
    expect(fn () => F::em(F::LOJA_A, fn () => app(MarkServiceOrderCredit::class)->handle($atd, $naoEntregue->id, '')))
        ->toThrow(ValidationException::class);
});

it('aviso no painel: aos 30 dias para o admin, o x fecha ate os 45 dias, e volta', function () {
    $nome = 'Aviso Fiado '.bin2hex(random_bytes(2));
    Carbon::setTestNow(now()->subDays(31));
    [$cliente] = vendaFiada($nome);
    Carbon::setTestNow();
    $admin = X::admin();
    $aviso = fn () => collect(F::em(F::LOJA_A, fn () => CreditReminder::for($admin)))->firstWhere('customerId', $cliente->public_id);

    $atd = S::atendente();
    expect($aviso())->not->toBeNull()->and($aviso()['days'])->toBe(31)
        ->and(F::em(F::LOJA_A, fn () => CreditReminder::for($atd)))->toBe([]);
    C::como($admin);
    $this->get(route('painel'))->assertSee('Fiado sem pagamento há 30 dias ou mais')->assertSee($nome)
        ->assertSee(route('fiado.index', ['cliente' => $cliente->public_id]), false);
    $this->post(route('painel.fiado.fechar'), ['key' => $aviso()['key']])->assertRedirect(route('painel'));
    expect($aviso())->toBeNull();

    Carbon::setTestNow(now()->addDays(15));
    expect($aviso())->not->toBeNull();
    Carbon::setTestNow();
});

it('historico: pagos aparecem so em Pagos e Todos; o periodo filtra pela data em que o fiado abriu', function () {
    $nome = 'Historico Fiado '.bin2hex(random_bytes(2));
    [, $v, $atd] = vendaFiada($nome);
    $id = F::em(F::LOJA_A, fn () => CustomerDebt::query()->where('store_sale_id', $v->id)->value('public_id'));
    F::em(F::LOJA_A, fn () => app(ReceiveDebtPayment::class)->handle($atd, $id, 'pix', '100,00', bin2hex(random_bytes(16))));
    $hoje = now('America/Fortaleza')->format('Y-m-d');
    $ontem = now('America/Fortaleza')->subDay()->format('Y-m-d');
    F::em(F::LOJA_A, function () use ($atd, $nome, $hoje, $ontem): void {
        $this->actingAs($atd);
        Livewire::test(Index::class)->set('search', $nome)->assertDontSee($nome)
            ->set('status', 'pagos')->assertSee($nome)->assertSeeHtml('data-fiado-pago')->assertDontSee('Receber')
            ->set('status', 'todos')->set('from', $hoje)->set('to', $hoje)->assertSee($nome)
            ->set('from', $ontem)->set('to', $ontem)->assertDontSee($nome);
    });
});

it('historico do fiado: compra com valor e data, cada pagamento com a forma, o abatimento com o motivo e a quitacao', function () {
    $nome = 'Linha Fiado '.bin2hex(random_bytes(2));
    [, $v, $atd] = vendaFiada($nome, '120,00', '20,00');
    $id = F::em(F::LOJA_A, fn () => CustomerDebt::query()->where('store_sale_id', $v->id)->value('public_id'));
    F::em(F::LOJA_A, fn () => app(ReceiveDebtPayment::class)->handle($atd, $id, 'cash', '60,00', bin2hex(random_bytes(16))));
    $admin = X::admin();
    F::em(F::LOJA_A, fn () => app(WriteOffDebt::class)->handle($admin, $id, '40,00', 'Desconto de cliente antigo'));
    $hoje = now('America/Fortaleza')->format('d/m/Y');
    F::em(F::LOJA_A, function () use ($atd, $nome, $hoje): void {
        $this->actingAs($atd);
        Livewire::test(Index::class)->set('search', $nome)->set('status', 'pagos')
            ->assertSee('Ver histórico')->assertSee('Compra: 1 × Carregador · total R$ 120,00, pago na hora R$ 20,00, no fiado R$ 100,00')
            ->assertSee('Pagamento (Dinheiro)')->assertSee('R$ 60,00')->assertSee('Abatido: Desconto de cliente antigo')->assertSee('R$ 40,00')
            ->assertSee('Fiado quitado')->assertSee($hoje)->assertSeeHtml('data-evento="quitado"');
    });
});
