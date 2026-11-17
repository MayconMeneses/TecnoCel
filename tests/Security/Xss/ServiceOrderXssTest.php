<?php

use App\Livewire\ServiceOrders\Index;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;

// SEC (XSS): todo campo livre da OS e dado do usuario e sai escapado em lista, detalhe, historico e formulario.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

it('campos livres com HTML saem escapados na lista, no detalhe e no historico do cliente', function () {
    $ator = S::atendente();
    $cliente = C::criar(F::LOJA_A, '<script>alert("nome")</script>Xss'.bin2hex(random_bytes(2)));
    $os = S::criar(F::LOJA_A, [
        'brand' => '<b>MarcaXss</b>', 'model' => '<img src=x onerror=alert(1)>', 'color' => '<i>cor</i>',
        'physical' => '<script>alert("fisica")</script>', 'accessories' => '"><svg onload=alert(2)>', 'defect' => "<script>alert('defeito')</script>",
    ], $cliente, $ator);
    C::como($ator);

    foreach (['/ordens/'.$os->public_id, '/ordens', '/clientes/'.$cliente->public_id] as $url) {
        $html = $this->get($url)->assertOk()->getContent();
        expect($html)->not->toContain('<script>alert')->not->toContain('<img src=x onerror')->not->toContain('<svg onload')->not->toContain('<b>MarcaXss');
    }
    $detalhe = $this->get('/ordens/'.$os->public_id)->getContent();
    expect($detalhe)->toContain('&lt;b&gt;MarcaXss&lt;/b&gt;')->toContain('&lt;img src=x onerror=alert(1)&gt;')
        ->toContain('&lt;script&gt;alert(&quot;fisica&quot;)&lt;/script&gt;')->toContain('&quot;&gt;&lt;svg onload=alert(2)&gt;');
});

it('a busca com HTML nao reflete script na tela da lista', function () {
    $ator = S::atendente();

    F::em(F::LOJA_A, function () use ($ator): void {
        $this->actingAs($ator);
        Livewire::test(Index::class)->set('search', '<script>alert(9)</script>')->assertDontSeeHtml('<script>alert(9)');
    });
});
