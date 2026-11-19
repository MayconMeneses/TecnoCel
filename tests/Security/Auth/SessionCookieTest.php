<?php

use Tests\Support\AuthFixture as A;

// TM-09 (lote 6.1): o cookie de sessao sai com HttpOnly, SameSite=Lax e Secure. Secure e o padrao da configuracao:
// sem SESSION_SECURE_COOKIE o cookie so viaja por HTTPS.
beforeEach(fn () => A::isolarCache());

it('o cookie de sessao sai com HttpOnly, SameSite=Lax e Secure', function () {
    $cookie = $this->get('/login')->assertOk()->getCookie(config('session.cookie'), false);

    expect($cookie)->not->toBeNull()
        ->and($cookie->isHttpOnly())->toBeTrue()
        ->and($cookie->getSameSite())->toBe('lax')
        ->and($cookie->isSecure())->toBeTrue();
});

it('Secure e o padrao quando a variavel falta, e o modelo .env.example o liga de forma explicita', function () {
    $config = (string) file_get_contents(dirname(__DIR__, 3).'/config/session.php');
    $modelo = file(dirname(__DIR__, 3).'/.env.example', FILE_IGNORE_NEW_LINES);

    expect($config)->toContain("env('SESSION_SECURE_COOKIE', true)")
        ->and($modelo)->toContain('SESSION_SECURE_COOKIE=true');
});
