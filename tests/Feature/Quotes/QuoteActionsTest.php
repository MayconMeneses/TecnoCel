<?php

use App\Domain\Quotes\Actions\CreateQuoteDraft;
use App\Domain\Quotes\Actions\SubmitQuote;
use App\Domain\Quotes\Actions\UpdateQuoteDraft;
use App\Domain\Quotes\Enums\QuoteStatus;
use App\Domain\Quotes\Models\QuoteItem;
use App\Domain\Quotes\Models\QuoteVersion;
use App\Domain\ServiceOrders\Enums\ServiceOrderStatus;
use App\Domain\ServiceOrders\Exceptions\StaleServiceOrderException;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use Illuminate\Validation\ValidationException;
use Tests\Support\AuthFixture as A;
use Tests\Support\QuoteFixture as Q;
use Tests\Support\RlsFixture as F;
use Tests\Support\TransitionFixture as X;

// G2-03 (OS-012, OS-013, DB-009): rascunho, calculo no servidor, envio pelo motor, revisao e versoes preservadas.
beforeEach(fn () => A::isolarCache());

it('rascunho nasce na versao 1, vazio, e so em OS em diagnostico', function () {
    $admin = X::admin();
    $os = Q::osEmDiagnostico();
    $v = F::em(F::LOJA_A, fn () => app(CreateQuoteDraft::class)->handle($admin, $os->id));

    expect($v->number)->toBe(1)->and($v->status)->toBe(QuoteStatus::Draft)->and($v->total_amount->isZero())->toBeTrue();
    $recebida = X::os(F::LOJA_A);
    expect(fn () => F::em(F::LOJA_A, fn () => app(CreateQuoteDraft::class)->handle($admin, $recebida->id)))->toThrow(ValidationException::class, 'em diagnóstico');
});

it('salvar o rascunho grava itens, desconto e total calculados no servidor (EX-05)', function () {
    $admin = X::admin();
    $v = Q::rascunho($admin, Q::osEmDiagnostico(), Q::dados(null, 'percent', '10', 'Garantia de 90 dias'));

    $v = Q::recarregar($v);
    $itens = F::em(F::LOJA_A, fn () => QuoteItem::query()->where('quote_version_id', $v->id)->orderBy('position')->get());
    expect($v->subtotal_amount->toDecimalString())->toBe('550.00')
        ->and($v->discount_amount->toDecimalString())->toBe('55.00')
        ->and($v->total_amount->toDecimalString())->toBe('495.00')
        ->and($v->notes)->toBe('Garantia de 90 dias')
        ->and($itens->pluck('line_total')->map(fn ($m) => $m->toDecimalString())->all())->toBe(['400.00', '150.00'])
        ->and($itens->pluck('position')->all())->toBe([1, 2]);
});

it('salvar de novo troca os itens do rascunho sem acumular linhas', function () {
    $admin = X::admin();
    $v = Q::rascunho($admin, Q::osEmDiagnostico());
    F::em(F::LOJA_A, fn () => app(UpdateQuoteDraft::class)->handle($admin, $v->id, Q::dados([Q::linha('So um', '2', '10,00')])));

    $v = Q::recarregar($v);
    expect($v->total_amount->toDecimalString())->toBe('20.00')
        ->and(F::em(F::LOJA_A, fn () => QuoteItem::query()->where('quote_version_id', $v->id)->count()))->toBe(1);
});

it('desconto maior que o subtotal e recusado e nada e gravado', function () {
    $admin = X::admin();
    $v = Q::rascunho($admin, Q::osEmDiagnostico());

    expect(fn () => F::em(F::LOJA_A, fn () => app(UpdateQuoteDraft::class)->handle($admin, $v->id, Q::dados(null, 'fixed', '600,00'))))->toThrow(ValidationException::class);
    expect(Q::recarregar($v)->total_amount->toDecimalString())->toBe('550.00');
});

it('enviar congela a versao e leva a OS a aguardando_aprovacao pelo motor, com evento', function () {
    $admin = X::admin();
    $os = Q::osEmDiagnostico();
    $v = Q::enviar($admin, Q::rascunho($admin, $os));

    $v = Q::recarregar($v);
    expect($v->status)->toBe(QuoteStatus::Sent)->and($v->sent_at)->not->toBeNull()->and($v->sent_by_user_id)->toBe($admin->id);
    expect(X::recarregar($os)->status)->toBe(ServiceOrderStatus::AwaitingApproval);
    expect(collect(X::eventos($os))->pluck('type')->all())->toContain('quote_sent');
});

