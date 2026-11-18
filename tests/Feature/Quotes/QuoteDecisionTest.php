<?php

use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Quotes\Actions\ApproveQuote;
use App\Domain\Quotes\Actions\RefuseQuote;
use App\Domain\Quotes\Enums\ApprovalPart;
use App\Domain\Quotes\Enums\QuoteDecisionChannel as Canal;
use App\Domain\Quotes\Enums\QuoteStatus;
use App\Domain\Quotes\Models\QuoteVersion;
use App\Domain\ServiceOrders\Enums\ServiceOrderOutcome;
use App\Domain\ServiceOrders\Enums\ServiceOrderStatus;
use App\Domain\ServiceOrders\Exceptions\StaleServiceOrderException;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Livewire\Quotes\Decision;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\QuoteFixture as Q;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\TransitionFixture as X;

// G2-04, G2-05 (OS-012 a OS-015, OS-D01, OS-D02, OS-D07, D-02, D-05, D-14): aprovar e recusar a versao enviada.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

/** @return array{0: User, 1: ServiceOrder, 2: QuoteVersion} */
function enviada(): array
{
    $admin = X::admin();
    $os = Q::osEmDiagnostico();

    return [$admin, $os, Q::enviar($admin, Q::rascunho($admin, $os))];
}

function aprovar(User $ator, QuoteVersion $v, ApprovalPart $peca = ApprovalPart::Available, ?string $chave = null, string $nome = 'Maria da Silva', Canal $canal = Canal::Phone): QuoteVersion
{
    $versaoOs = Q::versaoDaOs($v);

    return F::em($v->store_id, fn () => app(ApproveQuote::class)->handle($ator, $v->id, $canal, $nome, $peca, $versaoOs, $chave));
}

function recusar(User $ator, QuoteVersion $v, ?string $chave = null): QuoteVersion
{
    $versaoOs = Q::versaoDaOs($v);

    return F::em($v->store_id, fn () => app(RefuseQuote::class)->handle($ator, $v->id, $versaoOs, $chave));
}

function osAtual(QuoteVersion $v): ServiceOrder
{
    return F::em($v->store_id, fn () => ServiceOrder::query()->findOrFail($v->service_order_id));
}

it('G2-04: aprovar grava canal, quem aprovou, funcionario e versao, e move a OS conforme a peca', function (ApprovalPart $peca, ServiceOrderStatus $destino) {
    [$admin, , $v] = enviada();
    $ap = aprovar($admin, $v, $peca, null, '  Maria da Silva ', Canal::WhatsApp);

    expect($ap->status)->toBe(QuoteStatus::Approved)->and($ap->decision)->toBe('approved')
        ->and($ap->decision_channel)->toBe('whatsapp')->and($ap->approved_by_name)->toBe('Maria da Silva')
        ->and($ap->decided_by_user_id)->toBe($admin->id)->and($ap->decided_at)->not->toBeNull()->and($ap->number)->toBe(1)
        ->and(osAtual($v)->status)->toBe($destino);
})->with([[ApprovalPart::Available, ServiceOrderStatus::InRepair], [ApprovalPart::ToObtain, ServiceOrderStatus::AwaitingPart]]);

it('G2-04: aprovar exige nome de quem aprovou e nada e gravado sem ele', function () {
    [$admin, $os, $v] = enviada();

    expect(fn () => aprovar($admin, $v, ApprovalPart::Available, null, '   '))->toThrow(ValidationException::class);
    expect(fn () => aprovar($admin, $v, ApprovalPart::Available, null, str_repeat('a', 121)))->toThrow(ValidationException::class);
    expect(Q::recarregar($v)->status)->toBe(QuoteStatus::Sent)->and(osAtual($v)->status)->toBe(ServiceOrderStatus::AwaitingApproval);
});

it('G2-05: recusar em um clique leva a pronto_para_retirada sem conserto e registra so ator e hora', function () {
    [$admin, , $v] = enviada();
    $re = recusar($admin, $v);
    $os = osAtual($v);

    expect($re->status)->toBe(QuoteStatus::Refused)->and($re->decision)->toBe('refused')->and($re->decided_by_user_id)->toBe($admin->id)
        ->and($re->decided_at)->not->toBeNull()->and($re->decision_channel)->toBeNull()->and($re->approved_by_name)->toBeNull()
        ->and($os->status)->toBe(ServiceOrderStatus::ReadyForPickup)->and($os->outcome)->toBe(ServiceOrderOutcome::NotRepaired);
    $evento = collect(X::eventos($os))->last();
    expect($evento->action)->toBe('recusar_orcamento')->and($evento->reason)->toBeNull()->and($evento->actor_user_id)->toBe($admin->id);
});

