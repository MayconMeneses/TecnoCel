<?php

use App\Domain\Finance\Actions\RecordServiceOrderCost;
use App\Domain\Finance\Models\ServiceOrderCost;
use App\Domain\Stores\PlatformConnection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\Support\AuthFixture as A;
use Tests\Support\PlatformFixture;
use Tests\Support\RlsFixture as F;
use Tests\Support\TransitionFixture as X;

// Lote 3.1 (T-11, FIN-D03 no lado dos custos; contraparte de custos do G3-03): service_order_costs e somente insercao.
beforeEach(fn () => A::isolarCache());

function custoNoBanco(int $loja = F::LOJA_A): ServiceOrderCost
{
    $admin = X::admin($loja);
    $os = X::os($loja);

    return F::em($loja, fn () => app(RecordServiceOrderCost::class)->handle($admin, $os->id, 'part', 'Tela OLED', '1', '180,00'));
}

it('catalogo: RLS ativa e forcada, politica padrao; o app tem SELECT, INSERT e UPDATE so das colunas de anulacao', function () {
    $t = DB::selectOne("select c.relrowsecurity, c.relforcerowsecurity, (select count(*) from pg_policies p where p.tablename = c.relname and p.policyname = 'store_isolation') as politicas from pg_class c where c.relname = 'service_order_costs' and c.relkind = 'r'");
    expect($t->relrowsecurity)->toBeTrue()->and($t->relforcerowsecurity)->toBeTrue()->and((int) $t->politicas)->toBe(1);

    $tabela = collect(DB::select("select privilege_type from information_schema.role_table_grants where table_name = 'service_order_costs' and grantee = 'tecnocel_app'"))->pluck('privilege_type')->all();
    $colunas = collect(DB::select("select column_name from information_schema.column_privileges where table_name = 'service_order_costs' and grantee = 'tecnocel_app' and privilege_type = 'UPDATE'"))->pluck('column_name')->all();
    expect($tabela)->toEqualCanonicalizing(['SELECT', 'INSERT'])->and($colunas)->toEqualCanonicalizing(['voided_at', 'voided_by_user_id', 'voided_reason']);
});

it('o app nao altera valor, descricao nem data, e nao apaga nem trunca custo', function () {
    $c = custoNoBanco();

    foreach (['amount = 1.00', "description = 'Outra'", "incurred_at = now() - interval '40 days'", 'recorded_by_user_id = recorded_by_user_id'] as $set) {
        expect(fn () => F::em(F::LOJA_A, fn () => DB::statement("update service_order_costs set $set where id = {$c->id}")))->toThrow(QueryException::class, 'permission denied');
    }
    expect(fn () => F::em(F::LOJA_A, fn () => DB::statement("delete from service_order_costs where id = {$c->id}")))->toThrow(QueryException::class, 'permission denied')
        ->and(fn () => F::em(F::LOJA_A, fn () => DB::statement('truncate service_order_costs')))->toThrow(QueryException::class, 'permission denied');
    expect(F::em(F::LOJA_A, fn () => ServiceOrderCost::query()->findOrFail($c->id)->amount->toDecimalString()))->toBe('180.00');
});

it('anulacao: so os tres campos juntos, com motivo; e a linha anulada nao muda mais', function () {
    $c = custoNoBanco();
    $uid = $c->recorded_by_user_id;

    expect(fn () => F::em(F::LOJA_A, fn () => DB::statement("update service_order_costs set voided_at = now() where id = {$c->id}")))->toThrow(QueryException::class, 'service_order_costs_voided_check');
    F::em(F::LOJA_A, fn () => DB::statement("update service_order_costs set voided_at = now(), voided_by_user_id = $uid, voided_reason = 'Duplicado' where id = {$c->id}"));
    expect(fn () => F::em(F::LOJA_A, fn () => DB::statement("update service_order_costs set voided_reason = 'Outro motivo' where id = {$c->id}")))->toThrow(QueryException::class, 'ja anulado')
        ->and(fn () => F::em(F::LOJA_A, fn () => DB::statement("update service_order_costs set voided_at = null, voided_by_user_id = null, voided_reason = null where id = {$c->id}")))->toThrow(QueryException::class, 'ja anulado');
});

it('o gatilho barra alteracao, segunda anulacao, DELETE e TRUNCATE ate para o dono', function () {
    if (! PlatformFixture::donoDisponivel()) {
        $this->markTestSkipped('NOT_RUN: credencial do dono ausente neste ambiente (rode no servico platform).');
    }
    $c = custoNoBanco();
    $conn = PlatformConnection::get();
    $como = fn (string $sql) => fn () => PlatformConnection::context()->run(F::LOJA_A, fn () => $conn->statement($sql));

    expect($como("update service_order_costs set amount = 1.00 where id = {$c->id}"))->toThrow(QueryException::class, 'somente insercao');
    expect($como("delete from service_order_costs where id = {$c->id}"))->toThrow(QueryException::class, 'nao pode ser apagado');
    // Sozinha, a chave estrangeira do estoque ja recusa; com CASCADE, quem barra e o gatilho.
    expect($como('truncate service_order_costs'))->toThrow(QueryException::class)
        ->and($como('truncate service_order_costs cascade'))->toThrow(QueryException::class, 'em massa');
    $como("update service_order_costs set voided_at = now(), voided_by_user_id = {$c->recorded_by_user_id}, voided_reason = 'Duplicado' where id = {$c->id}")();
    expect($como("update service_order_costs set voided_reason = 'Outro' where id = {$c->id}"))->toThrow(QueryException::class, 'ja anulado');
});

it('CHECKs e FKs compostas: categoria, quantidade, valor e OS de outra loja sao recusados pelo banco', function () {
    $c = custoNoBanco();
    $osB = X::os(F::LOJA_B);
    $base = ['store_id' => F::LOJA_A, 'service_order_id' => $c->service_order_id, 'kind' => 'part', 'description' => 'Peca', 'quantity' => 1, 'amount' => '1.00', 'recorded_by_user_id' => $c->recorded_by_user_id];
    $casos = [[['kind' => 'brinde'], 'service_order_costs_kind_check'], [['quantity' => 0], 'service_order_costs_quantity_check'],
        [['amount' => '-1.00'], 'service_order_costs_amount_check'], [['description' => ' '], 'service_order_costs_description_check'],
        [['service_order_id' => $osB->id], 'service_order_costs_order_fk']];

    foreach ($casos as [$muda, $nome]) {
        expect(fn () => F::em(F::LOJA_A, fn () => DB::table('service_order_costs')->insert(array_merge($base, $muda))))->toThrow(QueryException::class, $nome);
    }
    expect(fn () => F::em(F::LOJA_B, fn () => DB::table('service_order_costs')->insert($base)))->toThrow(QueryException::class, 'row-level security');
});

it('isolamento: sem contexto nenhum custo aparece; a loja A nao ve custos da B', function () {
    $a = custoNoBanco();
    $b = custoNoBanco(F::LOJA_B);

    expect((int) DB::selectOne('select count(*) as n from service_order_costs')->n)->toBe(0);
    $ids = F::em(F::LOJA_A, fn () => ServiceOrderCost::query()->pluck('id')->all());
    expect($ids)->toContain($a->id)->not->toContain($b->id);
});
