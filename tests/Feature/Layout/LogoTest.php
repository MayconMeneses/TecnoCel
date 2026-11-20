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
    expect($this->get('/login')->assertOk()->getContent())->not->toContain('data-logo');
});

it('com brand/logo.svg a logomarca aparece abaixo do nome, com texto alternativo', function () {
    file_put_contents($this->publico.'/brand/logo.svg', '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><rect width="10" height="10"/></svg>');

    $html = $this->get('/login')->assertOk()->getContent();
    expect($html)->toContain('class="topo-logo" src="'.asset('brand/logo.svg').'"')
        ->toContain('alt="'.e(config('tecnocel.logo_alt')).'"');
});

it('a logomarca publicada e um SVG sem script, sem evento e sem endereco externo', function () {
    $svg = file_get_contents($this->publicoReal.'/brand/logo.svg');

    expect($svg)->toStartWith('<svg ')
        ->and($svg)->not->toContain('<script')
        ->and(preg_match('/\son[a-z]+\s*=/i', $svg))->toBe(0)
        ->and(preg_match('/(href|src)\s*=|https?:\/\/(?!www\.w3\.org\/2000\/svg)/i', $svg))->toBe(0)
        ->and(strlen($svg))->toBeLessThan(150_000);
});
