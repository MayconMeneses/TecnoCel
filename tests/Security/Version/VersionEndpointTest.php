<?php

use Livewire\Livewire;
use Tests\Support\AuthFixture as A;

// REQ-D05, QA-D05, SECURITY_BASELINE 7a: endpoint publico de versao.
beforeEach(function () {
    A::isolarCache();
    Livewire::flushState(); // um teste de tela anterior deixa ligada a marca estatica que proibe cache na resposta seguinte
    config(['tecnocel.version' => '2026.11.14-a1']);
});

it('devolve so o numero da versao, em texto puro, sem sessao nem cookie', function () {
    $r = $this->get('/versao')->assertOk();

    expect($r->getContent())->toBe('2026.11.14-a1')
        ->and($r->headers->get('Content-Type'))->toStartWith('text/plain')
        ->and($r->headers->get('X-Content-Type-Options'))->toBe('nosniff')
        ->and($r->headers->get('Cache-Control'))->toContain('max-age=30')
        ->and($r->headers->getCookies())->toBe([])
        ->and($r->headers->has('Set-Cookie'))->toBeFalse();
});

it('so aceita GET e ignora qualquer entrada do usuario', function () {
    $this->post('/versao')->assertStatus(405);
    $this->get('/versao?versao=hack&v=1')->assertOk()->assertSee('2026.11.14-a1', false);
});

it('remove caracteres fora do padrao da versao configurada', function () {
    config(['tecnocel.version' => "1.0<script>\n"]);

    expect($this->get('/versao')->getContent())->toBe('1.0script');
});

it('aplica limite de taxa por IP (300 por minuto por padrao, D-33)', function () {
    $limite = (int) config('tecnocel.version_rate_per_minute');
    expect($limite)->toBe(300);
    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.77']);
    for ($i = 0; $i < $limite; $i++) {
        $this->get('/versao')->assertOk();
    }

    $this->get('/versao')->assertStatus(429);
});
