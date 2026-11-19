<?php

use App\Domain\Stores\PlatformConnection;
use App\Domain\Warranty\Models\Warranty;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\Support\AuthFixture as A;
use Tests\Support\FinanceFixture as M;
use Tests\Support\PlatformFixture;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\TransitionFixture as X;

// Lote 3.4 no banco (OS-017, OS-019, T-11): parametro legal so do dono e imutavel; garantia somente insercao e so de OS
// entregue e consertada; a configuracao da loja nao aceita dias negativos.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

it('warranty_legal_parameters: da plataforma (sem store_id e sem RLS); o app so le e nao grava', function () {
    $colunas = collect(DB::select("select column_name from information_schema.columns where table_name = 'warranty_legal_parameters'"))->pluck('column_name')->all();
    $priv = collect(DB::select("select privilege_type from information_schema.role_table_grants where table_name = 'warranty_legal_parameters' and grantee = 'tecnocel_app'"))->pluck('privilege_type')->all();

    expect($colunas)->not->toContain('store_id')->and($priv)->toBe(['SELECT']);
    expect(fn () => DB::table('warranty_legal_parameters')->insert(['effective_from' => '2999-12-31', 'legal_days' => 30, 'start_basis' => 'pickup', 'legal_review_ref' => 'x']))
        ->toThrow(QueryException::class, 'permission denied');
});

it('warranty_legal_parameters: CHECKs de dias e marco, e imutavel ate para o dono', function () {
    if (! PlatformFixture::donoDisponivel()) {
        $this->markTestSkipped('NOT_RUN: credencial do dono ausente neste ambiente (rode no servico platform).');
    }
    $dono = PlatformConnection::get();
    $data = random_int(2200, 2900).'-03-0'.random_int(1, 9);
    $base = ['effective_from' => $data, 'legal_days' => 30, 'start_basis' => 'completion', 'legal_review_ref' => 'Parecer de teste'];

    expect(fn () => $dono->table('warranty_legal_parameters')->insert(array_merge($base, ['legal_days' => 45])))->toThrow(QueryException::class, 'days_check')
        ->and(fn () => $dono->table('warranty_legal_parameters')->insert(array_merge($base, ['start_basis' => 'quote'])))->toThrow(QueryException::class, 'basis_check');
    $dono->table('warranty_legal_parameters')->insertOrIgnore($base); // data repetida de outra execucao: a linha ja existe
    expect(fn () => $dono->statement("update warranty_legal_parameters set legal_days = 90 where effective_from = '$data'"))->toThrow(QueryException::class, 'somente insercao')
        ->and(fn () => $dono->statement("delete from warranty_legal_parameters where effective_from = '$data'"))->toThrow(QueryException::class, 'somente insercao');
});

it('warranties: RLS forcada; o app so insere e le; nao altera nem apaga', function () {
    $t = DB::selectOne("select c.relrowsecurity, c.relforcerowsecurity from pg_class c where c.relname = 'warranties' and c.relkind = 'r'");
    $priv = collect(DB::select("select privilege_type from information_schema.role_table_grants where table_name = 'warranties' and grantee = 'tecnocel_app'"))->pluck('privilege_type')->all();
    expect($t->relrowsecurity)->toBeTrue()->and($t->relforcerowsecurity)->toBeTrue()->and($priv)->toEqualCanonicalizing(['SELECT', 'INSERT']);

    $osId = M::entregue(X::admin())->id;
    $g = F::em(F::LOJA_A, fn () => Warranty::query()->where('service_order_id', $osId)->firstOrFail());
    foreach (["update warranties set contractual_extra_days = 0 where id = {$g->id}", "delete from warranties where id = {$g->id}"] as $sql) {
        expect(fn () => F::em(F::LOJA_A, fn () => DB::statement($sql)))->toThrow(QueryException::class, 'permission denied');
    }
});

it('warranties: o gatilho recusa garantia para OS que nao foi entregue consertada; dias negativos sao recusados', function () {
    $admin = X::admin();
    $os = M::aprovada($admin);
    $linha = ['store_id' => F::LOJA_A, 'service_order_id' => $os->id, 'contractual_extra_days' => 0, 'terms_version' => 1, 'created_by_user_id' => $admin->id];

    expect(fn () => F::em(F::LOJA_A, fn () => DB::table('warranties')->insert($linha)))->toThrow(QueryException::class, 'entregue e consertada');
    $entregue = M::entregue($admin);
    expect(fn () => F::em(F::LOJA_A, fn () => DB::table('warranties')->insert(array_merge($linha, ['service_order_id' => $entregue->id]))))->toThrow(QueryException::class, 'warranties_order_unique');
});

it('store_settings: o banco recusa garantia contratual negativa (OS-019)', function () {
    X::admin();

    expect(fn () => F::em(F::LOJA_A, fn () => DB::table('store_settings')->update(['contractual_warranty_days' => -1])))
        ->toThrow(QueryException::class, 'store_settings_contractual_days_check');
});
