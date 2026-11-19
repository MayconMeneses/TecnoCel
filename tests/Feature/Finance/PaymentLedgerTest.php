<?php

use App\Domain\Finance\Actions\RecordPayment;
use App\Domain\Finance\Enums\PaymentMethod;
use App\Domain\Finance\Enums\PaymentType;
use App\Domain\Finance\Models\Payment;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\RecentPasswordRequiredException;
use App\Domain\Quotes\Actions\RefuseQuote;
use App\Domain\ServiceOrders\Actions\DeliverServiceOrder;
use App\Domain\ServiceOrders\Enums\ServiceOrderStatus as St;
use App\Domain\ServiceOrders\Enums\ServiceOrderTransition as T;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use Tests\Support\AuthFixture as A;
use Tests\Support\FinanceFixture as M;
use Tests\Support\QuoteFixture as Q;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;
use Tests\Support\TransitionFixture as X;

// Lote 3.2 (FIN-008, FIN-009, D-21, D-22): pagamentos parciais, estornos e ajustes por OS, nas regras da Action.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

$dec = fn ($m) => $m?->toDecimalString();

it('G3-08 / D-22: pagamento antes de existir versao aprovada e recusado', function () {
    $admin = X::admin();
    $os = Q::osEmDiagnostico();
    Q::enviar($admin, Q::rascunho($admin, $os));

    expect(fn () => M::pagar($admin, $os, '100,00'))->toThrow(ValidationException::class, 'orçamento aprovado');
    expect(F::em(F::LOJA_A, fn () => Payment::query()->where('service_order_id', $os->id)->count()))->toBe(0);
});

it('EX-09: sinal depois da aprovacao e aceito ate o aprovado; na entrega nasce o a receber', function () use ($dec) {
    $admin = X::admin();
    $os = M::aprovada($admin);
    $sinal = M::pagar(S::atendente(), $os, '300,00', metodo: 'cash');

    expect($sinal->type)->toBe(PaymentType::Payment)->and($sinal->method)->toBe(PaymentMethod::Cash)->and($dec($sinal->amount))->toBe('300.00');
    $antes = M::saldo($os);
    expect($antes->charged)->toBeNull()->and($antes->receivable)->toBeNull()->and($dec($antes->limit))->toBe('250.00');

    $os = X::agir($admin, X::recarregar($os), T::CompleteService);
    F::em(F::LOJA_A, fn () => app(DeliverServiceOrder::class)->handle($admin, $os->id, 'Maria', $os->version));
    $depois = M::saldo($os);
    expect($dec($depois->charged))->toBe('550.00')->and($dec($depois->received))->toBe('300.00')->and($dec($depois->receivable))->toBe('250.00');
});

it('G3-01 / EX-01: pagamentos parciais depois da entrega levam o a receber a zero', function () use ($dec) {
    $admin = X::admin();
    $os = M::entregue($admin);

    M::pagar($admin, $os, '200,00');
    expect($dec(M::saldo($os)->receivable))->toBe('350.00');
    M::pagar($admin, $os, '350,00', metodo: 'credit_card');
    $s = M::saldo($os);
    expect($dec($s->received))->toBe('550.00')->and($dec($s->receivable))->toBe('0.00');
});

it('G3-01 / EX-02: estorno abate o recebido, guarda motivo e original, e nao altera o pagamento', function () use ($dec) {
    $admin = X::admin();
    $os = M::entregue($admin);
    $p = M::pagar($admin, $os, '550,00');

    $e = M::estornar($admin, $p, '550,00');

    expect($e->type)->toBe(PaymentType::Refund)->and($e->refund_of_payment_id)->toBe($p->id)->and($e->reason)->toBe('Cliente desistiu do serviço')
        ->and($e->method)->toBe($p->method)->and($e->occurred_at)->not->toBeNull();
    $original = F::em(F::LOJA_A, fn () => Payment::query()->findOrFail($p->id));
    expect($dec($original->amount))->toBe('550.00')->and($original->occurred_at->equalTo($p->occurred_at))->toBeTrue();
    expect($dec(M::saldo($os)->received))->toBe('0.00')->and($dec(M::saldo($os)->receivable))->toBe('550.00');
});

it('G3-04: estorno acima do saldo estornavel e pagamento acima do saldo sao recusados (EX-07)', function () {
    $admin = X::admin();
    $os = M::entregue($admin);
    $p = M::pagar($admin, $os, '400,00');
    M::estornar($admin, $p, '300,00');

    expect(fn () => M::estornar($admin, $p, '100,01'))->toThrow(ValidationException::class, 'saldo estornável')
        ->and(fn () => M::pagar($admin, $os, '450,01'))->toThrow(ValidationException::class, 'passa do saldo');
    M::pagar($admin, $os, '450,00');
    expect(fn () => M::pagar($admin, $os, '0,01'))->toThrow(ValidationException::class, 'passa do saldo');
});

it('G3-02 / EX-07: a mesma chave de idempotencia gera um so lancamento; chave reaproveitada em outro tipo e recusada', function () {
    $admin = X::admin();
    $os = M::entregue($admin);
    $chave = M::chave();

    $a = M::pagar($admin, $os, '100,00', $chave);
    $b = M::pagar($admin, $os, '100,00', $chave);

    expect($b->id)->toBe($a->id)->and(F::em(F::LOJA_A, fn () => Payment::query()->where('service_order_id', $os->id)->count()))->toBe(1);
    expect(fn () => M::estornar($admin, $a, '10,00', chave: $chave))->toThrow(ValidationException::class, 'outro lançamento')
        ->and(fn () => M::pagar($admin, $os, '1,00', 'curta'))->toThrow(ValidationException::class, 'Chave');
});

