<?php

use Tests\Support\AuthFixture as A;

// SEC-D10 (parcial): rotas que mudam estado recusam requisicao sem token CSRF valido (419).

it('login, logout, troca de senha e acoes do TOTP recusam POST sem token CSRF', function () {
    $user = A::usuario();
    $this->withSession(A::sessaoDe($user))->actingAs($user);

    foreach (['/login', '/logout', '/senha/trocar', '/two-factor-challenge', '/user/two-factor-authentication', '/user/confirmed-two-factor-authentication', '/user/two-factor-recovery-codes'] as $rota) {
        $this->post($rota, [])->assertStatus(419);
    }
    $this->delete('/user/two-factor-authentication')->assertStatus(419);
});

it('o login com token CSRF valido segue o fluxo normal', function () {
    $user = A::usuario();
    $this->withSession(['_token' => 'token-de-teste'])
        ->post('/login', ['_token' => 'token-de-teste', 'email' => $user->email, 'password' => A::SENHA])
        ->assertRedirect('/painel');
});
