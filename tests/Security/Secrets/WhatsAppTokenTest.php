<?php

use App\Domain\WhatsApp\Data\TemplateMessage;
use App\Domain\WhatsApp\Gateways\CloudApiGateway;
use App\Domain\WhatsApp\Models\WhatsAppAccount;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\Support\RlsFixture as F;
use Tests\Support\WhatsAppFixture as W;

// SEC-M02: o token de acesso da loja e cifrado em repouso e nao aparece em serializacao, log nem erro.
it('a coluna guarda so o texto cifrado e o modelo le o valor de volta', function () {
    $conta = W::conta(F::LOJA_A);

    $bruto = F::em(F::LOJA_A, fn () => DB::selectOne('select access_token from whatsapp_accounts where id = ?', [$conta->id])->access_token);
    expect($bruto)->not->toContain(W::TOKEN)->and(strlen($bruto))->toBeGreaterThan(strlen(W::TOKEN));

    $lida = F::em(F::LOJA_A, fn () => WhatsAppAccount::query()->findOrFail($conta->id));
    expect($lida->access_token)->toBe(W::TOKEN);
});

it('o token nao aparece em toArray, JSON, var_export, __debugInfo nem string', function () {
    $id = W::conta(F::LOJA_A)->id;
    $conta = F::em(F::LOJA_A, fn () => WhatsAppAccount::query()->findOrFail($id));

    $saidas = [json_encode($conta->toArray()), $conta->toJson(), (string) $conta, print_r($conta, true), var_export($conta->__debugInfo(), true), json_encode($conta->makeVisible([])->attributesToArray())];
    foreach ($saidas as $saida) {
        expect($saida)->not->toContain(W::TOKEN);
    }
    expect($conta->toArray())->not->toHaveKey('access_token');
});

it('o token nao vai para o log quando o modelo e registrado nem quando o envio falha', function () {
    $id = W::conta(F::LOJA_A)->id;
    $conta = F::em(F::LOJA_A, fn () => WhatsAppAccount::query()->findOrFail($id));
    $mensagens = [];
    Event::listen(MessageLogged::class, function (MessageLogged $e) use (&$mensagens): void {
        $mensagens[] = $e->message.json_encode($e->context);
    });

    Log::info('conta', ['conta' => $conta]);
    Http::fake(['*' => Http::response(['error' => ['code' => 190, 'message' => 'token '.W::TOKEN]], 401)]);
    $r = (new CloudApiGateway)->send($conta, new TemplateMessage('+5585999990000', 'orcamento_pronto', 'pt_BR'));

    expect($r->accepted)->toBeFalse()
        ->and(json_encode($r))->not->toContain(W::TOKEN)
        ->and(implode('|', $mensagens))->not->toContain(W::TOKEN);
});

it('falha de conexao nao expoe a excecao nem o token no resultado', function () {
    $id = W::conta(F::LOJA_A)->id;
    $conta = F::em(F::LOJA_A, fn () => WhatsAppAccount::query()->findOrFail($id));
    Http::fake(fn () => throw new RuntimeException('cURL falhou em https://x/'.W::TOKEN));

    $r = (new CloudApiGateway)->send($conta, new TemplateMessage('+5585999990000', 'orcamento_pronto', 'pt_BR'));

    expect($r->accepted)->toBeFalse()->and($r->failure?->value)->toBe('transient')->and(json_encode($r))->not->toContain(W::TOKEN);
});
