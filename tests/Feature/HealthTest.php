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

it('o endereco inicial leva o visitante ao login, com o nome do produto uma vez no titulo', function () {
    $this->get('/')->assertRedirect(route('login'));
    $this->get('/login')->assertOk()->assertSee('<title>Entrar · Tecnocel</title>', false);
});

it('endereco inexistente mostra o 404 em portugues com a marca', function () {
    $this->get('/endereco-que-nao-existe')->assertNotFound()
        ->assertSee('<title>Página não encontrada · Tecnocel</title>', false)
        ->assertSee('Voltar ao início')
        ->assertDontSee('Not Found');
});
