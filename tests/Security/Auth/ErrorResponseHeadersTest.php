<?php

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Tests\Support\AuthFixture as A;
use Tests\Support\EnforcedRequestForgery;

// Lote 6.2 (ZAP 10038 e 90004): respostas de erro, que nao passam pelo grupo web, tambem levam a CSP em bloqueio e o
// isolamento de origem.
beforeEach(fn () => A::isolarCache());

it('404 sem rota, 419 de formulario vencido e a pagina de login trazem a CSP e o isolamento de origem', function () {
    $this->app->bind(PreventRequestForgery::class, EnforcedRequestForgery::class);

    foreach ([$this->get('/nao-existe-'.bin2hex(random_bytes(3))), $this->post('/login', []), $this->get('/login')] as $r) {
        expect((string) $r->headers->get('Content-Security-Policy'))->toContain("frame-ancestors 'none'")
            ->and($r->headers->get('X-Content-Type-Options'))->toBe('nosniff')
            ->and($r->headers->get('Cross-Origin-Opener-Policy'))->toBe('same-origin')
            ->and($r->headers->get('Cross-Origin-Embedder-Policy'))->toBe('require-corp')
            ->and($r->headers->get('Cross-Origin-Resource-Policy'))->toBe('same-origin');
    }
    expect($this->get('/nao-existe-x')->getStatusCode())->toBe(404)
        ->and($this->post('/login', [])->getStatusCode())->toBe(419);
});
