<?php

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\Support\RlsFixture as F;

// SEC-026 / DB-M01: security_events (P4 + P2) e funcao list_active_store_ids (RLS-07 parcial). Rodam como tecnocel_app.

/** @param  array<string, mixed>  $ctx */
function inserirEvento(?int $loja, string $tipo = 'login_ok', array $ctx = []): void
{
    DB::table('security_events')->insert(['store_id' => $loja, 'type' => $tipo, 'context' => json_encode($ctx + ['marca' => 'teste'])]);
}

it('security_events tem RLS ativa e forcada, politica P4 e privilegios SELECT e INSERT apenas', function () {
    $t = DB::selectOne("select relrowsecurity, relforcerowsecurity from pg_class where relname = 'security_events'");
    $priv = collect(DB::select("select privilege_type from information_schema.role_table_grants where table_name = 'security_events' and grantee = 'tecnocel_app'"))->pluck('privilege_type')->sort()->values()->all();
    $pol = DB::selectOne("select with_check from pg_policies where tablename = 'security_events' and policyname = 'store_isolation'");

    expect($t->relrowsecurity)->toBeTrue()->and($t->relforcerowsecurity)->toBeTrue()
        ->and($priv)->toBe(['INSERT', 'SELECT'])
        ->and($pol->with_check)->toContain('store_id IS NULL');
});

it('RLS-02: evento da loja A fica invisivel para B e o WITH CHECK recusa gravar em nome de outra loja', function () {
    F::em(F::LOJA_A, fn () => inserirEvento(F::LOJA_A, 'mfa_failed', ['alvo' => 'sec-a']));

    expect(collect(F::em(F::LOJA_B, fn () => DB::table('security_events')->get()))->contains(fn ($e) => str_contains($e->context, 'sec-a')))->toBeFalse();
    expect(collect(F::em(F::LOJA_A, fn () => DB::table('security_events')->get()))->contains(fn ($e) => str_contains($e->context, 'sec-a')))->toBeTrue();
    expect(fn () => F::em(F::LOJA_A, fn () => inserirEvento(F::LOJA_B)))->toThrow(QueryException::class);
});

it('P4: evento sem loja (store_id nulo) e aceito no INSERT e nenhuma loja o enxerga', function () {
    $marca = bin2hex(random_bytes(4));
    F::em(F::LOJA_A, fn () => inserirEvento(null, 'login_failed', ['alvo' => $marca]));

    foreach ([F::LOJA_A, F::LOJA_B] as $loja) {
        expect(collect(F::em($loja, fn () => DB::table('security_events')->get()))->contains(fn ($e) => str_contains($e->context, $marca)))->toBeFalse();
    }
});

it('sem contexto de loja o app nao le nem grava evento de loja', function () {
    expect(DB::table('security_events')->count())->toBe(0)
        ->and(fn () => inserirEvento(F::LOJA_A))->toThrow(QueryException::class);
});

it('o app nao consegue UPDATE, DELETE nem TRUNCATE (privilegio revogado)', function () {
    F::em(F::LOJA_A, fn () => inserirEvento(F::LOJA_A));

    foreach (['update security_events set severity = \'info\'', 'delete from security_events', 'truncate security_events'] as $sql) {
        expect(fn () => F::em(F::LOJA_A, fn () => DB::statement($sql)))->toThrow(QueryException::class, 'permission denied');
    }
});

it('os CHECKs recusam tipo fora do formato, severidade invalida e contexto que nao e objeto ou passa de 4000 bytes', function () {
    $ruins = [
        ['type' => 'Login OK', 'severity' => 'info', 'context' => '{}'],
        ['type' => 'login_ok', 'severity' => 'fatal', 'context' => '{}'],
        ['type' => 'login_ok', 'severity' => 'info', 'context' => '[]'],
        ['type' => 'login_ok', 'severity' => 'info', 'context' => json_encode(['x' => str_repeat('a', 4100)])],
    ];
    foreach ($ruins as $linha) {
        expect(fn () => F::em(F::LOJA_A, fn () => DB::table('security_events')->insert($linha + ['store_id' => F::LOJA_A])))
            ->toThrow(QueryException::class, 'check constraint');
    }
});

it('RLS-07: list_active_store_ids tem search_path fixo, SECURITY DEFINER, EXECUTE so ao app e devolve so lojas ativas', function () {
    $f = DB::selectOne("select p.prosecdef, p.proconfig, has_function_privilege('public', p.oid, 'EXECUTE') as publico,
            has_function_privilege('tecnocel_app', p.oid, 'EXECUTE') as app
        from pg_proc p join pg_namespace n on n.oid = p.pronamespace where n.nspname = 'app_private' and p.proname = 'list_active_store_ids'");
    $ids = collect(DB::select('select * from app_private.list_active_store_ids() as id'))->pluck('id')->map(fn ($i) => (int) $i)->all();

    expect($f->prosecdef)->toBeTrue()->and((string) $f->proconfig)->toContain('search_path=pg_catalog, pg_temp')
        ->and($f->publico)->toBeFalse()->and($f->app)->toBeTrue()
        ->and($ids)->toContain(101, 202)->not->toContain(303);
});
