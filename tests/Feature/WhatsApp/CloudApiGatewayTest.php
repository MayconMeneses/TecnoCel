<?php

use App\Domain\WhatsApp\Data\TemplateMessage;
use App\Domain\WhatsApp\Enums\FailureKind;
use App\Domain\WhatsApp\Gateways\CloudApiGateway;
use App\Domain\WhatsApp\Gateways\ErrorClassifier;
use App\Domain\WhatsApp\Models\WhatsAppAccount;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Support\RlsFixture as F;
use Tests\Support\WhatsAppFixture as W;

function contaCarregada(): WhatsAppAccount
{
    $id = W::conta(F::LOJA_A)->id;

    return F::em(F::LOJA_A, fn () => WhatsAppAccount::query()->findOrFail($id));
}

it('monta a requisicao do contrato: URL, Authorization e corpo do template', function () {
    $conta = contaCarregada();
    Http::fake(['*' => Http::response(['messages' => [['id' => 'wamid.ABC123']]], 200)]);

    $r = (new CloudApiGateway)->send($conta, new TemplateMessage('+5585999990000', 'orcamento_pronto', 'pt_BR', ['Maria', '123']));

    expect($r->accepted)->toBeTrue()->and($r->wamid)->toBe('wamid.ABC123');
    Http::assertSent(function (Request $req) use ($conta): bool {
        return $req->method() === 'POST'
            && $req->url() === 'https://graph.facebook.com/'.config('whatsapp.graph_version').'/'.$conta->phone_number_id.'/messages'
            && $req->header('Authorization') === ['Bearer '.W::TOKEN]
            && $req->data() === [
                'messaging_product' => 'whatsapp',
                'recipient_type' => 'individual',
                'to' => '5585999990000',
                'type' => 'template',
                'template' => [
                    'name' => 'orcamento_pronto',
                    'language' => ['code' => 'pt_BR'],
                    'components' => [['type' => 'body', 'parameters' => [['type' => 'text', 'text' => 'Maria'], ['type' => 'text', 'text' => '123']]]],
                ],
            ];
    });
});

it('sem variaveis nao envia componentes', function () {
    $conta = contaCarregada();
    Http::fake(['*' => Http::response(['messages' => [['id' => 'wamid.X']]], 200)]);

    (new CloudApiGateway)->send($conta, new TemplateMessage('+5585999990000', 'aparelho_pronto', 'pt_BR'));

    Http::assertSent(fn (Request $req): bool => ! isset($req->data()['template']['components']));
});

it('usa timeout configurado e nao faz retentativa propria', function () {
    $conta = contaCarregada();
    Http::fake(['*' => Http::response(['error' => ['code' => 131016]], 503)]);

    (new CloudApiGateway)->send($conta, new TemplateMessage('+5585999990000', 'aparelho_pronto', 'pt_BR'));

    Http::assertSentCount(1);
    expect(config('whatsapp.timeout_seconds'))->toBeGreaterThan(0)->toBeLessThanOrEqual(30);
});

it('resposta 200 sem identificador de mensagem nao conta como envio', function () {
    $conta = contaCarregada();
    Http::fake(['*' => Http::response(['messages' => []], 200)]);

    $r = (new CloudApiGateway)->send($conta, new TemplateMessage('+5585999990000', 'aparelho_pronto', 'pt_BR'));

    expect($r->accepted)->toBeFalse()->and($r->wamid)->toBeNull();
});

it('classifica os codigos da tabela oficial em transitorio, adiar, definitivo e pausa de conta', function (int $http, int $codigo, FailureKind $esperado) {
    $conta = contaCarregada();
    Http::fake(['*' => Http::response(['error' => ['code' => $codigo, 'message' => 'x']], $http)]);

    $r = (new CloudApiGateway)->send($conta, new TemplateMessage('+5585999990000', 'aparelho_pronto', 'pt_BR'));

    expect($r->accepted)->toBeFalse()->and($r->failure)->toBe($esperado)->and($r->errorCode)->toBe((string) $codigo);
})->with([
    'throughput 130429' => [429, 130429, FailureKind::Transient],
    'limite 80007' => [400, 80007, FailureKind::Transient],
    'indisponivel 131016' => [503, 131016, FailureKind::Transient],
    'desconhecido 131000' => [500, 131000, FailureKind::Transient],
    'engajamento 131049' => [400, 131049, FailureKind::Deferred],
    'excesso 131056' => [400, 131056, FailureKind::Deferred],
    'janela 131047' => [400, 131047, FailureKind::Definitive],
    'sem whatsapp 131026' => [400, 131026, FailureKind::Definitive],
    'spam 131048' => [400, 131048, FailureKind::Definitive],
    'parametro 131008' => [400, 131008, FailureKind::Definitive],
    'modelo 132001' => [404, 132001, FailureKind::Definitive],
    'modelo pausado 132015' => [400, 132015, FailureKind::Definitive],
    'politica 132007' => [400, 132007, FailureKind::Definitive],
    'token 190' => [401, 190, FailureKind::AccountReconnect],
    'auth 0' => [401, 0, FailureKind::AccountReconnect],
    'permissao 200' => [403, 200, FailureKind::AccountPause],
    'permissao 10' => [403, 10, FailureKind::AccountPause],
    'pagamento 131042' => [400, 131042, FailureKind::AccountPause],
    'restrita 368' => [400, 368, FailureKind::AccountPause],
    'codigo novo' => [400, 999999, FailureKind::Unknown],
]);

it('sem codigo, usa o status HTTP: 5xx transitorio, 401 reconectar, demais definitivo', function () {
    expect(ErrorClassifier::classify(502, null))->toBe(FailureKind::Transient)
        ->and(ErrorClassifier::classify(401, null))->toBe(FailureKind::AccountReconnect)
        ->and(ErrorClassifier::classify(400, null))->toBe(FailureKind::Definitive);
});

it('retentavel e pausa de conta seguem a classe', function () {
    expect(FailureKind::Transient->retryable())->toBeTrue()
        ->and(FailureKind::Deferred->retryable())->toBeTrue()
        ->and(FailureKind::Definitive->retryable())->toBeFalse()
        ->and(FailureKind::AccountReconnect->pausesAccount())->toBeTrue()
        ->and(FailureKind::Transient->pausesAccount())->toBeFalse();
});

it('a mensagem recusa telefone fora do E.164 e nome de template invalido', function () {
    expect(fn () => new TemplateMessage('85999990000', 'ok', 'pt_BR'))->toThrow(InvalidArgumentException::class)
        ->and(fn () => new TemplateMessage('+5585999990000', 'Nome Invalido', 'pt_BR'))->toThrow(InvalidArgumentException::class);
});
