<?php

use App\Domain\Identity\Enums\Role;
use App\Domain\Quotes\Actions\CreateQuoteDraft;
use App\Domain\Quotes\Actions\ReviseQuote;
use App\Domain\Quotes\Actions\SubmitQuote;
use App\Domain\Quotes\Actions\UpdateQuoteDraft;
use App\Livewire\Quotes\Editor;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\QuoteFixture as Q;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\TransitionFixture as X;

// SEC-005, DB-005 (parte orcamento): ID de outra loja responde 404 por HTTP, Livewire e Actions; IDs travados.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

it('HTTP: tela do orcamento de OS de outra loja responde 404; da propria loja, 200', function () {
    $ator = R::usuario([Role::Administrator]);
    $osA = Q::osEmDiagnostico();
    $osB = Q::osEmDiagnostico(F::LOJA_B);

    C::como($ator);
    $this->get('/ordens/'.$osB->public_id.'/orcamento')->assertNotFound();
    $this->get('/ordens/'.$osA->public_id.'/orcamento')->assertOk();
    $this->get('/ordens/'.$osA->id.'/orcamento')->assertNotFound();
});

it('Livewire: abrir o orcamento de OS de outra loja responde 404', function () {
    $ator = R::usuario([Role::Administrator]);
    $osB = Q::osEmDiagnostico(F::LOJA_B);

    F::em(F::LOJA_A, function () use ($ator, $osB): void {
        $this->actingAs($ator);
        Livewire::test(Editor::class, ['order' => $osB])->assertNotFound();
    });
});

it('Livewire: orderId, draftId e requestKey sao travados contra adulteracao pelo navegador', function () {
    $ator = R::usuario([Role::Administrator]);
    $osA = Q::osEmDiagnostico();
    $vB = Q::rascunho(X::admin(F::LOJA_B), Q::osEmDiagnostico(F::LOJA_B));
    Q::rascunho($ator, $osA);

    F::em(F::LOJA_A, function () use ($ator, $osA, $vB): void {
        $this->actingAs($ator);
        $tela = Livewire::test(Editor::class, ['order' => $osA]);
        expect(fn () => $tela->set('orderId', $osA->id + 1))->toThrow(CannotUpdateLockedPropertyException::class);
        expect(fn () => $tela->set('draftId', $vB->id))->toThrow(CannotUpdateLockedPropertyException::class);
        expect(fn () => $tela->set('requestKey', 'chave-adulterada-0000'))->toThrow(CannotUpdateLockedPropertyException::class);
    });
});

it('Actions: versao ou OS de outra loja nao existe para o ator (404), sem alterar nada', function () {
    $ator = X::admin();
    $osB = Q::osEmDiagnostico(F::LOJA_B);
    $adminB = X::admin(F::LOJA_B);
    $vB = Q::rascunho($adminB, $osB);
    $enviadaB = Q::enviar($adminB, Q::rascunho($adminB, Q::osEmDiagnostico(F::LOJA_B)));
    expect(Q::naLojaA(fn () => app(CreateQuoteDraft::class)->handle($ator, $osB->id)))->toThrow(ModelNotFoundException::class);
    expect(Q::naLojaA(fn () => app(UpdateQuoteDraft::class)->handle($ator, $vB->id, Q::dados())))->toThrow(ModelNotFoundException::class);
    expect(Q::naLojaA(fn () => app(SubmitQuote::class)->handle($ator, $vB->id, 1)))->toThrow(ModelNotFoundException::class);
    expect(Q::naLojaA(fn () => app(ReviseQuote::class)->handle($ator, $enviadaB->id, 1)))->toThrow(ModelNotFoundException::class);
    expect(Q::recarregar($vB)->status->value)->toBe('draft')->and(Q::recarregar($enviadaB)->status->value)->toBe('sent');
});
