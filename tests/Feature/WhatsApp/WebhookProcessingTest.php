<?php

use App\Domain\WhatsApp\Jobs\ProcessWebhookEvent;
use App\Domain\WhatsApp\Webhook\StatusProgression;
use Illuminate\Support\Facades\Queue;
use Tests\Support\AuthFixture;
use Tests\Support\RlsFixture as F;
use Tests\Support\WebhookFixture as W;
use Tests\Support\WhatsAppFixture;

// SEC-M06 / DB-010: idempotencia, ordem dos estados, loja desconhecida e isolamento. A fila de teste e sync:
// o job roda no commit do POST, com o contexto da loja aberto pelo middleware do job.
beforeEach(fn () => W::configurar());

it('delivered atualiza a mensagem da loja e marca o evento como processado', function () {
    $m = W::mensagem(F::LOJA_A);
    $t = time() - 50;

    W::enviar($m['account']->phone_number_id, [W::status($m['wamid'], 'delivered', $t)])->assertOk();

    $msg = W::msg(F::LOJA_A, $m['id']);
    expect($msg->status)->toBe('delivered')->and($msg->delivered_at)->not->toBeNull();
    $e = W::eventosPorWamid($m['wamid']);
    expect($e[0]->processed_at)->not->toBeNull()->and((int) $e[0]->attempts)->toBe(1)->and($e[0]->error)->toBeNull();
});

it('replay da mesma entrega, ja processada, nao duplica o evento nem gera trabalho', function () {
    $m = W::mensagem(F::LOJA_A);
    $body = W::body($m['account']->phone_number_id, [W::status($m['wamid'], 'delivered', 1790000000)]);
    W::post($body)->assertOk();
    expect(W::msg(F::LOJA_A, $m['id'])->status)->toBe('delivered');

    Queue::fake();
    W::post($body)->assertOk();
    W::post($body)->assertOk();

    Queue::assertNothingPushed();
    expect(W::eventosPorWamid($m['wamid']))->toHaveCount(1)->and(W::msg(F::LOJA_A, $m['id'])->status)->toBe('delivered');
});

it('reentrega de evento ainda pendente nao cria linha nova e devolve o job a fila (job idempotente)', function () {
    $m = W::mensagem(F::LOJA_A);
    $body = W::body($m['account']->phone_number_id, [W::status($m['wamid'], 'delivered', 1790000000)]);
    Queue::fake();

    W::post($body)->assertOk();
    W::post($body)->assertOk();

    expect(W::eventosPorWamid($m['wamid']))->toHaveCount(1);
    Queue::assertPushed(ProcessWebhookEvent::class, 2);
});

it('eventos fora de ordem nunca regridem o estado e os instantes sao preenchidos', function () {
    $m = W::mensagem(F::LOJA_A, null, 'queued');
    $p = $m['account']->phone_number_id;

    W::enviar($p, [W::status($m['wamid'], 'read', 1790000300)]);
    W::enviar($p, [W::status($m['wamid'], 'delivered', 1790000200)]);
    W::enviar($p, [W::status($m['wamid'], 'sent', 1790000100)]);

    $msg = W::msg(F::LOJA_A, $m['id']);
    expect($msg->status)->toBe('read')
        ->and($msg->sent_at)->not->toBeNull()->and($msg->delivered_at)->not->toBeNull()->and($msg->read_at)->not->toBeNull();
});

it('failed apos delivered e ignorado; failed apos sent grava codigo e titulo; sent apos failed e ignorado', function () {
    $p = W::mensagem(F::LOJA_A);
    W::enviar($p['account']->phone_number_id, [W::status($p['wamid'], 'delivered')]);
    W::enviar($p['account']->phone_number_id, [W::status($p['wamid'], 'failed', null, ['errors' => [['code' => 131026, 'title' => 'Message undeliverable']]])]);
    expect(W::msg(F::LOJA_A, $p['id'])->status)->toBe('delivered');

    $q = W::mensagem(F::LOJA_A);
    W::enviar($q['account']->phone_number_id, [W::status($q['wamid'], 'failed', null, ['errors' => [['code' => 131026, 'title' => 'Message undeliverable']]])]);
    $f = W::msg(F::LOJA_A, $q['id']);
    expect($f->status)->toBe('failed')->and($f->error_code)->toBe('131026')->and($f->error_message)->toBe('Message undeliverable')->and($f->failed_at)->not->toBeNull();

    W::enviar($q['account']->phone_number_id, [W::status($q['wamid'], 'sent', 1790009999)]);
    expect(W::msg(F::LOJA_A, $q['id'])->status)->toBe('failed');
});

it('tabela de progressao: so avanca; failed e cancelled sao terminais', function (string $atual, string $evento, ?string $esperado) {
    expect(StatusProgression::next($atual, $evento))->toBe($esperado);
})->with([
    ['sent', 'delivered', 'delivered'], ['delivered', 'read', 'read'], ['read', 'delivered', null], ['read', 'sent', null],
    ['delivered', 'sent', null], ['delivered', 'failed', null], ['sent', 'failed', 'failed'], ['queued', 'sent', 'sent'],
    ['failed', 'delivered', null], ['cancelled', 'sent', null], ['sent', 'sent', null],
]);