it('tecnico nao aprova nem recusa, e o atendente pode', function () {
    [$admin, , $v] = enviada();
    $tec = X::tecnico();

    expect(Q::naLojaA(fn () => app(ApproveQuote::class)->handle($tec, $v->id, Canal::Phone, 'Maria', ApprovalPart::Available, 1)))->toThrow(AuthorizationException::class);
    expect(Q::naLojaA(fn () => app(RefuseQuote::class)->handle($tec, $v->id, 1)))->toThrow(AuthorizationException::class);
    expect($tec->can('decide', Q::recarregar($v)))->toBeFalse();
    expect(Q::recarregar($v)->status)->toBe(QuoteStatus::Sent);

    expect(aprovar(R::usuario([Role::Attendant]), $v)->status)->toBe(QuoteStatus::Approved);
});

it('aprovar versao substituida, rascunho, ja aprovada ou recusada e recusado', function () {
    [$admin, $os, $v1] = enviada();
    $v2 = Q::revisar($admin, $v1);
    expect(fn () => aprovar($admin, $v1))->toThrow(ValidationException::class, 'enviado e vigente');
    expect(fn () => aprovar($admin, $v2))->toThrow(ValidationException::class, 'enviado e vigente');
    expect(fn () => recusar($admin, $v2))->toThrow(ValidationException::class, 'enviado e vigente');

    $v2 = Q::enviar($admin, $v2);
    aprovar($admin, $v2);
    expect(fn () => aprovar($admin, $v2))->toThrow(ValidationException::class);
    expect(fn () => recusar($admin, $v2))->toThrow(ValidationException::class);
    expect(Q::recarregar($v1)->status)->toBe(QuoteStatus::Superseded)->and(Q::recarregar($v1)->decision)->toBeNull();
});

it('duplo clique com a mesma chave nao duplica evento nem muda a decisao', function () {
    [$admin, , $v] = enviada();
    $chave = bin2hex(random_bytes(16));
    $a = aprovar($admin, $v, ApprovalPart::ToObtain, $chave);
    $antes = count(X::eventos(osAtual($v)));
    $b = aprovar($admin, $v, ApprovalPart::ToObtain, $chave);

    expect($b->decided_at->equalTo($a->decided_at))->toBeTrue()->and(count(X::eventos(osAtual($v))))->toBe($antes);

    [$admin2, , $w] = enviada();
    $k = bin2hex(random_bytes(16));
    recusar($admin2, $w, $k);
    $n = count(X::eventos(osAtual($w)));
    expect(recusar($admin2, $w, $k)->status)->toBe(QuoteStatus::Refused)->and(count(X::eventos(osAtual($w))))->toBe($n);
});

it('OS alterada por outra pessoa (versao velha) da conflito e a decisao nao e gravada', function () {
    [$admin, , $v] = enviada();

    expect(fn () => F::em($v->store_id, fn () => app(ApproveQuote::class)->handle($admin, $v->id, Canal::Phone, 'Maria', ApprovalPart::Available, 999)))
        ->toThrow(StaleServiceOrderException::class);
    expect(Q::recarregar($v)->status)->toBe(QuoteStatus::Sent)->and(Q::recarregar($v)->decision)->toBeNull();
});

it('G2-05 (banco): a decisao so e gravada uma vez e nao muda depois, nem pela conexao do app', function () {
    [$admin, , $v] = enviada();
    aprovar($admin, $v);

    foreach (["update service_order_quote_versions set decision = 'refused', status = 'refused' where id = {$v->id}",
        "update service_order_quote_versions set approved_by_name = 'Outro' where id = {$v->id}",
        "update service_order_quote_versions set decision_channel = 'in_person' where id = {$v->id}",
        "update service_order_quote_versions set decided_at = now() - interval '1 day' where id = {$v->id}",
        "update service_order_quote_versions set decision = null, decided_at = null where id = {$v->id}",
        "update service_order_quote_versions set status = 'superseded', decision = 'refused' where id = {$v->id}"] as $sql) {
        expect(fn () => F::em(F::LOJA_A, fn () => DB::statement($sql)))->toThrow(QueryException::class);
    }
    expect(Q::recarregar($v)->approved_by_name)->toBe('Maria da Silva')->and(Q::recarregar($v)->decision)->toBe('approved');
});

