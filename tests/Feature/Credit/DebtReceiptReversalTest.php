<?php

use App\Domain\Audit\Models\SecurityEvent;
use App\Domain\Credit\Actions\ReceiveDebtPayment;
use App\Domain\Credit\Actions\ReverseDebtReceipt;
use App\Domain\Credit\Actions\WriteOffDebt;
use App\Domain\Credit\Models\CustomerDebt;
use App\Domain\Credit\Models\CustomerDebtReceipt;
use App\Domain\Finance\Actions\RaiseMoneyAlerts;
use App\Domain\Finance\Actions\RecordStoreSale;
use App\Domain\Finance\Actions\VoidStoreEntry;
use App\Domain\Finance\Card\PaymentChoice;
use App\Domain\Finance\Models\StoreSale;
use App\Domain\Identity\RecentPasswordRequiredException;
use App\Domain\Reports\CreditLedger;
use App\Domain\Reports\Period;
use App\Domain\Reports\StoreReport;
use App\Livewire\Audit\Index as Auditoria;
use App\Livewire\Credit\Index;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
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

// D-78 (auditoria de 2026-12-10, item 10): estorno de recebimento de fiado e o fiado na tela Auditoria.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

/** @return array{0: StoreSale, 1: string, 2: string} venda, public_id da divida e nome do cliente */
function dividaDe(string $valor = '100,00'): array
{
    $nome = 'Estorno '.bin2hex(random_bytes(4));
    $cliente = C::criar(F::LOJA_A, $nome);
    $atd = S::atendente();
    $v = F::em(F::LOJA_A, fn () => app(RecordStoreSale::class)->handle($atd, 'accessory', 'Fone', '1', $valor, '', 'pix', customer: $cliente->public_id, pagamento: new PaymentChoice(credit: true)));

    return [$v, (string) F::em(F::LOJA_A, fn () => CustomerDebt::query()->where('store_sale_id', $v->id)->value('public_id')), $nome];
}

function receberDivida(string $id, string $valor): CustomerDebtReceipt
{
    $atd = S::atendente();

    return F::em(F::LOJA_A, fn () => app(ReceiveDebtPayment::class)->handle($atd, $id, 'cash', $valor, M::chave()));
}

function estornarFiado(mixed $ator, string $recebimento, string $motivo = 'Valor lançado errado'): mixed
{
    return F::em(F::LOJA_A, fn () => app(ReverseDebtReceipt::class)->handle($ator, $recebimento, $motivo));
}

function dividaAtual(string $id): CustomerDebt
{
    return F::em(F::LOJA_A, fn () => CustomerDebt::query()->where('public_id', $id)->firstOrFail());
}

it('estornar devolve o valor ao fiado, reabre a divida quitada e nao passa duas vezes', function () {
    [, $id] = dividaDe();
    receberDivida($id, '30,00');
    $resto = receberDivida($id, '70,00');
    expect(dividaAtual($id)->closed_reason)->toBe('quitado');

    $admin = X::admin();
    estornarFiado($admin, $resto->public_id);
    $d = dividaAtual($id);
    expect($d->closed_at)->toBeNull()->and($d->closed_reason)->toBeNull()
        ->and(F::em(F::LOJA_A, fn () => $d->balance()->toDecimalString()))->toBe('70.00')
        ->and(fn () => estornarFiado($admin, $resto->public_id))->toThrow(ValidationException::class, 'já foi estornado');

    receberDivida($id, '70,00');
    expect(dividaAtual($id)->closed_reason)->toBe('quitado');
});

it('so o administrador, com senha recente e motivo; outra loja e 404', function () {
    [, $id] = dividaDe();
    $r = receberDivida($id, '40,00')->public_id;
    [$admin, $outra] = [X::admin(), X::admin(F::LOJA_B)];

    expect(fn () => estornarFiado(S::atendente(), $r))->toThrow(AuthorizationException::class)
        ->and(fn () => estornarFiado(X::tecnico(), $r))->toThrow(AuthorizationException::class)
        ->and(fn () => estornarFiado($admin, $r, 'x'))->toThrow(ValidationException::class)
        ->and(fn () => estornarFiado($admin, 'nao-e-uuid'))->toThrow(ModelNotFoundException::class)
        ->and(fn () => F::em(F::LOJA_B, fn () => app(ReverseDebtReceipt::class)->handle($outra, $r, 'Valor lançado errado')))->toThrow(ModelNotFoundException::class);
    session()->forget('auth.password_confirmed_at');
    expect(fn () => estornarFiado($admin, $r))->toThrow(RecentPasswordRequiredException::class)
        ->and(F::em(F::LOJA_A, fn () => DB::table('customer_debt_receipt_reversals')->whereIn('receipt_id', CustomerDebtReceipt::query()->where('public_id', $r)->select('id'))->count()))->toBe(0);
});

it('o livro de estornos e somente insercao e isolado por loja', function () {
    [, $id] = dividaDe();
    $e = estornarFiado(X::admin(), receberDivida($id, '40,00')->public_id);
    expect(F::em(F::LOJA_B, fn () => DB::table('customer_debt_receipt_reversals')->where('id', $e->id)->count()))->toBe(0)
        ->and(fn () => F::em(F::LOJA_A, fn () => DB::table('customer_debt_receipt_reversals')->where('id', $e->id)->update(['reason' => 'Outro motivo'])))->toThrow(QueryException::class, 'permission denied')
        ->and(fn () => F::em(F::LOJA_A, fn () => DB::table('customer_debt_receipt_reversals')->where('id', $e->id)->delete()))->toThrow(QueryException::class, 'permission denied');
});

