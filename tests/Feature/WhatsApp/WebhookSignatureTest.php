<?php

use App\Domain\WhatsApp\Jobs\ProcessWebhookEvent;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\Support\PlatformFixture as P;
use Tests\Support\RlsFixture as F;
use Tests\Support\WebhookFixture as W;

// SEC-030 / SEC-M06: assinatura X-Hub-Signature-256 sobre o corpo bruto, em tempo constante.
beforeEach(function () {
    W::configurar();
    Queue::fake();
});

it('assinatura valida: 200, evento gravado na loja certa e job enfileirado com a loja', function () {
    $m = W::mensagem(F::LOJA_A);

    W::enviar($m['account']->phone_number_id, [W::status($m['wamid'], 'delivered')])->assertOk();

    $e = W::eventosPorWamid($m['wamid']);
    expect($e)->toHaveCount(1)->and((int) $e[0]->store_id)->toBe(F::LOJA_A)->and($e[0]->event_type)->toBe('status')->and($e[0]->processed_at)->toBeNull();
    Queue::assertPushed(ProcessWebhookEvent::class, fn ($j) => $j->storeId() === F::LOJA_A);
});

it('assinatura ausente, errada, malformada ou de corpo alterado: 403, nada gravado e nada enfileirado', function () {
    $m = W::mensagem(F::LOJA_A);
    $body = W::body($m['account']->phone_number_id, [W::status($m['wamid'], 'read')]);
    $alterado = str_replace('read', 'sent', $body);

    foreach ([
        W::post($body, null),
        W::post($body, W::sign($body, 'outro-segredo')),
        W::post($body, 'sha256=zzzz'),
        W::post($body, hash_hmac('sha256', $body, W::SECRET)),
        W::post($alterado, W::sign($body)),
    ] as $r) {
        $r->assertForbidden();
        expect($r->getContent())->toBe('');
    }
    expect(W::eventosPorWamid($m['wamid']))->toBe([]);
    Queue::assertNothingPushed();
});

it('sem app secret configurado (vazio ou valor de modelo) recusa ate HMAC calculado com a chave vazia', function () {
    $m = W::mensagem(F::LOJA_A);
    $body = W::body($m['account']->phone_number_id, [W::status($m['wamid'], 'read')]);
    foreach ([null, '', 'CHANGE_ME_WHATSAPP_APP_SECRET'] as $valor) {
        config(['whatsapp.webhook.app_secret' => $valor]);
        W::post($body, 'sha256='.hash_hmac('sha256', $body, (string) $valor))->assertForbidden();
    }
    expect(W::eventosPorWamid($m['wamid']))->toBe([]);
});

it('o evento invalido vai para security_events (webhook_invalid) sem corpo, segredo nem assinatura', function () {
    if (! P::donoDisponivel()) {
        $this->markTestSkipped('BLOCKED: conexao do dono so existe no servico platform.');
    }
    $antes = count(P::eventos(fn ($e) => $e->type === 'webhook_invalid'));
    $wamid = W::wamid();
    $body = W::body('123456789012', [W::status($wamid, 'read')]);
    $assinatura = W::sign($body, 'segredo-invasor-ficticio');
    W::post($body, $assinatura)->assertForbidden();
    W::post($body, null)->assertForbidden();

    $novos = array_slice(P::eventos(fn ($e) => $e->type === 'webhook_invalid'), $antes);
    expect($novos)->toHaveCount(2)->and($novos[0]->severity)->toBe('warning')->and($novos[0]->store_id)->toBeNull();
    foreach ($novos as $n) {
        expect($n->context)->not->toContain($wamid)->and($n->context)->not->toContain('segredo-invasor')
            ->and($n->context)->not->toContain(W::SECRET)->and($n->context)->not->toContain(substr($assinatura, 7, 20))->and($n->context)->not->toContain('5585');
    }
    expect($novos[0]->context)->toContain('mismatch')->and($novos[1]->context)->toContain('missing');
});

it('corpo assinado mas que nao e JSON do WhatsApp responde 400 sem gravar', function () {
    foreach (['nao-e-json', '{"object":"outra_coisa"}', '[]'] as $corpo) {
        W::post($corpo)->assertStatus(400);
    }
    Queue::assertNothingPushed();
});

it('corpo acima do limite responde 413 antes de qualquer calculo', function () {
    config(['whatsapp.webhook.max_body_bytes' => 2048]);

    W::post(str_repeat('a', 4000))->assertStatus(413);
});

it('itens invalidos dentro de um lote assinado sao descartados sem erro', function () {
    $m = W::mensagem(F::LOJA_A);
    $bom = W::status($m['wamid'], 'delivered');

    W::enviar($m['account']->phone_number_id, [
        ['id' => 'x', 'status' => 'delivered', 'timestamp' => '1'], ['id' => $m['wamid'], 'status' => 'inventado', 'timestamp' => '1'],
        ['id' => $m['wamid'], 'status' => 'read', 'timestamp' => 'abc'], 'texto', $bom,
    ])->assertOk();

    expect(W::eventosPorWamid($m['wamid']))->toHaveCount(1);
});

it('a rota nao usa sessao nem cookie e nenhuma chamada HTTP real e feita', function () {
    Http::fake();
    $m = W::mensagem(F::LOJA_A);

    $r = W::enviar($m['account']->phone_number_id, [W::status($m['wamid'], 'sent')]);

    $r->assertOk();
    expect($r->headers->getCookies())->toBe([]);
    Http::assertNothingSent();
});
