<?php

use Tests\Support\AuthFixture as A;

// D-36: a logomarca aparece abaixo do nome do produto quando existe public/brand/logo.{svg,png,webp}; sem arquivo, o
// espaco nao aparece. Os dois casos usam uma pasta publica temporaria, entao a logomarca real nao e tocada nem pula
// teste. O arquivo real e conferido a parte: SVG sem script, sem evento e sem endereco externo.
beforeEach(function () {
    A::isolarCache();
    $this->publicoReal = public_path();
    $this->publico = sys_get_temp_dir().'/tecnocel-logo-'.bin2hex(random_bytes(6));
    mkdir($this->publico.'/brand', 0775, true);
    symlink($this->publicoReal.'/build', $this->publico.'/build');   // o Vite le o manifest daqui
    app()->usePublicPath($this->publico);
});

afterEach(function () {
    app()->usePublicPath($this->publicoReal);
    array_map('unlink', glob($this->publico.'/brand/*') ?: []);
    rmdir($this->publico.'/brand');
    unlink($this->publico.'/build');
    rmdir($this->publico);
});

it('sem arquivo de logomarca o cabecalho nao mostra imagem', function () {
    $user = A::usuario();
    expect($this->actingAs($user)->withSession(A::sessaoDe($user))->get('/painel')->assertOk()->getContent())->not->toContain('data-logo')->not->toContain('<div class="sr-only">');
});

it('com brand/logo.svg a logomarca aparece abaixo do nome, com texto alternativo', function () {
    file_put_contents($this->publico.'/brand/logo.svg', '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><rect width="10" height="10"/></svg>');

    $user = A::usuario();
    $html = $this->actingAs($user)->withSession(A::sessaoDe($user))->get('/painel')->assertOk()->getContent();
    expect($html)->toContain('class="topo-logo" src="'.asset('brand/logo.svg').'"')
        ->toContain('alt="'.e(config('tecnocel.logo_alt')).'"')
        // Com logomarca, o nome do produto e da loja sai da tela e fica so para leitor de tela (pedido do dono).
        ->toContain('<div class="sr-only">');
});

it('a logomarca publicada existe sem fundo e os SVG publicados nao tem script, evento nem endereco externo', function () {
    // D-90: a logomarca do topo passou a ser PNG (a marca nova vem de imagem); precisa ter transparencia (RGBA).
    $logo = (string) file_get_contents($this->publicoReal.'/brand/logo.png');
    expect(substr($logo, 1, 3))->toBe('PNG')->and(ord($logo[25]))->toBe(6)->and(strlen($logo))->toBeLessThan(60_000);

    $arquivos = [...(glob($this->publicoReal.'/brand/*.svg') ?: []), $this->publicoReal.'/favicon.svg'];
    foreach ($arquivos as $arquivo) {
        $svg = (string) file_get_contents($arquivo);
        expect($svg)->toStartWith('<svg ')
            ->and($svg)->not->toContain('fill="#212020"')   // o fundo cinza da foto original nao volta
            ->and($svg)->not->toContain('<script')
            ->and(preg_match('/\son[a-z]+\s*=/i', $svg))->toBe(0)
            ->and(preg_match('/(href|src)\s*=|https?:\/\/(?!www\.w3\.org\/2000\/svg)/i', $svg))->toBe(0)
            ->and(strlen($svg))->toBeLessThan(150_000);
    }
});

it('a aba do navegador usa o simbolo da logomarca em todas as paginas, inclusive no login', function () {
    app()->usePublicPath($this->publicoReal);
    $html = $this->get('/login')->assertOk()->getContent();

    expect($html)->toContain('<link rel="icon" href="'.asset('favicon.svg').'" type="image/svg+xml">')
        ->toContain('<link rel="icon" href="'.asset('favicon.ico').'"')
        ->toContain('<link rel="apple-touch-icon" href="'.asset('apple-touch-icon.png').'">');
    foreach (['favicon.ico', 'apple-touch-icon.png'] as $arquivo) {
        expect(filesize($this->publicoReal.'/'.$arquivo))->toBeGreaterThan(1000)->toBeLessThan(60_000);
    }
    // D-90: o favicon SVG e o simbolo da marca redesenhado em vetor (quatro barras), por isso e pequeno.
    $svg = (string) file_get_contents($this->publicoReal.'/favicon.svg');
    expect($svg)->toStartWith('<svg ')->and(substr_count($svg, '<rect '))->toBe(4)->and(strlen($svg))->toBeLessThan(60_000)
        ->and($svg)->not->toContain('<script')->and(preg_match('/\son[a-z]+\s*=/i', $svg))->toBe(0);
});
