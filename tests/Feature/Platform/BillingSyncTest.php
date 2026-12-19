<?php

use App\Domain\Licensing\Actions\SyncLicenses;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Support\AuthFixture as A;
use Tests\Support\LicenseFixture as L;

// Fase 5 (D-86): o resumo da mensalidade vem do Master na mesma volta da licenca, fora de transacao, conferido campo
// a campo, com falha aberta. Loja ligada e Master falso vem do LicenseFixture.

beforeEach(function () {
    A::isolarCache();
    L::configurar();
});

/**
 * @param  array<string, mixed>  $extra
 * @return array<string, mixed>
 */
function resumoMaster(array $extra = []): array
{
    return array_merge([
        'status' => 'trial', 'blocked' => false, 'amountCents' => 15990, 'planKey' => 'tecnocel_mensal', 'planName' => 'Tecnocel',
        'currentPeriodEnd' => 1_798_761_600_000, 'pastDueSince' => null, 'graceEndsAt' => null, 'autoBilling' => false,
    ], $extra);
}

/** Snapshot normal e, no resumo, o que $resumo devolver. */
function masterComResumo(string $chave, Closure $resumo): void
{
    L::masterResponde($chave, fn (Request $r) => str_ends_with($r->url(), '/api/trpc/tecnocel.billingSummary') ? $resumo($r)
        : Http::response(['result' => ['data' => ['status' => 'active', 'features' => [], 'currentPeriodEnd' => null]]]));
}

it('grava o resumo da mensalidade junto da licenca, com a chave da loja', function () {
    [$loja, $chave] = L::lojaLigada();
    masterComResumo($chave, fn () => Http::response(['result' => ['data' => resumoMaster([
        'status' => 'past_due', 'pastDueSince' => 1_798_502_400_000, 'graceEndsAt' => 1_798_934_400_000, 'autoBilling' => false,
    ])]]));
    app(SyncLicenses::class)->handle();

    $l = L::licencaDa($loja);
    expect($l->billing_status)->toBe('past_due')->and($l->billing_blocked)->toBeFalse()
        ->and($l->billing_amount)->toBe('159.90')->and($l->billing_plan_key)->toBe('tecnocel_mensal')
        ->and($l->billing_plan_name)->toBe('Tecnocel')->and($l->billing_period_end)->toStartWith('2027-01-01')
        ->and($l->past_due_since)->toStartWith('2026-12-29')->and($l->grace_ends_at)->toStartWith('2027-01-03')
        ->and($l->billing_fetched_at)->not->toBeNull()->and($l->billing_failure_code)->toBeNull();
    Http::assertSent(fn (Request $r) => $r->url() === L::MASTER.'/api/trpc/tecnocel.billingSummary' && $r->method() === 'GET'
        && $r->hasHeader('Authorization', 'Bearer '.$chave));
});

it('falha do resumo marca a falha e mantem o ultimo resumo bom', function () {
    [$loja, $chave] = L::lojaLigada();
    masterComResumo($chave, fn () => Http::response(['result' => ['data' => resumoMaster(['blocked' => true, 'status' => 'ended'])]]));
    app(SyncLicenses::class)->handle();

    masterComResumo($chave, fn () => Http::response('erro', 503));
    app(SyncLicenses::class)->handle();

    $l = L::licencaDa($loja);
    expect($l->billing_status)->toBe('ended')->and($l->billing_blocked)->toBeTrue()
        ->and($l->billing_failure_code)->toBe('http_503')->and($l->last_failure_code)->toBeNull();
});

it('resposta fora do formato nao grava nada do resumo', function (array $ruim) {
    [$loja, $chave] = L::lojaLigada();
    masterComResumo($chave, fn () => Http::response(['result' => ['data' => resumoMaster($ruim)]]));
    app(SyncLicenses::class)->handle();

    $l = L::licencaDa($loja);
    expect($l->status)->toBe('active')->and($l->billing_status)->toBeNull()->and($l->billing_blocked)->toBeNull()
        ->and($l->billing_failure_code)->toBe('bad_response');
})->with([
    'bloqueio em texto' => [['blocked' => 'false']],
    'valor negativo' => [['amountCents' => -1]],
    'valor quebrado' => [['amountCents' => 159.9]],
    'situacao estranha' => [['status' => 'Ativa!']],
    'plano com espaco e sinal' => [['planKey' => 'Tecnocel Mensal!']],
    'plano com caractere de controle' => [['planName' => "Tec\nnocel"]],
    'sem prazo do atraso' => [['graceEndsAt' => '2027-01-01']],
]);

it('sem licenca gravada nesta volta, o resumo nem e consultado', function () {
    [$loja, $chave] = L::lojaLigada();
    L::masterResponde($chave, fn () => Http::response('erro', 500));
    app(SyncLicenses::class)->handle();

    expect(L::licencaDa($loja))->toBeNull();
    Http::assertNotSent(fn (Request $r) => str_ends_with($r->url(), '/api/trpc/tecnocel.billingSummary')
        && $r->hasHeader('Authorization', 'Bearer '.$chave));
});
