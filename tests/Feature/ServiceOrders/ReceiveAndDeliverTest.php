<?php

use App\Domain\Finance\Models\Payment;
use App\Domain\Finance\OrderBalanceCalculator;
use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\Quotes\Actions\ApproveQuote;
use App\Domain\Quotes\Enums\ApprovalPart;
use App\Domain\Quotes\Enums\QuoteDecisionChannel;
use App\Domain\ServiceOrders\Actions\ReceiveAndDeliver;
use App\Domain\ServiceOrders\Data\DeliveryPayment;
use App\Domain\ServiceOrders\Enums\ServiceOrderStatus as St;
use App\Domain\ServiceOrders\Enums\ServiceOrderTransition as T;
use App\Domain\ServiceOrders\Exceptions\StaleServiceOrderException;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Livewire\Finance\Payments;
use App\Livewire\ServiceOrders\Delivery;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\QuoteFixture as Q;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;
use Tests\Support\TransitionFixture as X;

// D-105: receber e entregar no mesmo quadro. Pagamento e entrega ficam gravados juntos ou nenhum dos dois.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

/** OS consertada com orcamento de 550,00 aprovado, pronta para retirada. */
function osParaReceberEEntregar(User $admin): ServiceOrder
{
    $os = Q::osEmDiagnostico(F::LOJA_A);
    $v = Q::enviar($admin, Q::rascunho($admin, $os));
    $versao = Q::versaoDaOs($v);
    F::em(F::LOJA_A, fn () => app(ApproveQuote::class)->handle($admin, $v->id, QuoteDecisionChannel::InPerson, 'Maria da Silva', ApprovalPart::Available, $versao));

    return X::agir($admin, X::recarregar($os), T::CompleteService);
}

function pagamentosDaOs(ServiceOrder $os): int
{
    return F::em(F::LOJA_A, fn (): int => Payment::query()->where('service_order_id', $os->id)->count());
}

it('a tela ja vem com o nome do cliente e o que falta receber; sem escolher a forma nada e gravado', function () {
    $os = osParaReceberEEntregar(X::admin());
    $atd = S::atendente();

    F::em(F::LOJA_A, function () use ($atd, $os): void {
        $this->actingAs($atd);
        $cliente = ServiceOrder::query()->findOrFail($os->id)->customer->name;
        Livewire::test(Delivery::class, ['orderId' => $os->id])
            ->assertSet('deliveredToName', $cliente)->assertSet('amount', '550,00')->assertSet('method', '')
            ->call('deliver')->assertHasErrors(['method']);
    });
    expect(X::recarregar($os)->status)->toBe(St::ReadyForPickup)->and(pagamentosDaOs($os))->toBe(0);
});

it('apagar o valor nao entrega sem receber: pede o valor', function () {
    $os = osParaReceberEEntregar(X::admin());
    $atd = S::atendente();

    F::em(F::LOJA_A, function () use ($atd, $os): void {
        $this->actingAs($atd);
        Livewire::test(Delivery::class, ['orderId' => $os->id])->set('method', 'pix')->set('amount', '')->call('deliver')->assertHasErrors(['amount']);
    });
    expect(X::recarregar($os)->status)->toBe(St::ReadyForPickup)->and(pagamentosDaOs($os))->toBe(0);
});

it('recebe tudo e entrega em um toque', function () {
    $os = osParaReceberEEntregar(X::admin());
    $atd = S::atendente();

    F::em(F::LOJA_A, function () use ($atd, $os): void {
        $this->actingAs($atd);
        Livewire::test(Delivery::class, ['orderId' => $os->id])->set('method', 'pix')->call('deliver')->assertHasNoErrors()->assertRedirect();
        $entregue = ServiceOrder::query()->findOrFail($os->id);
        expect($entregue->status)->toBe(St::Delivered)
            ->and(OrderBalanceCalculator::for($entregue)->receivable?->isZero())->toBeTrue()
            ->and(OrderBalanceCalculator::for($entregue)->received->toDecimalString())->toBe('550.00');
    });
});

it('recebe uma parte, entrega e deixa o resto no fiado', function () {
    $os = osParaReceberEEntregar(X::admin());
    $atd = S::atendente();

    F::em(F::LOJA_A, function () use ($atd, $os): void {
        $this->actingAs($atd);
        Livewire::test(Delivery::class, ['orderId' => $os->id])->set('method', 'cash')->set('amount', '200,00')->set('credit', true)
            ->call('deliver')->assertHasNoErrors();
        expect(OrderBalanceCalculator::for(ServiceOrder::query()->findOrFail($os->id))->receivable?->toDecimalString())->toBe('350.00')
            ->and(DB::table('service_order_credit_terms')->where('service_order_id', $os->id)->count())->toBe(1);
    });
});

it('entrega sem receber so quando a pessoa escolhe', function () {
    $os = osParaReceberEEntregar(X::admin());
    $atd = S::atendente();

    F::em(F::LOJA_A, function () use ($atd, $os): void {
        $this->actingAs($atd);
        Livewire::test(Delivery::class, ['orderId' => $os->id])->set('receive', 'later')->call('deliver')->assertHasNoErrors();
    });
    expect(X::recarregar($os)->status)->toBe(St::Delivered)->and(pagamentosDaOs($os))->toBe(0);
});

