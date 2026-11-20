<?php

use App\Domain\Finance\Actions\RecordServiceOrderCost;
use App\Domain\Identity\RecentPasswordRequiredException;
use App\Domain\Quotes\Actions\ApproveQuote;
use App\Domain\Quotes\Enums\ApprovalPart;
use App\Domain\Quotes\Enums\QuoteDecisionChannel;
use App\Domain\Quotes\Models\QuoteItem;
use App\Domain\Quotes\Models\QuoteVersion;
use App\Domain\ServiceOrders\Actions\DeliverServiceOrder;
use App\Domain\ServiceOrders\Enums\ServiceOrderStatus as St;
use App\Domain\ServiceOrders\Enums\ServiceOrderTransition as T;
use App\Domain\Warranty\Actions\OpenWarrantyReturn;
use App\Domain\Warranty\Enums\WarrantyCoverage;
use App\Domain\Warranty\Models\Warranty;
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
use Tests\Support\WarrantyFixture as W;

// Lote 3.5 (OS-021, OS-D04, OS-D05, FIN-D05, D-03): abrir retorno vinculado, decidir cobertura uma vez, conserto
// coberto sem orcamento e sem dinheiro; nao coberto segue como OS paga.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

it('atendente abre o retorno: nova OS vinculada, mesmo cliente e aparelho, reclamacao pendente; a original nao muda', function () {
    $admin = X::admin();
    $original = M::entregue($admin);
    $versaoOriginal = X::recarregar($original)->version;

    $retorno = W::abrir(S::atendente(), $original);
    $claim = W::reclamacao($retorno);

    expect($retorno->kind)->toBe('warranty_return')->and($retorno->origin_service_order_id)->toBe($original->id)
        ->and($retorno->customer_id)->toBe($original->customer_id)->and($retorno->device_model)->toBe($original->device_model)
        ->and($retorno->lock_access_status)->toBe($original->lock_access_status)->and($retorno->status)->toBe(St::Received)
        ->and($claim->coverage)->toBeNull()->and($claim->term_state)->toBe('within_term')   // D-43: 90 dias da retirada
        ->and(X::recarregar($original)->version)->toBe($versaoOriginal);
});

it('OS-D04: retorno so de OS entregue e consertada; tecnico nao abre; outra loja e 404', function () {
    $admin = X::admin();
    $emConserto = M::aprovada($admin);
    $entregue = M::entregue($admin);
    $retorno = W::abrir($admin, $entregue);
    $osB = M::entregue(X::admin(F::LOJA_B), F::LOJA_B);

    expect(fn () => W::abrir($admin, $emConserto))->toThrow(ValidationException::class, 'entregue e consertada')
        ->and(fn () => W::abrir(X::tecnico(), $entregue))->toThrow(AuthorizationException::class)
        ->and(fn () => F::em(F::LOJA_A, fn () => app(OpenWarrantyReturn::class)->handle($admin, $osB->id, 'Defeito', '', '', null, '', bin2hex(random_bytes(16)))))
        ->toThrow(ModelNotFoundException::class);
    expect($retorno->id)->toBeGreaterThan(0);
});

it('duplo clique: a mesma chave devolve o mesmo retorno sem segunda reclamacao; item reclamado precisa ser da original', function () {
    $admin = X::admin();
    $original = M::entregue($admin);
    $outra = M::entregue($admin);
    $chave = bin2hex(random_bytes(16));

    $a = W::abrir($admin, $original, chave: $chave);
    $b = W::abrir($admin, $original, chave: $chave);
    expect($b->id)->toBe($a->id)->and(fn () => W::abrir($admin, $outra, chave: $chave))->toThrow(ValidationException::class, 'chave');

    $itemDaOutra = F::em(F::LOJA_A, fn () => QuoteItem::query()->where('quote_version_id', QuoteVersion::query()->where('service_order_id', $outra->id)->value('id'))->value('id'));
    expect(fn () => W::abrir($admin, $original, $itemDaOutra))->toThrow(ValidationException::class, 'orçamento aprovado da ordem original');
    expect(fn () => W::abrir($admin, $original, constatado: now()->addDays(2)->format('Y-m-d')))->toThrow(ValidationException::class, 'futuro');
});

it('OS-D05: cobertura decidida uma vez, com motivo e senha recente, por quem tem a permissao; o tecnico so na OS dele', function () {
    $admin = X::admin();
    $tec = X::tecnico();
    $retorno = W::emDiagnostico($admin, M::entregue($admin), $tec);

    expect(fn () => W::decidir(S::atendente(), $retorno, 'covered'))->toThrow(AuthorizationException::class)
        ->and(fn () => W::decidir(X::tecnico(), $retorno, 'covered'))->toThrow(AuthorizationException::class)
        ->and(fn () => W::decidir($tec, $retorno, 'covered', 'curto'))->toThrow(ValidationException::class);
    R::senhaVencida();
    expect(fn () => W::decidir($tec, $retorno, 'covered'))->toThrow(RecentPasswordRequiredException::class);
    R::senhaRecente();

    $claim = W::decidir($tec, $retorno, 'covered');
    expect($claim->coverage)->toBe(WarrantyCoverage::Covered)->and($claim->decided_by_user_id)->toBe($tec->id)
        ->and(fn () => W::decidir($admin, $retorno, 'not_covered'))->toThrow(ValidationException::class, 'não muda');
});

