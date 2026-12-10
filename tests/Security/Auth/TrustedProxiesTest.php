<?php

use Illuminate\Http\Middleware\TrustProxies;
use Tests\Support\AuthFixture as A;

// D-33 e D-34 (lote 6.6): atras do Caddy da VPS, o Laravel so aceita X-Forwarded-* de proxy confiavel. Sem
// TRUSTED_PROXIES (padrao), um cabecalho forjado nao muda o IP nem o esquema; com a faixa local, a conexao HTTPS e o
// IP real do cliente passam a valer (HSTS na resposta, limite por IP do cliente).
beforeEach(fn () => A::isolarCache());
afterEach(fn () => TrustProxies::flushState());

/**
 * Pedido que chega do proxy local (rede do Docker) dizendo que o cliente veio por HTTPS de 198.51.100.7.
 *
 * @return array<string, string>
 */
function pedidoViaProxy(): array
{
    return ['REMOTE_ADDR' => '172.18.0.1', 'HTTP_X_FORWARDED_FOR' => '198.51.100.7', 'HTTP_X_FORWARDED_PROTO' => 'https'];
}

it('sem TRUSTED_PROXIES o cabecalho forjado e ignorado: sem HSTS e o IP e o do remetente', function () {
    $r = $this->withServerVariables(pedidoViaProxy())->get('/login');

    $r->assertOk()->assertHeaderMissing('Strict-Transport-Security');
    expect(request()->ip())->toBe('172.18.0.1');
});

it('com a faixa local como proxy confiavel, vale o HTTPS do cliente (HSTS) e o IP real dele', function () {
    TrustProxies::at(['172.16.0.0/12']);

    $r = $this->withServerVariables(pedidoViaProxy())->get('/login');

    $r->assertOk()->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    expect(request()->ip())->toBe('198.51.100.7');
});

it('T-19: X-Forwarded-Prefix vindo de fora nao muda os links da pagina, mesmo por proxy confiavel', function () {
    TrustProxies::at(['172.16.0.0/12']);

    $r = $this->withServerVariables(pedidoViaProxy() + ['HTTP_X_FORWARDED_PREFIX' => '/site-falso'])->get('/login');

    $r->assertOk()->assertDontSee('site-falso');
});

it('o padrao do projeto nao confia em proxy nenhum (TRUSTED_PROXIES vazio no .env.example)', function () {
    $modelo = (string) file_get_contents(dirname(__DIR__, 3).'/.env.example');

    expect($modelo)->toContain("TRUSTED_PROXIES=\n");
});
