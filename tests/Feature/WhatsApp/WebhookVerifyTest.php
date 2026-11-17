<?php

use Illuminate\Http\Response;
use Illuminate\Testing\TestResponse;
use Tests\Support\PlatformFixture as P;
use Tests\Support\WebhookFixture as W;

// SEC-030: GET de verificacao da Meta (hub.mode, hub.verify_token, hub.challenge).
beforeEach(fn () => W::configurar());

/**
 * @param  array<string, string>  $q
 * @return TestResponse<Response>
 */
function verificar(array $q): TestResponse
{
    return test()->get('/webhooks/whatsapp?'.http_build_query($q));
}

it('devolve o challenge em texto puro quando o verify token confere', function () {
    $r = verificar(['hub.mode' => 'subscribe', 'hub.verify_token' => W::VERIFY, 'hub.challenge' => '1158201444']);

    $r->assertOk();
    expect($r->getContent())->toBe('1158201444')
        ->and($r->headers->get('Content-Type'))->toContain('text/plain')
        ->and($r->headers->get('X-Content-Type-Options'))->toBe('nosniff');
});

it('responde 403 sem corpo com token errado, modo errado ou parametros ausentes', function () {
    foreach ([
        ['hub.mode' => 'subscribe', 'hub.verify_token' => 'errado', 'hub.challenge' => '1'],
        ['hub.mode' => 'unsubscribe', 'hub.verify_token' => W::VERIFY, 'hub.challenge' => '1'],
        ['hub.mode' => 'subscribe', 'hub.challenge' => '1'],
        ['hub.mode' => 'subscribe', 'hub.verify_token' => W::VERIFY],
        [],
    ] as $q) {
        $r = verificar($q);
        $r->assertForbidden();
        expect($r->getContent())->toBe('');
    }
});

it('nao reflete challenge com marcacao (sem XSS refletido)', function () {
    verificar(['hub.mode' => 'subscribe', 'hub.verify_token' => W::VERIFY, 'hub.challenge' => '<script>alert(1)</script>'])->assertForbidden();
});

it('sem verify token configurado ou com o valor de modelo, recusa ate o token igual ao modelo', function () {
    foreach ([null, '', 'CHANGE_ME_WHATSAPP_VERIFY_TOKEN'] as $valor) {
        config(['whatsapp.webhook.verify_token' => $valor]);
        verificar(['hub.mode' => 'subscribe', 'hub.verify_token' => (string) $valor, 'hub.challenge' => '1'])->assertForbidden();
    }
});

it('a verificacao recusada vira security_event webhook_invalid sem o token informado', function () {
    if (! P::donoDisponivel()) {
        $this->markTestSkipped('BLOCKED: conexao do dono so existe no servico platform.');
    }
    $antes = count(P::eventos(fn ($e) => $e->type === 'webhook_invalid'));
    verificar(['hub.mode' => 'subscribe', 'hub.verify_token' => 'tentativa-secreta-xyz', 'hub.challenge' => '1'])->assertForbidden();

    $novos = array_slice(P::eventos(fn ($e) => $e->type === 'webhook_invalid'), $antes);
    expect($novos)->toHaveCount(1)
        ->and($novos[0]->store_id)->toBeNull()
        ->and($novos[0]->context)->not->toContain('tentativa-secreta-xyz')->and($novos[0]->context)->toContain('verify_failed');
});
