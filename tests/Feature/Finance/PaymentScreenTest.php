<?php

use App\Domain\Finance\Models\FinancialAdjustment;
use App\Domain\Finance\Models\Payment;
use App\Domain\Identity\Models\User;
use App\Livewire\Finance\Adjustments;
use App\Livewire\Finance\Payments;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\FinanceFixture as M;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;
use Tests\Support\TransitionFixture as X;

// Lote 3.2 (tela): blocos de pagamentos e ajustes no detalhe da OS; saldo do servidor; visibilidade por papel (G2-10).
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

it('atendente registra pagamento pela tela e ve recebido e a receber calculados no servidor', function () {
    $os = M::entregue(X::admin());
    $atd = S::atendente();

    F::em(F::LOJA_A, function () use ($atd, $os): void {
        $this->actingAs($atd);
        $tela = Livewire::test(Payments::class, ['orderId' => $os->id])->assertSee('Pode receber até R$ 550,00')->assertDontSee('Estornar');
        $tela->set('method', 'pix')->set('amount', '200,00')->call('record')->assertHasNoErrors()->assertSee('Pagamento registrado.')
            ->assertSeeHtml('<dd data-received>R$ 200,00</dd>')->assertSeeHtml('<dd data-receivable>R$ 350,00</dd>');
        $tela->set('method', 'pix')->set('amount', '350,01')->call('record')->assertHasErrors(['amount']);
        $tela->set('method', '')->set('amount', '')->call('record')->assertHasErrors(['method', 'amount']);
        expect(fn () => $tela->set('requestKey', 'outra'))->toThrow(CannotUpdateLockedPropertyException::class);
    });
    expect(F::em(F::LOJA_A, fn () => Payment::query()->where('service_order_id', $os->id)->count()))->toBe(1);
});

it('administrador estorna pela tela com motivo; sem senha recente vai para a confirmacao', function () {
    $admin = X::admin();
    $os = M::entregue($admin);
    $p = M::pagar($admin, $os, '300,00');

    F::em(F::LOJA_A, function () use ($admin, $os, $p): void {
        $this->actingAs($admin);
        Livewire::test(Payments::class, ['orderId' => $os->id])->call('startRefund', $p->id)
            ->set('refundAmount', '100,00')->set('refundReason', 'Cobrança em duplicidade')->call('refund')
            ->assertHasNoErrors()->assertSee('Estorno registrado.')->assertSee('Motivo: Cobrança em duplicidade')->assertSeeHtml('<dd data-received>R$ 200,00</dd>');
    });
    R::senhaVencida();
    F::em(F::LOJA_A, function () use ($admin, $os, $p): void {
        $this->actingAs($admin);
        Livewire::test(Payments::class, ['orderId' => $os->id])->call('startRefund', $p->id)
            ->set('refundAmount', '10,00')->set('refundReason', 'Cobrança em duplicidade')->call('refund')->assertRedirect(route('password.confirm'));
    });
    expect(F::em(F::LOJA_A, fn () => Payment::query()->where('refund_of_payment_id', $p->id)->count()))->toBe(1);
});

it('administrador registra ajuste pela tela; atendente nao recebe o bloco de ajustes', function () {
    $admin = X::admin();
    $os = M::entregue($admin);

    F::em(F::LOJA_A, function () use ($admin, $os): void {
        $this->actingAs($admin);
        Livewire::test(Adjustments::class, ['orderId' => $os->id])->set('adjustmentDirection', 'discount')->set('adjustmentAmount', '50,00')
            ->set('adjustmentReason', 'Cortesia da loja')->call('save')->assertHasNoErrors()->assertRedirect(route('ordens.show', ['order' => $os->public_id]));
    });
    expect(F::em(F::LOJA_A, fn () => FinancialAdjustment::query()->where('service_order_id', $os->id)->first()?->amount->toDecimalString()))->toBe('-50.00')
        ->and(M::saldo($os)->charged?->toDecimalString())->toBe('500.00');

    $atd = S::atendente();
    F::em(F::LOJA_A, function () use ($atd, $os): void {
        $this->actingAs($atd);
        Livewire::test(Adjustments::class, ['orderId' => $os->id])->assertForbidden();
    });
});

it('pagamento de outra OS nao e estornado pela tela desta OS (404)', function () {
    $admin = X::admin();
    $os = M::entregue($admin);
    $outra = M::entregue($admin);
    $p = M::pagar($admin, $outra, '100,00');

    F::em(F::LOJA_A, function () use ($admin, $os, $p): void {
        $this->actingAs($admin);
        Livewire::test(Payments::class, ['orderId' => $os->id])->call('startRefund', $p->id)->assertNotFound();
    });
});

it('G2-10: tecnico nao ve pagamentos nem ajustes; atendente ve pagamentos sem ajustes; administrador ve os dois', function () {
    $admin = X::admin();
    $os = M::entregue($admin);
    M::pagar($admin, $os, '123,45');
    M::ajustar($admin, $os, 'surcharge', '10,00', 'Película extra');
    $tecId = $os->assigned_technician_id;
    $tec = F::em(F::LOJA_A, fn () => User::query()->findOrFail($tecId));
    $url = '/ordens/'.$os->public_id;

    C::como($tec);
    expect($this->get($url)->assertOk()->getContent())->not->toContain('Pagamentos')->not->toContain('123,45')->not->toContain('R$')->not->toContain('Ajustes de cobrança');
    C::como(S::atendente());
    expect($this->get($url)->assertOk()->getContent())->toContain('Pagamentos')->toContain('R$ 123,45')->not->toContain('Ajustes de cobrança');
    C::como($admin);
    expect($this->get($url)->assertOk()->getContent())->toContain('Pagamentos')->toContain('Ajustes de cobrança')->toContain('Película extra');

    F::em(F::LOJA_A, function () use ($tec, $os): void {
        $this->actingAs($tec);
        Livewire::test(Payments::class, ['orderId' => $os->id])->assertForbidden();
    });
});
