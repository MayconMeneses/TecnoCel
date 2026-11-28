<?php

use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\RoleFixture as R;
use Tests\Support\TransitionFixture as X;

// D-69: instalar pelo navegador. O manifesto e publico, sem dado de loja, com o nome do produto da config, janela
// propria, inicio no painel e os icones de 192 e 512 px (um de mascara); toda pagina aponta para ele.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

it('o manifesto traz nome, inicio, janela propria e os icones que existem', function () {
    $r = $this->get('/manifest.webmanifest')->assertOk()->assertHeader('Content-Type', 'application/manifest+json');
    /** @var array{name: string, start_url: string, display: string, icons: list<array{sizes: string, purpose: string}>} $m */
    $m = $r->json();

    expect($m['name'])->toBe(config('tecnocel.name'))->and($m['start_url'])->toBe('/painel')->and($m['display'])->toBe('standalone')
        ->and(array_column($m['icons'], 'sizes'))->toBe(['192x192', '512x512', '512x512'])
        ->and(array_column($m['icons'], 'purpose'))->toBe(['any', 'any', 'maskable']);
    foreach (['icon-192.png' => 192, 'icon-512.png' => 512, 'icon-maskable-512.png' => 512] as $arquivo => $lado) {
        $info = getimagesize(public_path('brand/'.$arquivo));
        expect($info)->not->toBeFalse()->and([$info[0], $info[1], $info['mime']])->toBe([$lado, $lado, 'image/png']);
    }
    expect((string) $r->getContent())->not->toContain('store');
});

it('o painel e o login apontam para o manifesto e o painel ensina a instalar', function () {
    $this->get('/login')->assertOk()->assertSee('rel="manifest"', false);
    C::como(X::admin());
    $this->get('/painel')->assertOk()->assertSee('<link rel="manifest" href="'.route('manifesto').'">', false)->assertSeeHtml('data-instalar-app');
});
