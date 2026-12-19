<?php

use App\Domain\Licensing\Actions\SyncLicenses;
use App\Domain\Licensing\Jobs\RefreshLicenses;
use App\Domain\Stores\ProvisionConnection;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\Support\AuthFixture as A;
use Tests\Support\PlatformFixture as P;

// Fase 3 (D-84, PLATFORM_API.md 2 e 3.2): licenca vinda do Master, fail-open, HTTP fora de transacao; rotas de status.
const MASTER_TESTE = 'https://master.teste.local';

beforeEach(function () {
    A::isolarCache();
    config(['tecnocel.master.url' => MASTER_TESTE, 'tecnocel.master.allow_http' => false]);
});

/** @return array{0: int, 1: string} loja ligada e a chave dela */
function lojaLigada(): array
{
    $conn = ProvisionConnection::get();
    $nome = P::nomeUnico('Loja Licenca');
    $conn->table('stores')->insert(['name' => $nome]);
    $loja = (int) $conn->table('stores')->where('name', $nome)->value('id');
    $chave = 'rk_live_'.bin2hex(random_bytes(32));
    $conn->table('platform_store_links')->insert(['store_id' => $loja, 'client_id' => random_int(1_000_000, 900_000_000),
        'api_key_encrypted' => Crypt::encryptString($chave)]);

    return [$loja, $chave];
}

function licencaDa(int $loja): ?object
{
    return ProvisionConnection::get()->table('store_licenses')->where('store_id', $loja)->first();
}

/** Resposta falsa do Master por chave: so a loja testada recebe $resposta; as outras, 200 padrao. O Http::fake acumula
 * (o primeiro que responde vence), entao ele e registrado uma vez por teste e a resposta da vez fica no conteiner. */
function masterResponde(string $chave, Closure $resposta): void
{
    $jaRegistrado = app()->bound('teste.master');
    app()->instance('teste.master', [$chave, $resposta]);
    if ($jaRegistrado) {
        return;
    }
    Http::fake(function (Request $req) {
        expect(DB::transactionLevel())->toBe(0)->and(ProvisionConnection::get()->transactionLevel())->toBe(0);
        [$chave, $resposta] = app('teste.master');

        return $req->hasHeader('Authorization', 'Bearer '.$chave) ? $resposta($req)
            : Http::response(['result' => ['data' => ['status' => 'active', 'features' => [], 'currentPeriodEnd' => null]]]);
    });
}

it('grava o snapshot com a chave da loja, fora de transacao, e marca falha depois mantendo o ultimo resultado', function () {
    [$loja, $chave] = lojaLigada();
    masterResponde($chave, fn (Request $r) => Http::response(['result' => ['data' => [
        'status' => 'active', 'features' => ['tecnocel.os', 'tecnocel.caixa'], 'currentPeriodEnd' => 1_798_761_600_000,
    ]]]));
    app(SyncLicenses::class)->handle();

    $l = licencaDa($loja);
    expect($l->status)->toBe('active')->and(json_decode($l->features, true))->toBe(['tecnocel.os', 'tecnocel.caixa'])
        ->and($l->current_period_end)->toStartWith('2027-01-01')->and($l->last_failure_code)->toBeNull();
    Http::assertSent(fn (Request $r) => $r->url() === MASTER_TESTE.'/api/trpc/sync.mySnapshot' && $r->method() === 'GET'
        && $r->hasHeader('Authorization', 'Bearer '.$chave));

    masterResponde($chave, fn () => Http::response('erro', 500));
    app(SyncLicenses::class)->handle();
    $depois = licencaDa($loja);
    expect($depois->status)->toBe('active')->and($depois->last_failure_code)->toBe('http_500')
        ->and(json_decode($depois->features, true))->toBe(['tecnocel.os', 'tecnocel.caixa']);
});