it('enviar sem itens e recusado e a OS continua em diagnostico', function () {
    $admin = X::admin();
    $os = Q::osEmDiagnostico();
    $v = F::em(F::LOJA_A, fn () => app(CreateQuoteDraft::class)->handle($admin, $os->id));

    expect(fn () => Q::enviar($admin, $v))->toThrow(ValidationException::class, 'ao menos um item');
    expect(X::recarregar($os)->status)->toBe(ServiceOrderStatus::InDiagnosis)->and(Q::recarregar($v)->status)->toBe(QuoteStatus::Draft);
});

it('versao antiga da OS (409) impede o envio e deixa o rascunho intacto', function () {
    $admin = X::admin();
    $os = Q::osEmDiagnostico();
    $v = Q::rascunho($admin, $os);

    expect(fn () => F::em(F::LOJA_A, fn () => app(SubmitQuote::class)->handle($admin, $v->id, $os->version - 1)))
        ->toThrow(StaleServiceOrderException::class);
    expect(Q::recarregar($v)->status)->toBe(QuoteStatus::Draft);
});

it('mesma chave de operacao no envio devolve a versao ja enviada, sem segundo evento', function () {
    $admin = X::admin();
    $os = Q::osEmDiagnostico();
    $v = Q::rascunho($admin, $os);
    $chave = bin2hex(random_bytes(16));
    $primeira = Q::enviar($admin, $v, $chave);
    $versaoOs = X::recarregar($os)->version;
    $segunda = F::em(F::LOJA_A, fn () => app(SubmitQuote::class)->handle($admin, $v->id, $versaoOs, $chave));

    expect($segunda->id)->toBe($primeira->id)->and(collect(X::eventos($os))->where('type', 'quote_sent')->count())->toBe(1);
});

it('G2-03: revisar cria a versao 2 com os mesmos itens, preserva a 1 e volta a OS para diagnostico', function () {
    $admin = X::admin();
    $os = Q::osEmDiagnostico();
    $v1 = Q::enviar($admin, Q::rascunho($admin, $os, Q::dados(null, 'percent', '10', 'Obs')));
    $v2 = Q::revisar($admin, $v1);

    $v1 = Q::recarregar($v1);
    expect($v1->status)->toBe(QuoteStatus::Superseded)->and($v1->total_amount->toDecimalString())->toBe('495.00')
        ->and($v2->number)->toBe(2)->and($v2->status)->toBe(QuoteStatus::Draft)
        ->and($v2->total_amount->toDecimalString())->toBe('495.00')->and($v2->notes)->toBe('Obs')
        ->and(X::recarregar($os)->status)->toBe(ServiceOrderStatus::InDiagnosis);
    $itens = fn (int $id) => F::em(F::LOJA_A, fn () => QuoteItem::query()->where('quote_version_id', $id)->orderBy('position')->get()->map(fn ($i) => [$i->description, $i->quantity, $i->unit_price->toDecimalString()])->all());
    expect($itens($v2->id))->toBe($itens($v1->id))->and($itens($v1->id))->toHaveCount(2);
    expect(collect(X::eventos($os))->pluck('type')->all())->toContain('quote_revised');
});

it('depois de revisar, editar a v2 e reenviar nao altera a v1 (nunca modifica a versao anterior)', function () {
    $admin = X::admin();
    $os = Q::osEmDiagnostico();
    $v1 = Q::enviar($admin, Q::rascunho($admin, $os));
    $v2 = Q::revisar($admin, $v1);
    F::em(F::LOJA_A, fn () => app(UpdateQuoteDraft::class)->handle($admin, $v2->id, Q::dados([Q::linha('Novo valor', '1', '999,00')])));
    Q::enviar($admin, $v2);

    expect(Q::recarregar($v1)->total_amount->toDecimalString())->toBe('550.00')
        ->and(Q::recarregar($v2)->total_amount->toDecimalString())->toBe('999.00')
        ->and(F::em(F::LOJA_A, fn () => QuoteVersion::query()->where('service_order_id', $os->id)->count()))->toBe(2);
});

it('so uma versao aberta por OS: segundo rascunho e recusado, enviada tambem conta como aberta', function () {
    $admin = X::admin();
    $os = Q::osEmDiagnostico();
    $v = Q::rascunho($admin, $os);
    $novo = fn () => F::em(F::LOJA_A, fn () => app(CreateQuoteDraft::class)->handle($admin, $os->id));

    expect($novo)->toThrow(ValidationException::class, 'em aberto');
    Q::enviar($admin, $v);
    expect($novo)->toThrow(ValidationException::class);
    expect(F::em(F::LOJA_A, fn () => ServiceOrder::query()->findOrFail($os->id)->status))->toBe(ServiceOrderStatus::AwaitingApproval);
});

it('so versao enviada pode ser revisada: rascunho nao', function () {
    $admin = X::admin();
    $v = Q::rascunho($admin, Q::osEmDiagnostico());

    expect(fn () => Q::revisar($admin, $v))->toThrow(ValidationException::class);
});
