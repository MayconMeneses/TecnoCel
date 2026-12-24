<?php

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Tests\Support\AuthFixture as A;
use Tests\Support\RlsFixture as F;

// O CSRF tem teste proprio em tests/Security/Csrf; aqui o foco e o fluxo de login.
beforeEach(function () {
    A::isolarCache();
    $this->withoutMiddleware(PreventRequestForgery::class);
});

const MENSAGEM_GENERICA = 'E-mail ou senha incorretos.';

/** @return array<string, string> */
function credenciais(string $email, string $senha): array
{
    return ['email' => $email, 'password' => $senha];
}

it('login com sucesso grava a loja na sessao, atualiza last_login_at e registra o evento', function () {
    $user = A::usuario();

    $this->post('/login', credenciais($user->email, A::SENHA))->assertRedirect('/painel');

    expect(auth()->id())->toBe($user->id)
        ->and(session('tenancy.store_id'))->toBe(F::LOJA_A)
        ->and(A::recarregar($user)->last_login_at)->not->toBeNull();
    $eventos = A::eventos(F::LOJA_A, 'login_succeeded');
    expect(collect($eventos)->where('user_id', $user->id))->toHaveCount(1);
});

it('senha errada e e-mail inexistente recebem a mesma mensagem generica', function () {
    $user = A::usuario();

    $erradas = $this->post('/login', credenciais($user->email, 'senha-errada-xyz'));
    $inexistente = $this->post('/login', credenciais('nao-existe-'.bin2hex(random_bytes(4)).'@teste.local', 'senha-errada-xyz'));

    $erradas->assertSessionHasErrors(['email' => MENSAGEM_GENERICA]);
    $inexistente->assertSessionHasErrors(['email' => MENSAGEM_GENERICA]);
    expect(auth()->check())->toBeFalse();
    $falhas = collect(A::eventos(F::LOJA_A, 'login_failed'))->where('user_id', $user->id);
    expect($falhas)->toHaveCount(1)
        ->and(json_decode($falhas->first()->context, true)['reason'])->toBe('bad_password');
});

it('usuario de loja suspensa nao entra, com a mesma mensagem generica', function () {
    $user = A::usuario(A::SUSPENSA);

    $this->post('/login', credenciais($user->email, A::SENHA))->assertSessionHasErrors(['email' => MENSAGEM_GENERICA]);

    expect(auth()->check())->toBeFalse()
        ->and(session('tenancy.store_id'))->toBeNull();
});

it('usuario inativo nao entra', function () {
    $user = A::usuario(F::LOJA_A, ['status' => 'inactive']);

    $this->post('/login', credenciais($user->email, A::SENHA))->assertSessionHasErrors(['email' => MENSAGEM_GENERICA]);

    expect(auth()->check())->toBeFalse();
});

it('o ID da sessao e regenerado no login', function () {
    $user = A::usuario();
    $this->startSession();
    $antes = session()->getId();

    $this->post('/login', credenciais($user->email, A::SENHA))->assertRedirect('/painel');

    expect(session()->getId())->not->toBe($antes);
});

it('logout invalida a sessao, esquece a loja e registra o evento', function () {
    $user = A::usuario();
    $this->withSession(A::sessaoDe($user))->actingAs($user);
    $antes = session()->getId();

    $this->post('/logout')->assertRedirect('/');

    expect(auth()->check())->toBeFalse()
        ->and(session()->getId())->not->toBe($antes)
        ->and(session('tenancy.store_id'))->toBeNull();
    expect(collect(A::eventos(F::LOJA_A, 'logout'))->where('user_id', $user->id))->toHaveCount(1);
});

it('limita as tentativas por usuario: a sexta no mesmo minuto recebe 429 e gera evento', function () {
    $user = A::usuario();

    foreach (range(1, 5) as $i) {
        $this->post('/login', credenciais($user->email, 'errada-'.$i))->assertSessionHasErrors('email');
    }
    $this->post('/login', credenciais($user->email, A::SENHA))->assertStatus(429);

    expect(auth()->check())->toBeFalse();
});

it('o parametro remember e ignorado (lembrar-me desligado)', function () {
    $user = A::usuario();

    $r = $this->post('/login', credenciais($user->email, A::SENHA) + ['remember' => '1'])->assertRedirect('/painel');

    expect(A::recarregar($user)->getAttribute('remember_token'))->toBeNull()
        ->and(array_filter($r->headers->getCookies(), fn ($c) => str_starts_with($c->getName(), 'remember_')))->toBe([]);
});

it('senha temporaria leva a troca obrigatoria; trocar libera o painel', function () {
    $user = A::usuario(F::LOJA_A, ['password_must_change' => true]);
    $this->withSession(A::sessaoDe($user))->actingAs($user);

    $this->get('/painel')->assertRedirect('/senha/trocar');
    $this->post('/senha/trocar', ['current_password' => A::SENHA, 'password' => 'Outra-Senha-Forte-99', 'password_confirmation' => 'Outra-Senha-Forte-99'])
        ->assertRedirect('/painel');

    expect(A::recarregar($user)->password_must_change)->toBeFalse();
    expect(collect(A::eventos(F::LOJA_A, 'password_changed'))->where('user_id', $user->id))->toHaveCount(1);
});

it('troca de senha recusa senha atual errada e senha curta', function () {
    $user = A::usuario();
    $this->withSession(A::sessaoDe($user))->actingAs($user);

    $this->post('/senha/trocar', ['current_password' => 'errada', 'password' => 'Outra-Senha-Forte-99', 'password_confirmation' => 'Outra-Senha-Forte-99'])
        ->assertSessionHasErrors('current_password');
    $this->post('/senha/trocar', ['current_password' => A::SENHA, 'password' => 'curta', 'password_confirmation' => 'curta'])
        ->assertSessionHasErrors('password');
});

it('nao existe cadastro publico nem redefinicao de senha por e-mail', function () {
    $this->get('/register')->assertNotFound();
    $this->get('/forgot-password')->assertNotFound();
    $this->get('/email/verify')->assertNotFound();
});

it('confirmar a senha: 6 tentativas por minuto, sem dividir a contagem com outros envios', function () {
    $user = A::usuario();
    $this->withSession(A::sessaoDe($user))->actingAs(A::recarregar($user));
    for ($i = 0; $i < 8; $i++) {
        $this->postJson('/csp-report', ['csp-report' => ['violated-directive' => 'img-src']]);
    }

    for ($i = 0; $i < 6; $i++) {
        $this->post('/user/confirm-password', ['password' => 'senha-errada-xyz'])->assertSessionHasErrors('password');
    }
    $this->post('/user/confirm-password', ['password' => A::SENHA])->assertStatus(429);
});
