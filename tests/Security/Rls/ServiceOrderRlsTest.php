<?php

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\Support\CustomerFixture as C;
use Tests\Support\RlsFixture as F;
use Tests\Support\ServiceOrderFixture as S;

// RLS-03/RLS-08/RLS-10 para service_orders e o contador em store_settings; constraints do schema (DB-001..DB-003).
it('service_orders esta no catalogo de RLS (ativa, forcada, politica padrao) e o app nao tem DELETE', function () {
    $t = DB::selectOne(<<<'SQL'
        select c.relrowsecurity, c.relforcerowsecurity,
               (select count(*) from pg_policies p where p.tablename = c.relname and p.policyname = 'store_isolation') as politicas
        from pg_class c where c.relname = 'service_orders' and c.relkind = 'r'
        SQL);
    expect($t->relrowsecurity)->toBeTrue()->and($t->relforcerowsecurity)->toBeTrue()->and((int) $t->politicas)->toBe(1);

    $priv = collect(DB::select("select privilege_type from information_schema.role_table_grants where table_name = 'service_orders' and grantee = 'tecnocel_app'"))->pluck('privilege_type')->all();
    expect($priv)->toEqualCanonicalizing(['SELECT', 'INSERT', 'UPDATE']);
});

it('sem contexto de loja a consulta nao ve OS alguma; o contexto da loja A so ve as dela', function () {
    $a = S::criar(F::LOJA_A);
    $b = S::criar(F::LOJA_B);

    expect((int) DB::selectOne('select count(*) as n from service_orders')->n)->toBe(0);
    $ids = F::em(F::LOJA_A, fn () => collect(DB::select('select id from service_orders'))->pluck('id')->map(fn ($i) => (int) $i)->all());
    expect($ids)->toContain($a->id)->not->toContain($b->id);
});

it('o banco recusa OS com store_id de outra loja, troca de loja, delete e cliente de outra loja (FK composta)', function () {
    $ator = S::atendente();
    $os = S::criar(F::LOJA_A, [], null, $ator);
    $clienteB = C::criar(F::LOJA_B);

    // Cada tentativa numa transacao propria: depois da primeira falha o PostgreSQL aborta a transacao.
    $recusa = fn (Closure $sql, ?string $texto = null) => expect(fn () => F::em(F::LOJA_A, fn () => $sql()))->toThrow(QueryException::class, $texto ?? '');
    $recusa(fn () => DB::table('service_orders')->insert(S::linha(F::LOJA_B, $os->customer_id, $ator->id)), 'row-level security');
    $recusa(fn () => DB::table('service_orders')->insert(S::linha(F::LOJA_A, $clienteB->id, $ator->id)), 'service_orders_customer_fk');
    $recusa(fn () => DB::table('service_orders')->where('id', $os->id)->update(['store_id' => F::LOJA_B]), 'row-level security');
    $recusa(fn () => DB::table('service_orders')->where('id', $os->id)->delete(), 'permission denied');
});

it('o banco recusa usuario de outra loja como recebedor ou tecnico (FK composta)', function () {
    $atorB = S::atendente(F::LOJA_B);
    $os = S::criar(F::LOJA_A);

    expect(fn () => F::em(F::LOJA_A, fn () => DB::table('service_orders')->insert(S::linha(F::LOJA_A, $os->customer_id, $atorB->id))))
        ->toThrow(QueryException::class, 'service_orders_received_by_fk');
    expect(fn () => F::em(F::LOJA_A, fn () => DB::table('service_orders')->where('id', $os->id)->update(['assigned_technician_id' => $atorB->id])))
        ->toThrow(QueryException::class, 'service_orders_technician_fk');
});

it('CHECKs do schema: status, IMEI, prazo antes da entrada, estado inconsistente e protocolo zero', function () {
    $ator = S::atendente();
    $os = S::criar(F::LOJA_A, [], null, $ator);
    $casos = [
        [['status' => 'inventado'], 'service_orders_status_check'],
        [['device_imei' => '12345'], 'service_orders_imei_check'],
        [['number' => 0], 'service_orders_number_check'],
        [['expected_at' => '2000-01-01 00:00:00+00'], 'service_orders_expected_check'],
        [['status' => 'entregue'], 'ck_delivered'],
        [['status' => 'pronto_para_retirada', 'made_available_at' => '2026-11-15 12:00:00+00'], 'ck_status_outcome'],
        [['status' => 'cancelado', 'outcome' => 'repaired', 'completed_at' => '2026-11-15 12:00:00+00'], 'ck_status_outcome'],
        [['status' => 'em_conserto'], 'ck_technician'],
        [['kind' => 'warranty_return'], 'ck_kind_origin'],
        [['device_brand' => '   '], 'service_orders_brand_check'],
    ];

    foreach ($casos as [$campos, $restricao]) {
        F::em(F::LOJA_A, function () use ($os, $ator, $campos, $restricao): void {
            $linha = S::linha(F::LOJA_A, $os->customer_id, $ator->id, $campos);
            expect(fn () => DB::table('service_orders')->insert($linha))->toThrow(QueryException::class, $restricao);
        });
    }
});

it('o contador do protocolo (store_settings) tambem e isolado por loja e nao aceita valor negativo', function () {
    S::criar(F::LOJA_A);
    S::criar(F::LOJA_B);

    $contagem = F::em(F::LOJA_A, fn () => DB::table('store_settings')->count());
    expect($contagem)->toBe(1);
    F::em(F::LOJA_A, function (): void {
        expect(fn () => DB::table('store_settings')->update(['last_service_order_number' => -1]))->toThrow(QueryException::class, 'store_settings_last_os_number_check');
    });
});
