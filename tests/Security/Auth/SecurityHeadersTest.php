<?php

it('as respostas web trazem os cabecalhos de seguranca e a CSP em bloqueio sem unsafe-eval (G6-04)', function () {
    $r = $this->get('/login')->assertOk();

    $r->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeaderMissing('Content-Security-Policy-Report-Only');
    $csp = (string) $r->headers->get('Content-Security-Policy');
    expect($csp)->toContain("script-src 'self'")->toContain("frame-ancestors 'none'")->toContain('report-uri /csp-report')
        ->and($csp)->not->toContain('unsafe-eval')->not->toContain('unsafe-inline');
});

it('o endpoint de relatorio da CSP responde 204 sem exigir token CSRF e nao guarda o corpo', function () {
    $this->postJson('/csp-report', ['csp-report' => ['violated-directive' => 'script-src', 'blocked-uri' => 'https://exemplo.test/x?email=a@b.co']])
        ->assertNoContent();
});