it('sem resultado anterior, falha nao grava nada (fail-open)', function (Closure $resposta, string $codigo) {
    [$loja, $chave] = lojaLigada();
    masterResponde($chave, $resposta);
    app(SyncLicenses::class)->handle();

    expect(licencaDa($loja))->toBeNull();
})->with([
    'rede' => [fn () => throw new ConnectionException('fora do ar'), 'network'],
    '401' => [fn () => Http::response(['error' => ['message' => 'x']], 401), 'unauthorized'],
    'resposta estranha' => [fn () => Http::response(['result' => ['data' => ['status' => 'ATIVO!', 'features' => []]]]), 'bad_response'],
    'redirecionamento' => [fn () => Http::response('', 302, ['Location' => 'https://outro.local']), 'http_302'],
]);

it('codigos de falha ficam curtos e conhecidos quando ja havia licenca', function (Closure $resposta, string $codigo) {
    [$loja, $chave] = lojaLigada();
    masterResponde($chave, fn () => Http::response(['result' => ['data' => ['status' => 'active', 'features' => [], 'currentPeriodEnd' => null]]]));
    app(SyncLicenses::class)->handle();
    masterResponde($chave, $resposta);
    app(SyncLicenses::class)->handle();

    expect(licencaDa($loja)->last_failure_code)->toBe($codigo)->and(licencaDa($loja)->status)->toBe('active');
})->with([
    'rede' => [fn () => throw new ConnectionException('fora do ar'), 'network'],
    '401' => [fn () => Http::response(['error' => ['message' => 'x']], 401), 'unauthorized'],
    'recurso invalido' => [fn () => Http::response(['result' => ['data' => ['status' => 'active', 'features' => ['<x>']]]]), 'bad_response'],
]);

it('sem SAAS_CORE_URL, ou com http sem permissao, nao consulta nada', function (string $url) {
    config(['tecnocel.master.url' => $url]);
    Http::fake();
    lojaLigada();

    expect(app(SyncLicenses::class)->handle())->toBe(['ok' => 0, 'failed' => 0]);
    Http::assertNothingSent();
})->with(['', 'http://master.teste.local', 'https://user:senha@master.teste.local', 'javascript:alert(1)']);

it('SAAS_CORE_ALLOW_HTTP so vale em local e testing: em producao, http nao consulta nada', function () {
    config(['tecnocel.master.url' => 'http://master.teste.local', 'tecnocel.master.allow_http' => true]);
    [$loja, $chave] = lojaLigada();
    masterResponde($chave, fn () => Http::response(['result' => ['data' => ['status' => 'trialing', 'features' => [], 'currentPeriodEnd' => null]]]));

    $this->app->detectEnvironment(fn () => 'production');
    expect(app(SyncLicenses::class)->handle())->toBe(['ok' => 0, 'failed' => 0])->and(licencaDa($loja))->toBeNull();
    Http::assertNothingSent();

    $this->app->detectEnvironment(fn () => 'testing');
    app(SyncLicenses::class)->handle();
    expect(licencaDa($loja)?->status)->toBe('trialing');
    Http::assertSent(fn (Request $r) => $r->url() === 'http://master.teste.local/api/trpc/sync.mySnapshot');
});

it('o comando agendado roda a sincronizacao', function () {
    config(['tecnocel.master.url' => '']);
    $this->artisan('platform:license-sync')->expectsOutputToContain('licencas: 0 atualizadas')->assertSuccessful();
});

it('/readyz responde 200 com o banco no ar e /version devolve versao e commit conferidos', function () {
    $this->getJson('/readyz')->assertOk()->assertExactJson(['ok' => true]);
    config(['tecnocel.version' => '1.2.3<script>', 'tecnocel.commit' => 'abc1234']);
    $this->getJson('/version')->assertOk()->assertExactJson(['version' => '1.2.3script', 'commit' => 'abc1234']);
    config(['tecnocel.commit' => 'nao-hex']);
    $this->getJson('/version')->assertJson(['commit' => null]);
});

it('o aviso de licenca agenda uma rodada (202) e passa de 5 por minuto recebe 429', function () {
    Queue::fake();
    for ($i = 0; $i < 5; $i++) {
        $this->postJson('/api/webhooks/license-refresh')->assertStatus(202);
    }
    $this->postJson('/api/webhooks/license-refresh')->assertStatus(429);
    Queue::assertPushed(RefreshLicenses::class);
});
