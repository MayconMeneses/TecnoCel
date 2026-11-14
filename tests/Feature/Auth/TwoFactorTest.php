<?php

use App\Domain\Identity\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Tests\Support\AuthFixture as A;
use Tests\Support\RlsFixture as F;

beforeEach(function () {
    A::isolarCache();
    $this->withoutMiddleware(PreventRequestForgery::class);
});

/** Estado de sessao de quem passou pela senha e aguarda o desafio de MFA. */
/** @return array<string, mixed> */
function pendente(User $user): array
{
    return ['login.id' => $user->id, 'login.remember' => false, 'tenancy.store_id' => $user->store_id];
}

it('com MFA confirmado o login so segue para o desafio, sem autenticar', function () {
    $user = A::usuario();
    A::ativarMfa($user);

    $this->post('/login', ['email' => $user->email, 'password' => A::SENHA])->assertRedirect('/two-factor-challenge');

    expect(auth()->check())->toBeFalse();
    expect(collect(A::eventos(F::LOJA_A, 'mfa_challenged'))->where('user_id', $user->id))->toHaveCount(1);
});

it('codigo TOTP correto autentica, regenera a sessao e registra o login', function () {
    $user = A::usuario();
    $segredo = A::ativarMfa($user);
    $this->withSession(pendente($user));
    $antes = session()->getId();

    $this->post('/two-factor-challenge', ['code' => A::codigoAtual($segredo)])->assertRedirect('/painel');

    expect(auth()->id())->toBe($user->id)
        ->and(session()->getId())->not->toBe($antes);
    expect(collect(A::eventos(F::LOJA_A, 'login_succeeded'))->where('user_id', $user->id))->toHaveCount(1);
});

it('codigo TOTP errado e recusado e registrado', function () {
    $user = A::usuario();
    A::ativarMfa($user);
    $this->withSession(pendente($user));

    $this->post('/two-factor-challenge', ['code' => '000000'])->assertSessionHasErrors();

    expect(auth()->check())->toBeFalse();
    expect(collect(A::eventos(F::LOJA_A, 'mfa_failed'))->where('user_id', $user->id))->toHaveCount(1);
});

it('o mesmo codigo TOTP nao vale duas vezes na janela', function () {
    $user = A::usuario();
    $segredo = A::ativarMfa($user);
    $codigo = A::codigoAtual($segredo);

    $this->withSession(pendente($user))->post('/two-factor-challenge', ['code' => $codigo])->assertRedirect('/painel');
    $this->post('/logout');
    expect(auth()->check())->toBeFalse();

    $this->withSession(pendente($user))->post('/two-factor-challenge', ['code' => $codigo])->assertSessionHasErrors();
    expect(auth()->check())->toBeFalse();
});

it('codigo de recuperacao vale uma unica vez', function () {
    $user = A::usuario();
    A::ativarMfa($user);
    $codigo = A::recarregar($user)->recoveryCodes()[0];

    $this->withSession(pendente($user))->post('/two-factor-challenge', ['recovery_code' => $codigo])->assertRedirect('/painel');
    expect(collect(A::eventos(F::LOJA_A, 'mfa_recovery_code_used'))->where('user_id', $user->id))->toHaveCount(1);
    $this->post('/logout');

    $this->withSession(pendente($user))->post('/two-factor-challenge', ['recovery_code' => $codigo])->assertSessionHasErrors();
    expect(auth()->check())->toBeFalse()
        ->and(A::recarregar($user)->recoveryCodes())->not->toContain($codigo);
});

it('ativar o TOTP exige senha recente', function () {
    $user = A::usuario();
    $this->withSession(['tenancy.store_id' => $user->store_id, A::chaveDaSessao() => $user->id])->actingAs($user);

    $this->post('/user/two-factor-authentication')->assertRedirect('/user/confirm-password');

    expect(A::recarregar($user)->two_factor_secret)->toBeNull();
});

it('ativa e confirma o TOTP pelas rotas, mostra os codigos de recuperacao e registra os eventos', function () {
    $user = A::usuario();
    $this->withSession(A::sessaoDe($user))->actingAs($user);

    $this->post('/user/two-factor-authentication')->assertRedirect();
    $segredo = decrypt(A::recarregar($user)->two_factor_secret);
    expect(A::recarregar($user)->two_factor_confirmed_at)->toBeNull();

    $this->post('/user/confirmed-two-factor-authentication', ['code' => A::codigoAtual($segredo)])->assertRedirect();

    $recarregado = A::recarregar($user);
    expect($recarregado->hasConfirmedTwoFactor())->toBeTrue()
        ->and($recarregado->recoveryCodes())->toHaveCount(8);
    $this->get('/conta/seguranca')->assertOk()->assertSee('Códigos de recuperação');
    foreach (['mfa_enabled', 'mfa_confirmed'] as $tipo) {
        expect(collect(A::eventos(F::LOJA_A, $tipo))->where('user_id', $user->id))->toHaveCount(1);
    }
});
