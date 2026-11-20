<?php

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Tests\Support\AuthFixture as A;

// D-37: o login sempre leva ao painel, mesmo quando a ultima pagina aberta antes do login era outra (por exemplo
// Usuarios, depois de a sessao expirar). O dono entrou e caiu direto em Usuarios.
beforeEach(function () {
    A::isolarCache();
    $this->withoutMiddleware(PreventRequestForgery::class);
});

it('quem tentou abrir Usuarios sem sessao entra pelo login e vai para o painel', function () {
    $user = A::usuario();

    $this->get(route('usuarios.index'))->assertRedirect('/login');
    expect(session('url.intended'))->toBe(route('usuarios.index'));

    $this->post('/login', ['email' => $user->email, 'password' => A::SENHA])->assertRedirect(route('painel'));
    expect(session()->has('url.intended'))->toBeFalse();
});

it('depois do desafio de MFA o destino tambem e o painel, nao a pagina pretendida', function () {
    $user = A::usuario();
    $segredo = A::ativarMfa($user);

    $this->withSession(['login.id' => $user->id, 'login.remember' => false, 'tenancy.store_id' => $user->store_id, 'url.intended' => route('usuarios.index')])
        ->post('/two-factor-challenge', ['code' => A::codigoAtual($segredo)])
        ->assertRedirect(route('painel'));
});