it('critico: se a entrega falha, o pagamento tambem nao fica gravado', function () {
    $os = osParaReceberEEntregar(X::admin());
    $atd = S::atendente();
    $versao = X::recarregar($os)->version;
    $pagar = fn (): DeliveryPayment => new DeliveryPayment('pix', '550,00', bin2hex(random_bytes(16)));

    expect(fn () => F::em(F::LOJA_A, fn () => app(ReceiveAndDeliver::class)->handle($atd, $os->id, 'Maria', $versao - 1, bin2hex(random_bytes(16)), $pagar(), null)))
        ->toThrow(StaleServiceOrderException::class);
    expect(pagamentosDaOs($os))->toBe(0)->and(X::recarregar($os)->status)->toBe(St::ReadyForPickup);

    // Data de fiado invalida tambem desfaz pagamento e entrega.
    expect(fn () => F::em(F::LOJA_A, fn () => app(ReceiveAndDeliver::class)->handle($atd, $os->id, 'Maria', $versao, bin2hex(random_bytes(16)), new DeliveryPayment('pix', '100,00', bin2hex(random_bytes(16))), 'nao-e-data')))
        ->toThrow(Exception::class);
    expect(pagamentosDaOs($os))->toBe(0)->and(X::recarregar($os)->status)->toBe(St::ReadyForPickup);
});

it('critico: repetir com as mesmas chaves nao cobra nem entrega duas vezes', function () {
    $os = osParaReceberEEntregar(X::admin());
    $atd = S::atendente();
    $versao = X::recarregar($os)->version;
    [$chave, $chavePagamento] = [bin2hex(random_bytes(16)), bin2hex(random_bytes(16))];
    $agir = fn () => F::em(F::LOJA_A, fn () => app(ReceiveAndDeliver::class)->handle($atd, $os->id, 'Maria', $versao, $chave, new DeliveryPayment('pix', '550,00', $chavePagamento), null));

    $agir();
    $agir();
    expect(pagamentosDaOs($os))->toBe(1)->and(X::recarregar($os)->status)->toBe(St::Delivered);
});

it('critico: tecnico nao recebe nem entrega; quem nao registra pagamento nao ve nem grava valor', function () {
    $admin = X::admin();
    $os = osParaReceberEEntregar($admin);
    $versao = X::recarregar($os)->version;
    $tecId = X::recarregar($os)->assigned_technician_id;
    $tec = F::em(F::LOJA_A, fn () => User::query()->findOrFail($tecId));
    expect(F::em(F::LOJA_A, fn (): bool => $tec->hasPermission(Permission::PaymentRecord)))->toBeFalse();

    expect(fn () => F::em(F::LOJA_A, fn () => app(ReceiveAndDeliver::class)->handle($tec, $os->id, 'Maria', $versao, bin2hex(random_bytes(16)), new DeliveryPayment('pix', '550,00', bin2hex(random_bytes(16))), null)))
        ->toThrow(AuthorizationException::class);
    expect(pagamentosDaOs($os))->toBe(0);

    F::em(F::LOJA_A, function () use ($admin, $os): void {
        $this->actingAs($admin);
        // Mesma pessoa, mas sem poder registrar pagamento nesta OS: a entrega segue e o valor nao aparece.
        Gate::before(fn ($u, string $acao, array $args = []) => $acao === 'create' && ($args[0] ?? null) === Payment::class ? false : null);
        Livewire::test(Delivery::class, ['orderId' => $os->id])->assertSet('amount', '')->assertDontSeeHtml('data-entrega-receber')
            ->call('deliver')->assertHasNoErrors();
    });
    expect(X::recarregar($os)->status)->toBe(St::Delivered)->and(pagamentosDaOs($os))->toBe(0);
});

it('OS sem conserto entrega sem campos de pagamento', function () {
    $admin = X::admin();
    $os = Q::osEmDiagnostico(F::LOJA_A);
    X::agir($admin, X::recarregar($os), T::ReturnUnrepaired, 'Sem peça no mercado');

    F::em(F::LOJA_A, function () use ($admin, $os): void {
        $this->actingAs($admin);
        Livewire::test(Delivery::class, ['orderId' => $os->id])->assertDontSeeHtml('data-entrega-receber')->call('deliver')->assertHasNoErrors();
    });
    expect(X::recarregar($os)->status)->toBe(St::Delivered);
});

it('bloco de pagamentos: valor sugerido e o saldo; depois de receber, sugere o resto com a forma em branco', function () {
    $admin = X::admin();
    $os = osParaReceberEEntregar($admin);

    F::em(F::LOJA_A, function () use ($admin, $os): void {
        $this->actingAs($admin);
        Livewire::test(Payments::class, ['orderId' => $os->id])->assertSet('amount', '550,00')->assertSee('Receber sem entregar agora')
            ->set('method', 'pix')->set('amount', '200,00')->call('record')->assertHasNoErrors()
            ->assertSet('amount', '350,00')->assertSet('method', '')->assertDispatched('payment-changed')
            ->call('record')->assertHasErrors(['method']);
        Livewire::test(Delivery::class, ['orderId' => $os->id])->assertSet('amount', '350,00');
    });
    expect(pagamentosDaOs($os))->toBe(1);
});
