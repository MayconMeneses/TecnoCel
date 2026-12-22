<?php

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\Support\RlsFixture as F;

// RLS-03 (catalogo), RLS-07 (esqueleto) e RLS-08 (esqueleto + FK composta na sonda).

/** Tabelas de plataforma sem RLS permitidas (lista P3 explicita). Nenhuma delas tem coluna store_id. */
const TABELAS_P3_SEM_RLS = ['stores', 'platform_request_nonces', 'warranty_legal_parameters', 'sessions', 'jobs', 'job_batches', 'failed_jobs', 'cache', 'cache_locks', 'migrations'];

it('RLS-03: toda tabela com coluna store_id tem RLS ativa e forcada com a politica padrao', function () {
    $tabelas = DB::select(<<<'SQL'
        select c.relname, c.relrowsecurity, c.relforcerowsecurity,
               (select count(*) from pg_policies p where p.schemaname = 'public' and p.tablename = c.relname
                  and p.policyname = 'store_isolation' and p.qual like '%app.store_id%' and p.with_check like '%app.store_id%') as politicas
        from pg_class c
        join pg_namespace n on n.oid = c.relnamespace
        join pg_attribute a on a.attrelid = c.oid and a.attname = 'store_id' and not a.attisdropped
        where n.nspname = 'public' and c.relkind in ('r', 'p')
        order by c.relname
        SQL);

    expect(collect($tabelas)->pluck('relname')->all())->toContain('rls_probes', 'rls_probe_children');
    foreach ($tabelas as $t) {
        expect($t->relrowsecurity)->toBeTrue("{$t->relname}: RLS desativada")
            ->and($t->relforcerowsecurity)->toBeTrue("{$t->relname}: RLS nao forcada")
            ->and((int) $t->politicas)->toBe(1, "{$t->relname}: politica store_isolation ausente");
    }
});

it('RLS-03: tabela sem RLS so passa se estiver na lista P3 e nunca tem store_id', function () {
    $semRls = DB::select(<<<'SQL'
        select c.relname,
               exists (select 1 from pg_attribute a where a.attrelid = c.oid and a.attname = 'store_id' and not a.attisdropped) as tem_store_id
        from pg_class c join pg_namespace n on n.oid = c.relnamespace
        where n.nspname = 'public' and c.relkind in ('r', 'p') and not c.relrowsecurity
        SQL);

    expect($semRls)->not->toBeEmpty();
    foreach ($semRls as $t) {
        expect(TABELAS_P3_SEM_RLS)->toContain($t->relname)
            ->and($t->tem_store_id)->toBeFalse();
    }
});

it('RLS-03: a tabela stores existe, sem RLS e sem dado de cliente', function () {
    $colunas = collect(DB::select("select column_name from information_schema.columns where table_schema = 'public' and table_name = 'stores'"))->pluck('column_name')->all();

    expect($colunas)->toEqualCanonicalizing(['id', 'name', 'status', 'suspended_at', 'suspended_reason', 'created_at', 'updated_at']);
    $priv = collect(DB::select("select privilege_type from information_schema.role_table_grants where table_name = 'stores' and grantee = 'tecnocel_app'"))->pluck('privilege_type')->all();
    expect($priv)->toBe(['SELECT']);
});

it('RLS-07: so as cinco funcoes SECURITY DEFINER decididas, com search_path fixo e sem EXECUTE publico; a exclusao de loja (D-95) so para a plataforma', function () {
    $funcoes = DB::select(<<<'SQL'
        select p.proname, p.proconfig, has_function_privilege('public', p.oid, 'EXECUTE') as publico,
            has_function_privilege('tecnocel_app', p.oid, 'EXECUTE') as app, has_function_privilege('tecnocel_platform', p.oid, 'EXECUTE') as plataforma
        from pg_proc p join pg_namespace n on n.oid = p.pronamespace
        where p.prosecdef and n.nspname in ('public', 'app_private')
        SQL);

    expect(array_column($funcoes, 'proname'))->toEqualCanonicalizing(['find_login_by_email', 'list_active_store_ids', 'resolve_store_by_phone_number_id', 'delete_linked_store', 'check_login_email']);
    foreach ($funcoes as $f) {
        expect((string) $f->proconfig)->toContain('search_path=')
            ->and($f->publico)->toBeFalse()
            ->and($f->app)->toBe(! in_array($f->proname, ['delete_linked_store', 'check_login_email'], true))->and($f->plataforma)->toBe($f->proname === 'delete_linked_store');
    }
});

it('RLS-08: toda FK entre tabelas de loja e composta e inclui store_id', function () {
    $fks = DB::select(<<<'SQL'
        select con.conname, cardinality(con.conkey) as colunas,
               (select array_agg(a.attname) from pg_attribute a where a.attrelid = con.conrelid and a.attnum = any (con.conkey)) as nomes
        from pg_constraint con
        where con.contype = 'f'
          and exists (select 1 from pg_attribute a where a.attrelid = con.conrelid and a.attname = 'store_id' and not a.attisdropped)
          and exists (select 1 from pg_attribute a where a.attrelid = con.confrelid and a.attname = 'store_id' and not a.attisdropped)
        SQL);

    expect($fks)->not->toBeEmpty();
    foreach ($fks as $fk) {
        expect((int) $fk->colunas)->toBeGreaterThanOrEqual(2, "{$fk->conname}: FK nao composta")
            ->and((string) $fk->nomes)->toContain('store_id');
    }
});

it('RLS-08: o banco barra filho da loja A ligado a pai da loja B', function () {
    F::reset();
    $ids = F::semear();

    F::em(F::LOJA_A, function () use ($ids) {
        expect(fn () => DB::table('rls_probe_children')->insert(['store_id' => F::LOJA_A, 'probe_id' => $ids['b'][0]]))
            ->toThrow(QueryException::class, 'foreign key');
    });
    F::em(F::LOJA_A, function () use ($ids) {
        expect(DB::table('rls_probe_children')->insert(['store_id' => F::LOJA_A, 'probe_id' => $ids['a'][0]]))->toBeTrue();
    });
});

it('RLS-10: IDOR por rota, Livewire, download, relatorio e fila')->skip('INDICE (lote 6.1): coberto por testes proprios em cada canal: rota e Livewire em tests/Security/Isolation/{Customer,ServiceOrder,Quote}IdorTest; download em tests/Security/Isolation/AttachmentDownloadTest; relatorio e CSV em tests/Feature/Reports/IndicatorsTest e ReportExportTest (G5-03); fila em tests/Security/Rls/RlsJobTest e AfterSalesSendingTest.');
it('RLS-11: backup restaurado mantem a RLS ativa')->skip('INDICE (lote 6.4): coberto pelo ensaio scripts/backup/drill.sh, que restaura em banco separado e roda scripts/backup/sql/rls-check.sql (RLS forcada, livros somente insercao, app sem BYPASSRLS, zero linhas sem contexto); evidencia em docs/evidence/lote-6.4-ensaio.txt.');
