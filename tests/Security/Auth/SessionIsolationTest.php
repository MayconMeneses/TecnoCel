<?php

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Tests\Support\AuthFixture as A;
use Tests\Support\RlsFixture as F;

beforeEach(function () {
    A::isolarCache();
    $this->withoutMiddleware(PreventRequestForgery::class);
});

it('sessao real (sem actingAs) da loja certa chega ao painel: o contexto existe antes da autenticacao', function () {
    $user = A::usuario(F::LOJA_A);

    $this->withSession(A::sessaoDe($user))->get('/painel')->assertOk();

    expect(auth()->id())->toBe($user->id);
});

it('sessao com usuario da loja A e loja B na chave nao autentica ninguem (usuario nao e carregado no contexto errado)', function () {
    $userA = A::usuario(F::LOJA_A);
    $this->withSession([A::chaveDaSessao() => $userA->id, 'tenancy.store_id' => F::LOJA_B]);

    $this->get('/painel')->assertRedirect('/login');

    expect(auth()->check())->toBeFalse();
});

it('sessao de loja suspensa recebe 403 e perde a loja', function () {
    $user = A::usuario(A::SUSPENSA);
    $this->withSession(A::sessaoDe($user))->get('/painel')->assertForbidden();

    expect(session('tenancy.store_id'))->toBeNull();
});

it('sessao com usuario mas sem loja nao autentica (falha fechado)', function () {
    $user = A::usuario();
    $this->withSession([A::chaveDaSessao() => $user->id])->get('/painel')->assertRedirect('/login');
});

it('o desafio de MFA nao aceita usuario de outra loja', function () {
    $userA = A::usuario(F::LOJA_A);
    $segredo = A::ativarMfa($userA);

    $this->withSession(['login.id' => $userA->id, 'tenancy.store_id' => F::LOJA_B])
        ->post('/two-factor-challenge', ['code' => A::codigoAtual($segredo)])
        ->assertRedirect('/two-factor-challenge')
        ->assertSessionHasErrors();

    expect(auth()->check())->toBeFalse();
});

it('paginas de negocio exigem autenticacao', function () {
    $this->get('/painel')->assertRedirect('/login');
    $this->get('/conta/seguranca')->assertRedirect('/login');
    $this->get('/senha/trocar')->assertRedirect('/login');
});

it('a tela de login esquece a loja e o desafio pendentes de quem nao esta autenticado', function () {
    $this->withSession(['tenancy.store_id' => F::LOJA_A, 'login.id' => 1])->get('/login')->assertOk();

    expect(session('tenancy.store_id'))->toBeNull()
        ->and(session('login.id'))->toBeNull();
});
