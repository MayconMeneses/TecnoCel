<?php

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Tests\Support\AuthFixture as A;
use Tests\Support\RlsFixture as F;

// TM-02 (lote 6.1): o desafio do TOTP tem o mesmo limite do login (5 por minuto por usuario); excedido, 429 e evento,
// e nem o codigo certo passa.
beforeEach(function () {
    A::isolarCache();
    $this->withoutMiddleware(PreventRequestForgery::class);
});

it('a sexta tentativa de TOTP no mesmo minuto recebe 429, gera evento e nao autentica nem com o codigo certo', function () {
    $user = A::usuario();
    $segredo = A::ativarMfa($user);
    $pendente = ['login.id' => $user->id, 'login.remember' => false, 'tenancy.store_id' => $user->store_id];
    $mfa = fn () => collect(A::eventos(F::LOJA_A, 'login_throttled'))->filter(fn ($e) => (json_decode($e->context, true)['scope'] ?? null) === 'mfa')->count();
    $antes = $mfa();

    foreach (range(1, 5) as $i) {
        $this->withSession($pendente)->post('/two-factor-challenge', ['code' => '00000'.$i])->assertSessionHasErrors();
    }
    $this->withSession($pendente)->post('/two-factor-challenge', ['code' => A::codigoAtual($segredo)])->assertStatus(429);

    expect(auth()->check())->toBeFalse()
        ->and($mfa())->toBe($antes + 1);
});
