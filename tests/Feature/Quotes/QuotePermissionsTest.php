<?php

use App\Domain\Identity\Enums\Role;
use App\Domain\Quotes\Actions\CreateQuoteDraft;
use App\Domain\Quotes\Actions\ReviseQuote;
use App\Domain\Quotes\Actions\SubmitQuote;
use App\Domain\Quotes\Actions\UpdateQuoteDraft;
use App\Domain\ServiceOrders\Enums\ServiceOrderTransition;
use Illuminate\Auth\Access\AuthorizationException;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\QuoteFixture as Q;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\TransitionFixture as X;

// PERMISSIONS_MATRIX secao 5 (quote.draft, quote.view, quote.send, quote.revise): ADM e ATD sim; TEC nao. Tecnico nao ve valores (G-17).
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

it('administrador e atendente fazem o ciclo completo: rascunho, envio e revisao', function (Role $papel) {
    $ator = R::usuario([$papel]);
    $os = Q::osEmDiagnostico();
    $v1 = Q::enviar($ator, Q::rascunho($ator, $os));
    $v2 = Q::revisar($ator, $v1);

    expect($v2->number)->toBe(2);
})->with([Role::Administrator, Role::Attendant]);

it('tecnico nao cria, edita, envia nem revisa orcamento, mesmo na OS atribuida a ele', function () {
    $admin = X::admin();
    $os = Q::osEmDiagnostico();
    $tec = X::tecnico();
    $atribuida = X::os(F::LOJA_A, $tec);
    $atribuida = X::agir($tec, $atribuida, ServiceOrderTransition::StartDiagnosis);
    $v = Q::rascunho($admin, $os);
    expect(Q::naLojaA(fn () => app(CreateQuoteDraft::class)->handle($tec, $atribuida->id)))->toThrow(AuthorizationException::class);
    expect(Q::naLojaA(fn () => app(UpdateQuoteDraft::class)->handle($tec, $v->id, Q::dados())))->toThrow(AuthorizationException::class);
    expect(Q::naLojaA(fn () => app(SubmitQuote::class)->handle($tec, $v->id, 1)))->toThrow(AuthorizationException::class);
    $enviada = Q::enviar($admin, $v);
    expect(Q::naLojaA(fn () => app(ReviseQuote::class)->handle($tec, $enviada->id, 1)))->toThrow(AuthorizationException::class);
    expect($tec->can('view', Q::recarregar($enviada)))->toBeFalse();
});

it('HTTP: tecnico recebe 403 na tela do orcamento; administrador e atendente, 200', function () {
    $os = Q::osEmDiagnostico();
    $tec = X::tecnico();
    X::os(F::LOJA_A, $tec);
    C::como($tec);
    $this->get('/ordens/'.$os->public_id.'/orcamento')->assertForbidden();

    foreach ([Role::Administrator, Role::Attendant] as $papel) {
        C::como(R::usuario([$papel]));
        $this->get('/ordens/'.$os->public_id.'/orcamento')->assertOk()->assertSee('Orçamento da ordem');
    }
});

it('visitante sem sessao e levado ao login', function () {
    $os = Q::osEmDiagnostico();

    $this->get('/ordens/'.$os->public_id.'/orcamento')->assertRedirect();
});
