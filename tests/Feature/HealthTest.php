<?php

// Smoke (G1-05): rota de saude responde 200 e o ambiente de teste roda sem debug (SEC-023).
it('responde 200 na rota de saude', function () {
    $this->get('/up')->assertOk();
});

it('roda sem debug e sem vazar detalhes em erro 404', function () {
    expect(config('app.debug'))->toBeFalse();

    $resposta = $this->get('/rota-que-nao-existe');
    $resposta->assertNotFound();
    expect($resposta->getContent())->not->toContain('vendor/laravel')->not->toContain('Stack trace');
});

it('usa o nome do produto vindo da configuracao central', function () {
    expect(config('tecnocel.name'))->toBe('Tecnocel')
        ->and(config('app.name'))->toBe('Tecnocel');
});

it('exibe a pagina inicial com o nome do produto', function () {
    $this->get('/')->assertOk()->assertSee('Tecnocel');
});
