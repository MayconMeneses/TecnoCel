<?php

use App\Domain\WhatsApp\Contracts\WhatsAppGateway;
use App\Domain\WhatsApp\Data\TemplateMessage;
use App\Domain\WhatsApp\Gateways\CloudApiGateway;
use App\Domain\WhatsApp\Gateways\FakeGateway;
use App\Domain\WhatsApp\Gateways\GatewayResolver;
use App\Domain\WhatsApp\Models\WhatsAppAccount;
use Illuminate\Support\Facades\Http;
use Tests\Support\RlsFixture as F;
use Tests\Support\WhatsAppFixture as W;

function contaDaLoja(bool $envioReal): WhatsAppAccount
{
    $id = W::conta(F::LOJA_A, ['real_sending_enabled' => $envioReal])->id;

    return F::em(F::LOJA_A, fn () => WhatsAppAccount::query()->findOrFail($id));
}

it('o padrao de configuracao e driver fake e nuvem desligada', function () {
    $cfg = require dirname(__DIR__, 3).'/config/whatsapp.php';

    expect($cfg['driver'])->toBe('fake')->and($cfg['cloud_enabled'])->toBeFalse();
    expect(config('whatsapp.driver'))->toBe('fake');
});

it('por padrao qualquer conta usa o FakeGateway, mesmo com a loja habilitada', function () {
    $resolver = app(GatewayResolver::class);

    expect($resolver->forAccount(contaDaLoja(false)))->toBeInstanceOf(FakeGateway::class)
        ->and($resolver->forAccount(contaDaLoja(true)))->toBeInstanceOf(FakeGateway::class);
});

it('cloud exige habilitacao dupla: ambiente (driver e cloud_enabled) E loja', function (string $driver, bool $ambiente, bool $loja, bool $real) {
    config(['whatsapp.driver' => $driver, 'whatsapp.cloud_enabled' => $ambiente]);
    $gateway = app(GatewayResolver::class)->forAccount(contaDaLoja($loja));

    expect($gateway instanceof CloudApiGateway)->toBe($real)->and($gateway instanceof FakeGateway)->toBe(! $real);
})->with([
    'tudo ligado' => ['cloud', true, true, true],
    'loja desligada' => ['cloud', true, false, false],
    'ambiente sem cloud_enabled' => ['cloud', false, true, false],
    'driver fake com flag' => ['fake', true, true, false],
    'nada ligado' => ['fake', false, false, false],
]);

it('em producao o fake e recusado em vez de fingir que enviou', function () {
    $conta = contaDaLoja(false);
    app()->detectEnvironment(fn () => 'production');

    expect(fn () => app(GatewayResolver::class)->forAccount($conta))->toThrow(RuntimeException::class);
});

it('o container resolve o resolvedor e o fake como singletons', function () {
    expect(app(FakeGateway::class))->toBe(app(FakeGateway::class))
        ->and(app(GatewayResolver::class))->toBe(app(GatewayResolver::class));
});

it('FakeGateway registra envios, devolve wamid e simula erros classificados sem rede', function () {
    Http::fake();
    $fake = new FakeGateway;
    $conta = contaDaLoja(false);
    $msg = new TemplateMessage('+5585999990000', 'orcamento_pronto', 'pt_BR', ['Ana']);

    $ok = $fake->send($conta, $msg);
    $fake->failNextWithCode(131049)->failNextWithCode(190, 401)->failNextWithNetworkError();
    $d = $fake->send($conta, $msg);
    $t = $fake->send($conta, $msg);
    $n = $fake->send($conta, $msg);

    expect($ok->accepted)->toBeTrue()->and($ok->wamid)->toStartWith('wamid.')
        ->and($d->failure?->value)->toBe('deferred')
        ->and($t->failure?->value)->toBe('account_reconnect')
        ->and($n->failure?->value)->toBe('transient')
        ->and($fake->sent())->toHaveCount(4)->and($fake->sent()[0]['parameters'])->toBe(['Ana'])
        ->and($fake)->toBeInstanceOf(WhatsAppGateway::class);
    Http::assertNothingSent();
});