it('G3-06: coberto pula o orcamento, nao recebe dinheiro, entrega com cobrado zero e sai com garantia nova (D-41)', function () {
    $admin = X::admin();
    $tec = X::tecnico();
    $retorno = W::emDiagnostico($admin, M::entregue($admin), $tec);
    expect(fn () => W::iniciarCoberto($tec, $retorno))->toThrow(ValidationException::class, 'decisão de cobertura');

    W::decidir($tec, $retorno, 'covered');
    $emConserto = W::iniciarCoberto($tec, $retorno);
    expect($emConserto->status)->toBe(St::InRepair)
        ->and(fn () => W::decidir($admin, $retorno, 'not_covered'))->toThrow(ValidationException::class);
    F::em(F::LOJA_A, fn () => app(RecordServiceOrderCost::class)->handle($admin, $retorno->id, 'part', 'Tela nova', '1', '120,00'));
    $pronto = X::agir($tec, X::recarregar($retorno), T::CompleteService);
    F::em(F::LOJA_A, fn () => app(DeliverServiceOrder::class)->handle($admin, $pronto->id, 'Maria', $pronto->version));

    $saldo = M::saldo($retorno);
    expect(X::recarregar($retorno)->charged_base_amount)->toBe('0.00')->and($saldo->acceptsMoney)->toBeFalse()
        ->and($saldo->receivable?->toDecimalString())->toBe('0.00')
        ->and(fn () => M::pagar($admin, $retorno, '10,00'))->toThrow(ValidationException::class, 'retorno coberto')
        ->and(F::em(F::LOJA_A, fn () => Warranty::query()->where('service_order_id', $retorno->id)->exists()))->toBeTrue();
});

it('nao coberto: nao pula o orcamento e, pago e entregue, gera garantia como conserto comum', function () {
    $admin = X::admin();
    $tec = X::tecnico();
    $retorno = W::emDiagnostico($admin, M::entregue($admin), $tec);
    W::decidir($tec, $retorno, 'not_covered', 'Queda com líquido, sem relação com o conserto');

    expect(fn () => W::iniciarCoberto($tec, $retorno))->toThrow(ValidationException::class, 'decisão de cobertura');
    expect(M::saldo($retorno)->acceptsMoney)->toBeFalse(); // ainda sem orcamento aprovado

    $v = Q::enviar($admin, Q::rascunho($admin, X::recarregar($retorno)));
    $versao = Q::versaoDaOs($v);
    F::em(F::LOJA_A, fn () => app(ApproveQuote::class)->handle($admin, $v->id, QuoteDecisionChannel::InPerson, 'Maria da Silva', ApprovalPart::Available, $versao));
    M::pagar($admin, $retorno, '100,00');
    $pronto = X::agir($tec, X::recarregar($retorno), T::CompleteService);
    F::em(F::LOJA_A, fn () => app(DeliverServiceOrder::class)->handle($admin, $pronto->id, 'Maria', $pronto->version));

    expect(X::recarregar($retorno)->charged_base_amount)->toBe('550.00')->and(M::saldo($retorno)->receivable?->toDecimalString())->toBe('450.00')
        ->and(F::em(F::LOJA_A, fn () => Warranty::query()->where('service_order_id', $retorno->id)->exists()))->toBeTrue();
});

it('retorno coberto com orcamento aprovado por engano continua sem dinheiro e com cobrado zero', function () {
    $admin = X::admin();
    $tec = X::tecnico();
    $retorno = W::emDiagnostico($admin, M::entregue($admin), $tec);
    W::decidir($tec, $retorno, 'covered');
    $v = Q::enviar($admin, Q::rascunho($admin, X::recarregar($retorno)));
    $versao = Q::versaoDaOs($v);
    F::em(F::LOJA_A, fn () => app(ApproveQuote::class)->handle($admin, $v->id, QuoteDecisionChannel::InPerson, 'Maria da Silva', ApprovalPart::Available, $versao));

    expect(fn () => M::pagar($admin, $retorno, '10,00'))->toThrow(ValidationException::class, 'retorno coberto');
    $pronto = X::agir($tec, X::recarregar($retorno), T::CompleteService);
    F::em(F::LOJA_A, fn () => app(DeliverServiceOrder::class)->handle($admin, $pronto->id, 'Maria', $pronto->version));
    expect(X::recarregar($retorno)->charged_base_amount)->toBe('0.00');
});
