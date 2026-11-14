<?php

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\DB;
use Tests\Support\AuthFixture as A;
use Tests\Support\PlatformFixture;
use Tests\Support\RlsFixture as F;

beforeEach(function () {
    A::isolarCache();
    $this->withoutMiddleware(PreventRequestForgery::class);
});

it('eventos de login e falha nao gravam senha, e-mail nem IP em claro', function () {
    $user = A::usuario();
    $this->post('/login', ['email' => $user->email, 'password' => 'errada-'.bin2hex(random_bytes(4))]);
    $this->post('/login', ['email' => 'fantasma'.bin2hex(random_bytes(3)).'@teste.local', 'password' => 'x']);

    $eventos = F::em(F::LOJA_A, fn () => DB::table('security_events')->where('user_id', $user->id)->get()->all());
    expect($eventos)->not->toBeEmpty();
    $texto = json_encode($eventos, JSON_THROW_ON_ERROR);
    expect($texto)->not->toContain($user->email)
        ->and($texto)->not->toContain(A::SENHA)
        ->and($texto)->not->toContain('127.0.0.1')
        ->and($texto)->toContain('subject_hash');
    foreach ($eventos as $e) {
        expect($e->ip)->toBeNull()->and($e->user_agent)->toBeNull();
    }
});

it('falha de usuario inexistente fica sem loja e sem e-mail', function () {
    if (! PlatformFixture::donoDisponivel()) {
        $this->markTestSkipped('NOT_RUN: precisa da conexao do dono (servico platform).');
    }
    $email = 'fantasma'.bin2hex(random_bytes(3)).'@teste.local';
    $this->post('/login', ['email' => $email, 'password' => 'x']);

    $achados = PlatformFixture::eventos(fn ($e) => $e->type === 'login_failed' && $e->store_id === null);
    expect($achados)->not->toBeEmpty()
        ->and(json_encode($achados))->not->toContain($email);
});
