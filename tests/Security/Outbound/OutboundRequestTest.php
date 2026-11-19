<?php

use App\Domain\WhatsApp\Data\TemplateMessage;
use App\Domain\WhatsApp\Gateways\CloudApiGateway;
use App\Domain\WhatsApp\Models\WhatsAppAccount;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Support\RlsFixture as F;
use Tests\Support\WhatsAppFixture as W;

// TM-07 (lote 6.1): a chamada para a Meta vai so ao host configurado e nao segue redirecionamento, para o token nunca
// chegar a outro host (rede interna, metadados da nuvem).
it('a chamada da Cloud API sai sem seguir redirecionamento e so para o host da Meta', function () {
    $id = W::conta(F::LOJA_A)->id;
    $conta = F::em(F::LOJA_A, fn () => WhatsAppAccount::query()->findOrFail($id));
    $opcoes = [];
    Http::preventStrayRequests();
    Http::fake(function (Request $req, array $options) use (&$opcoes) {
        $opcoes = $options;

        return Http::response('', 302, ['Location' => 'http://169.254.169.254/latest/meta-data/']);
    });

    $r = (new CloudApiGateway)->send($conta, new TemplateMessage('+5585999990000', 'aparelho_pronto', 'pt_BR'));

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $req) => parse_url($req->url(), PHP_URL_HOST) === 'graph.facebook.com');
    expect($opcoes['allow_redirects'] ?? null)->toBeFalse()
        ->and($r->accepted)->toBeFalse()
        ->and(config('whatsapp.graph_url'))->toBe('https://graph.facebook.com');
});