it('entrada invalida: forma desconhecida, valor zero, negativo, en-US ou acima do teto', function () {
    $admin = X::admin();
    $os = M::entregue($admin);

    expect(fn () => M::pagar($admin, $os, '10,00', metodo: 'boleto'))->toThrow(ValidationException::class, 'forma de pagamento');
    foreach (['0,00', '-5,00', '1,234.56', 'abc', '1.000.000,01'] as $valor) {
        expect(fn () => M::pagar($admin, $os, $valor))->toThrow(ValidationException::class);
    }
});

it('OS sem conserto (recusa) nao recebe pagamento nem ajuste', function () {
    $admin = X::admin();
    $os = Q::osEmDiagnostico();
    $v = Q::enviar($admin, Q::rascunho($admin, $os));
    $versao = Q::versaoDaOs($v);
    F::em(F::LOJA_A, fn () => app(RefuseQuote::class)->handle($admin, $v->id, $versao));

    expect(fn () => M::pagar($admin, $os, '10,00'))->toThrow(ValidationException::class)
        ->and(fn () => M::ajustar($admin, $os, 'surcharge', '10,00'))->toThrow(ValidationException::class);
});

it('EX-06: abatimento reduz o cobrado e o a receber; nao deixa o cobrado abaixo do recebido', function () use ($dec) {
    $admin = X::admin();
    $os = M::entregue($admin);
    M::pagar($admin, $os, '400,00');

    $aj = M::ajustar($admin, $os, 'discount', '100,00');

    expect($dec($aj->amount))->toBe('-100.00')->and($aj->created_by_user_id)->toBe($admin->id);
    $s = M::saldo($os);
    expect($dec($s->charged))->toBe('450.00')->and($dec($s->received))->toBe('400.00')->and($dec($s->receivable))->toBe('50.00');
    expect(fn () => M::ajustar($admin, $os, 'discount', '50,01'))->toThrow(ValidationException::class, 'abaixo do que já foi recebido');
    M::ajustar($admin, $os, 'surcharge', '20,00', 'Película extra instalada');
    expect($dec(M::saldo($os)->receivable))->toBe('70.00');
});

it('permissoes: atendente recebe mas nao estorna nem ajusta; tecnico nao recebe; estorno e ajuste exigem senha recente', function () {
    $admin = X::admin();
    $atd = S::atendente();
    $os = M::entregue($admin);
    $tecId = $os->assigned_technician_id;
    $tec = F::em(F::LOJA_A, fn () => User::query()->findOrFail($tecId));
    $p = M::pagar($atd, $os, '100,00');

    expect(fn () => M::estornar($atd, $p, '10,00'))->toThrow(AuthorizationException::class)
        ->and(fn () => M::ajustar($atd, $os, 'discount', '10,00'))->toThrow(AuthorizationException::class)
        ->and(fn () => M::pagar($tec, $os, '10,00'))->toThrow(AuthorizationException::class);
    R::senhaVencida();
    expect(fn () => M::estornar($admin, $p, '10,00'))->toThrow(RecentPasswordRequiredException::class)
        ->and(fn () => M::ajustar($admin, $os, 'discount', '10,00'))->toThrow(RecentPasswordRequiredException::class);
    expect(F::em(F::LOJA_A, fn () => Payment::query()->where('service_order_id', $os->id)->count()))->toBe(1);
});

it('estorno exige motivo de 5 caracteres e so vale para pagamento', function () {
    $admin = X::admin();
    $os = M::entregue($admin);
    $p = M::pagar($admin, $os, '100,00');
    $e = M::estornar($admin, $p, '10,00');

    expect(fn () => M::estornar($admin, $p, '10,00', 'erro'))->toThrow(ValidationException::class, 'motivo')
        ->and(fn () => M::estornar($admin, $e, '1,00'))->toThrow(ValidationException::class, 'Só um pagamento');
});

it('T-08: OS com pagamento confirmado nao e cancelada; depois do estorno total, cancela', function () {
    $admin = X::admin();
    $os = M::aprovada($admin);
    $p = M::pagar($admin, $os, '100,00');
    $os = X::agir($admin, X::recarregar($os), T::NewDefect, motivo: 'Placa com curto');

    expect(fn () => X::agir($admin, $os, T::Cancel, motivo: 'Cliente desistiu'))->toThrow(ValidationException::class, 'pagamento confirmado');
    M::estornar($admin, $p, '100,00');
    expect(X::agir($admin, X::recarregar($os), T::Cancel, motivo: 'Cliente desistiu')->status)->toBe(St::Cancelled);
});

it('OS de outra loja responde como inexistente', function () {
    $osB = M::entregue(X::admin(F::LOJA_B), F::LOJA_B);
    $admin = X::admin();

    expect(fn () => F::em(F::LOJA_A, fn () => app(RecordPayment::class)->handle($admin, $osB->id, 'pix', '10,00', M::chave())))
        ->toThrow(ModelNotFoundException::class);
});