it('G2-05 (banco): decisao solta ou em versao nao enviada e barrada', function () {
    $admin = X::admin();
    $rasc = Q::rascunho($admin, Q::osEmDiagnostico());
    [, , $env] = enviada();

    expect(fn () => F::em(F::LOJA_A, fn () => DB::statement("update service_order_quote_versions set decision = 'approved', decided_at = now(), decided_by_user_id = {$admin->id}, decision_channel = 'phone', approved_by_name = 'X' where id = {$rasc->id}")))->toThrow(QueryException::class);
    expect(fn () => F::em(F::LOJA_A, fn () => DB::statement("update service_order_quote_versions set decision = 'refused', decided_at = now(), decided_by_user_id = {$admin->id} where id = {$env->id}")))->toThrow(QueryException::class);
    expect(fn () => F::em(F::LOJA_A, fn () => DB::statement("update service_order_quote_versions set approved_by_name = 'Fantasma' where id = {$env->id}")))->toThrow(QueryException::class);
});

it('isolamento: ator de outra loja recebe 404 ao aprovar ou recusar', function () {
    [, , $v] = enviada();
    $outro = X::admin(F::LOJA_B);

    expect(fn () => F::em(F::LOJA_B, fn () => app(ApproveQuote::class)->handle($outro, $v->id, Canal::Phone, 'Maria', ApprovalPart::Available, 1)))->toThrow(ModelNotFoundException::class);
    expect(fn () => F::em(F::LOJA_B, fn () => app(RefuseQuote::class)->handle($outro, $v->id, 1)))->toThrow(ModelNotFoundException::class);
    expect(Q::recarregar($v)->status)->toBe(QuoteStatus::Sent);
});

it('tela: aprovar com formulario e recusar em um clique; tecnico nao ve os botoes', function () {
    [$admin, $os, $v] = enviada();
    $tec = X::tecnico();

    F::em(F::LOJA_A, function () use ($admin, $os, $v, $tec): void {
        $this->actingAs($tec);
        Livewire::test(Decision::class, ['orderId' => $os->id, 'versionId' => $v->id])->assertForbidden();
        $this->actingAs($admin);
        $t = Livewire::test(Decision::class, ['orderId' => $os->id, 'versionId' => $v->id]);
        $t->call('approve')->assertHasErrors(['channel']);
        $t->set('channel', 'in_person')->set('approvedByName', '')->set('part', 'available')->call('approve')->assertHasErrors(['approvedByName']);
        $t->set('approvedByName', 'Joao')->call('approve')->assertHasNoErrors();
        expect(QuoteVersion::query()->findOrFail($v->id)->status)->toBe(QuoteStatus::Approved);
    });

    [$admin2, $os2, $v2] = enviada();
    F::em(F::LOJA_A, function () use ($admin2, $os2, $v2): void {
        $this->actingAs($admin2);
        Livewire::test(Decision::class, ['orderId' => $os2->id, 'versionId' => $v2->id])->call('refuse')->assertHasNoErrors();
        expect(QuoteVersion::query()->findOrFail($v2->id)->status)->toBe(QuoteStatus::Refused)
            ->and(ServiceOrder::query()->findOrFail($os2->id)->status)->toBe(ServiceOrderStatus::ReadyForPickup);
    });
});

it('OS-D12: tela de decisao aberta antes de outra pessoa mudar a OS nao aprova nem recusa (409)', function () {
    [$admin, $os, $v] = enviada();

    F::em(F::LOJA_A, function () use ($admin, $os, $v): void {
        $this->actingAs($admin);
        $t = Livewire::test(Decision::class, ['orderId' => $os->id, 'versionId' => $v->id])
            ->set('channel', 'in_person')->set('approvedByName', 'Joao')->set('part', 'available');
        // Outra pessoa altera a OS depois que a tela abriu: o gatilho do banco sobe a versao.
        ServiceOrder::query()->whereKey($os->id)->update(['expected_at' => now()->addDays(3)->format('Y-m-d H:i:sP')]);

        $t->call('approve')->assertHasErrors(['quote']);
        $t->call('refuse')->assertHasErrors(['quote']);
        expect(QuoteVersion::query()->findOrFail($v->id)->status)->toBe(QuoteStatus::Sent)
            ->and(ServiceOrder::query()->findOrFail($os->id)->status)->toBe(ServiceOrderStatus::AwaitingApproval);
    });
});

it('FASE 3: versao recusada nunca e valor faturado (D-04) - o valor cobrado da OS sem conserto e zero', function () {
    [$admin, , $v] = enviada();
    recusar($admin, $v);

    // Ponto registrado para a Fase 3: faturamento = valor recebido (D-04); quote recusada guarda total mas nao gera cobranca.
    expect(osAtual($v)->charged_base_amount)->toBeNull()->and(Q::recarregar($v)->status)->toBe(QuoteStatus::Refused);
});
