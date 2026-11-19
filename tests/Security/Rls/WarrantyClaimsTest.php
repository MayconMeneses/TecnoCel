<?php

use App\Domain\ServiceOrders\Enums\ServiceOrderTransition as T;
use App\Domain\Stores\PlatformConnection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\Support\AuthFixture as A;
use Tests\Support\FinanceFixture as M;
use Tests\Support\PlatformFixture;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\TransitionFixture as X;
use Tests\Support\WarrantyFixture as W;

// Lote 3.5 no banco (OS-D04, OS-D05, T-11): warranty_claims com RLS, so a decisao pode ser gravada, uma vez e antes do
// conserto; o gatilho confere o vinculo com a original entregue e consertada.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

it('catalogo: RLS forcada; o app tem SELECT, INSERT e UPDATE so das colunas da decisao, sem DELETE', function () {
    $t = DB::selectOne("select c.relrowsecurity, c.relforcerowsecurity from pg_class c where c.relname = 'warranty_claims' and c.relkind = 'r'");
    $tabela = collect(DB::select("select privilege_type from information_schema.role_table_grants where table_name = 'warranty_claims' and grantee = 'tecnocel_app'"))->pluck('privilege_type')->all();
    $colunas = collect(DB::select("select column_name from information_schema.column_privileges where table_name = 'warranty_claims' and grantee = 'tecnocel_app' and privilege_type = 'UPDATE'"))->pluck('column_name')->all();

    expect($t->relrowsecurity)->toBeTrue()->and($t->relforcerowsecurity)->toBeTrue()->and($tabela)->toEqualCanonicalizing(['SELECT', 'INSERT'])
        ->and($colunas)->toEqualCanonicalizing(['coverage', 'coverage_reason', 'decided_by_user_id', 'decided_at']);
});

it('o gatilho recusa reclamacao sem OS de retorno vinculada ou com original que nao foi entregue consertada', function () {
    $admin = X::admin();
    $entregue = M::entregue($admin);
    $comum = M::aprovada($admin);
    $linha = ['store_id' => F::LOJA_A, 'service_order_id' => $comum->id, 'original_service_order_id' => $entregue->id, 'complaint_at' => now()->format('Y-m-d H:i:sP'),
        'term_state' => 'pending_definition', 'opened_by_user_id' => $admin->id];

    expect(fn () => F::em(F::LOJA_A, fn () => DB::table('warranty_claims')->insert($linha)))->toThrow(QueryException::class, 'OS de retorno vinculada');
});

it('decisao: os quatro campos juntos; depois de decidida nao muda; e nao vale depois do conserto iniciado', function () {
    $admin = X::admin();
    $tec = X::tecnico();
    $retorno = W::emDiagnostico($admin, M::entregue($admin), $tec);
    $claim = W::reclamacao($retorno);
    $agora = now()->format('Y-m-d H:i:sP');

    expect(fn () => F::em(F::LOJA_A, fn () => DB::table('warranty_claims')->where('id', $claim->id)->update(['coverage' => 'covered'])))->toThrow(QueryException::class, 'warranty_claims_decision_check');
    F::em(F::LOJA_A, fn () => DB::table('warranty_claims')->where('id', $claim->id)->update(['coverage' => 'covered', 'coverage_reason' => 'Motivo de teste valido', 'decided_by_user_id' => $tec->id, 'decided_at' => $agora]));
    expect(fn () => F::em(F::LOJA_A, fn () => DB::table('warranty_claims')->where('id', $claim->id)->update(['coverage' => 'not_covered'])))->toThrow(QueryException::class, 'imutavel')
        ->and(fn () => F::em(F::LOJA_A, fn () => DB::statement("delete from warranty_claims where id = {$claim->id}")))->toThrow(QueryException::class, 'permission denied');

    $outro = W::emDiagnostico($admin, M::entregue($admin), $tec);
    $outroClaim = W::reclamacao($outro);
    X::agir($admin, X::recarregar($outro), T::Cancel, motivo: 'Cliente desistiu do retorno');
    expect(fn () => F::em(F::LOJA_A, fn () => DB::table('warranty_claims')->where('id', $outroClaim->id)->update(['coverage' => 'covered', 'coverage_reason' => 'Motivo de teste valido', 'decided_by_user_id' => $tec->id, 'decided_at' => $agora])))
        ->toThrow(QueryException::class, 'antes do conserto');
});

it('o dono tambem nao apaga reclamacao nem muda decisao registrada', function () {
    if (! PlatformFixture::donoDisponivel()) {
        $this->markTestSkipped('NOT_RUN: credencial do dono ausente neste ambiente (rode no servico platform).');
    }
    $admin = X::admin();
    $tec = X::tecnico();
    $retorno = W::emDiagnostico($admin, M::entregue($admin), $tec);
    $claim = W::decidir($tec, $retorno, 'covered');
    $conn = PlatformConnection::get();
    $como = fn (string $sql) => fn () => PlatformConnection::context()->run(F::LOJA_A, fn () => $conn->statement($sql));

    expect($como("update warranty_claims set coverage = 'not_covered' where id = {$claim->id}"))->toThrow(QueryException::class, 'imutavel')
        ->and($como("delete from warranty_claims where id = {$claim->id}"))->toThrow(QueryException::class, 'somente insercao');
});

it('isolamento: a loja A nao ve reclamacoes da loja B', function () {
    $adminB = X::admin(F::LOJA_B);
    $retornoB = W::abrir($adminB, M::entregue($adminB, F::LOJA_B));

    expect((int) DB::selectOne('select count(*) as n from warranty_claims')->n)->toBe(0)
        ->and(F::em(F::LOJA_A, fn () => DB::table('warranty_claims')->where('service_order_id', $retornoB->id)->count()))->toBe(0);
});