it('D-04: o estorno sai no mes dele; o mes do recebimento nao muda; o fiado em aberto acompanha', function () {
    $mesPassado = CarbonImmutable::now('America/Fortaleza')->startOfMonth()->subMonth()->addDays(9)->setTime(12, 0);
    $hoje = CarbonImmutable::now('America/Fortaleza');
    $rel = fn (CarbonImmutable $q) => F::em(F::LOJA_A, fn () => StoreReport::build(Period::month($q->year, $q->month)));
    test()->travelTo($mesPassado);
    [, $id, $nome] = dividaDe();
    $r = receberDivida($id, '100,00');
    test()->travelBack();
    R::senhaRecente();
    [$passadoAntes, $atualAntes] = [$rel($mesPassado), $rel($hoje)];

    estornarFiado(X::admin(), $r->public_id);
    [$passado, $atual] = [$rel($mesPassado), $rel($hoje)];

    expect($passado->operations->creditReceived->toDecimalString())->toBe($passadoAntes->operations->creditReceived->toDecimalString())
        ->and($passado->creditOpen->toDecimalString())->toBe($passadoAntes->creditOpen->toDecimalString())
        ->and($atual->operations->creditReceived->subtract($atualAntes->operations->creditReceived)->toDecimalString())->toBe('-100.00')
        ->and($atual->operations->totalRevenue->subtract($atualAntes->operations->totalRevenue)->toDecimalString())->toBe('-100.00')
        ->and($atual->creditOpen->subtract($atualAntes->creditOpen)->toDecimalString())->toBe('100.00');
    $item = F::em(F::LOJA_A, fn () => app(CreditLedger::class)->open($nome));
    expect($item)->toHaveCount(1)->and($item[0]['balance']->toDecimalString())->toBe('100.00');
});

it('venda com recebimento estornado continua sem anulacao', function () {
    [$v, $id] = dividaDe();
    $admin = X::admin();
    estornarFiado($admin, receberDivida($id, '40,00')->public_id);

    expect(fn () => F::em(F::LOJA_A, fn () => app(VoidStoreEntry::class)->handle($admin, StoreSale::class, $v->id, 'Lançada errado')))->toThrow(ValidationException::class);
});

it('tela: o administrador estorna pelo historico; o atendente nao ve o botao; o aviso antigo some no erro', function () {
    [, $id, $nome] = dividaDe();
    $r = receberDivida($id, '40,00');
    [$admin, $atd] = [X::admin(), S::atendente()];
    F::em(F::LOJA_A, function () use ($admin, $atd, $nome, $r, $id): void {
        $this->actingAs($atd);
        Livewire::test(Index::class)->set('search', $nome)->assertSee('Pagamento (Dinheiro)')->assertDontSee('Estornar')
            ->call('startReversal', $r->public_id)->set('reversalReason', 'Valor lançado errado')->call('reverse')->assertForbidden();
        $this->actingAs($admin);
        Livewire::test(Index::class)->set('search', $nome)->assertSee('R$ 60,00')
            ->call('startReversal', $r->public_id)->assertSeeHtml('data-fiado-estornar')
            ->call('reverse')->assertHasErrors('reversalReason')
            ->set('reversalReason', 'Valor lançado errado')->call('reverse')->assertHasNoErrors()
            ->assertSee('Recebimento de R$ 40,00 estornado')->assertSee('Estorno (Dinheiro): Valor lançado errado')->assertSee('R$ 100,00')
            ->call('startReceive', $id)->set('amount', '999,00')->call('receive')->assertHasErrors('amount')->assertSet('feedback', '');
    });
});

it('Auditoria mostra o fiado recebido, o estornado e o abatido, sem o nome do cliente', function () {
    [, $id, $nome] = dividaDe('123,45');
    $admin = X::admin();
    estornarFiado($admin, receberDivida($id, '43,21')->public_id, 'Motivo do estorno na auditoria');
    F::em(F::LOJA_A, fn () => app(WriteOffDebt::class)->handle($admin, $id, '11,17', 'Motivo do abatimento na auditoria'));

    F::em(F::LOJA_A, function () use ($admin, $nome): void {
        $this->actingAs($admin);
        Livewire::test(Auditoria::class)->set('fonte', 'fiado')->assertSee('Fiado recebido: R$ 43,21')->assertDontSee($nome)
            ->set('fonte', 'fiado-estornos')->assertSee('Fiado estornado: R$ 43,21')->assertSee('Motivo do estorno na auditoria')->assertDontSee($nome)
            ->set('fonte', 'fiado-abatimentos')->assertSee('Fiado abatido: R$ 11,17')->assertSee('Motivo do abatimento na auditoria')->assertDontSee($nome);
    });
});

it('estorno alto de fiado gera o alerta de estorno, como o da OS', function () {
    $admin = X::admin();
    [, $id] = dividaDe('900,00');
    estornarFiado($admin, receberDivida($id, '900,00')->public_id);
    $alertas = F::em(F::LOJA_A, fn () => app(RaiseMoneyAlerts::class)->handle(F::LOJA_A, CarbonImmutable::now()->addSecond()));

    expect(array_column($alertas, 'subject_user_id'))->toContain($admin->id)
        ->and(F::em(F::LOJA_A, fn () => SecurityEvent::query()->where('type', 'security_alert_raised')->exists()))->toBeTrue();
});