it('numero sem loja: 200, evento orfao gravado sem loja, nenhum job e nenhum erro', function () {
    Queue::fake();
    $wamid = W::wamid();

    W::enviar('999000111222', [W::status($wamid, 'delivered', 1790000000)])->assertOk();

    $e = W::eventosPorWamid($wamid);
    expect($e)->toHaveCount(1)->and($e[0]->store_id)->toBeNull()->and($e[0]->processed_at)->toBeNull();
    Queue::assertNothingPushed();
    W::enviar('999000111222', [W::status($wamid, 'delivered', 1790000000)])->assertOk();
    expect(W::eventosPorWamid($wamid))->toHaveCount(1);
});

it('loja suspensa e tratada como numero desconhecido', function () {
    Queue::fake();
    $conta = WhatsAppFixture::conta(AuthFixture::SUSPENSA);
    $wamid = W::wamid();

    W::enviar($conta->phone_number_id, [W::status($wamid, 'read')])->assertOk();

    expect(W::eventosPorWamid($wamid)[0]->store_id)->toBeNull();
    Queue::assertNothingPushed();
});

it('isolamento: wamid da loja B chegando pelo numero da loja A nunca altera a mensagem da loja B', function () {
    $a = W::mensagem(F::LOJA_A);
    $b = W::mensagem(F::LOJA_B, null, 'sent');

    W::enviar($a['account']->phone_number_id, [W::status($b['wamid'], 'read')])->assertOk();

    expect(W::msg(F::LOJA_B, $b['id'])->status)->toBe('sent')
        ->and(W::msg(F::LOJA_A, $a['id'])->status)->toBe('sent');
    $e = W::eventosPorWamid($b['wamid']);
    expect((int) $e[0]->store_id)->toBe(F::LOJA_A)->and($e[0]->processed_at)->toBeNull()->and($e[0]->error)->toBe('message_not_found');
});

it('lote com duas lojas atualiza cada mensagem na sua loja', function () {
    $a = W::mensagem(F::LOJA_A);
    $b = W::mensagem(F::LOJA_B);
    $corpo = json_encode(['object' => 'whatsapp_business_account', 'entry' => [['id' => '1', 'changes' => [
        ['field' => 'messages', 'value' => ['metadata' => ['phone_number_id' => $a['account']->phone_number_id], 'statuses' => [W::status($a['wamid'], 'delivered')]]],
        ['field' => 'messages', 'value' => ['metadata' => ['phone_number_id' => $b['account']->phone_number_id], 'statuses' => [W::status($b['wamid'], 'read')]]],
    ]]]]);

    W::post((string) $corpo)->assertOk();

    expect(W::msg(F::LOJA_A, $a['id'])->status)->toBe('delivered')->and(W::msg(F::LOJA_B, $b['id'])->status)->toBe('read');
});

it('status que chega antes do wamid ser gravado fica pendente e e aplicado na reentrega do job', function () {
    $conta = WhatsAppFixture::conta(F::LOJA_A);
    $wamid = W::wamid();
    W::enviar($conta->phone_number_id, [W::status($wamid, 'delivered')])->assertOk();
    $e = W::eventosPorWamid($wamid)[0];
    expect($e->processed_at)->toBeNull()->and((int) $e->attempts)->toBe(1);

    W::mensagem(F::LOJA_A, $wamid);
    Queue::connection('sync')->push(new ProcessWebhookEvent(F::LOJA_A, (int) $e->id));

    expect(W::eventosPorWamid($wamid)[0]->processed_at)->not->toBeNull();
});

it('depois do limite de tentativas o evento sem mensagem e encerrado com erro (sem 500)', function () {
    $conta = WhatsAppFixture::conta(F::LOJA_A);
    $wamid = W::wamid();
    W::enviar($conta->phone_number_id, [W::status($wamid, 'sent')])->assertOk();
    $id = (int) W::eventosPorWamid($wamid)[0]->id;

    for ($i = 0; $i < ProcessWebhookEvent::MAX_ATTEMPTS; $i++) {
        Queue::connection('sync')->push(new ProcessWebhookEvent(F::LOJA_A, $id));
    }

    $e = W::eventosPorWamid($wamid)[0];
    expect($e->processed_at)->not->toBeNull()->and($e->error)->toBe('message_not_found');
});

it('mensagens recebidas e outros campos sao gravados e encerrados sem acao', function () {
    $conta = WhatsAppFixture::conta(F::LOJA_A);
    $id = 'wamid.IN'.bin2hex(random_bytes(6));
    $corpo = json_encode(['object' => 'whatsapp_business_account', 'entry' => [['changes' => [['field' => 'messages', 'value' => [
        'metadata' => ['phone_number_id' => $conta->phone_number_id],
        'messages' => [['id' => $id, 'from' => '5585999990000', 'timestamp' => '1790000000', 'type' => 'text', 'text' => ['body' => 'PARAR']]],
    ]]]]]]);

    W::post((string) $corpo)->assertOk();

    $e = W::comoDono(fn ($c) => $c->table('whatsapp_webhook_events')->where('payload->id', $id)->get()->all());
    expect($e)->toHaveCount(1)->and($e[0]->event_type)->toBe('message')->and($e[0]->processed_at)->not->toBeNull();
});
