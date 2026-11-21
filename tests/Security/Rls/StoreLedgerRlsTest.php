<?php

use App\Domain\Finance\Actions\RecordStoreExpense;
use App\Domain\Finance\Actions\RecordStoreSale;
use App\Domain\Finance\Models\StoreExpense;
use App\Domain\Finance\Models\StoreSale;
use App\Domain\Stores\PlatformConnection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\Support\AuthFixture as A;
use Tests\Support\PlatformFixture;
use Tests\Support\RlsFixture as F;
use Tests\Support\TransitionFixture as X;

// D-42: store_expenses e store_sales seguem o padrao do livro de custos (T-11): somente insercao, anulacao com motivo,
// RLS forcada e o app sem DELETE nem alteracao de valor.
beforeEach(fn () => A::isolarCache());

function despesaNoBanco(int $loja = F::LOJA_A): StoreExpense
{
    $admin = X::admin($loja);

    return F::em($loja, fn () => app(RecordStoreExpense::class)->handle($admin, 'rent', 'Aluguel de teste', '1.500,00', now('America/Fortaleza')->format('Y-m-d')));
}

function vendaNoBanco(int $loja = F::LOJA_A): StoreSale
{
    $admin = X::admin($loja);

    return F::em($loja, fn () => app(RecordStoreSale::class)->handle($admin, 'accessory', 'Capinha', '2', '35,00', '12,00', 'pix'));
}

it('catalogo: RLS ativa e forcada, politica padrao; o app tem SELECT, INSERT e UPDATE so das colunas de anulacao', function () {
    foreach (['store_expenses', 'store_sales'] as $tabela) {
        $t = DB::selectOne("select c.relrowsecurity, c.relforcerowsecurity, (select count(*) from pg_policies p where p.tablename = c.relname and p.policyname = 'store_isolation') as politicas from pg_class c where c.relname = '$tabela' and c.relkind = 'r'");
        expect($t->relrowsecurity)->toBeTrue()->and($t->relforcerowsecurity)->toBeTrue()->and((int) $t->politicas)->toBe(1);
        $privs = collect(DB::select("select privilege_type from information_schema.role_table_grants where table_name = '$tabela' and grantee = 'tecnocel_app'"))->pluck('privilege_type')->all();
        $colunas = collect(DB::select("select column_name from information_schema.column_privileges where table_name = '$tabela' and grantee = 'tecnocel_app' and privilege_type = 'UPDATE'"))->pluck('column_name')->all();
        expect($privs)->toEqualCanonicalizing(['SELECT', 'INSERT'])->and($colunas)->toEqualCanonicalizing(['voided_at', 'voided_by_user_id', 'voided_reason']);
    }
});

it('o app nao altera valor nem data e nao apaga nem trunca despesa ou venda', function () {
    $d = despesaNoBanco();
    $v = vendaNoBanco();

    foreach ([['store_expenses', $d->id, 'amount = 1.00'], ['store_expenses', $d->id, "spent_at = now() - interval '40 days'"], ['store_sales', $v->id, 'amount = 1.00'], ['store_sales', $v->id, "sold_at = now() - interval '40 days'"]] as [$t, $id, $set]) {
        expect(fn () => F::em(F::LOJA_A, fn () => DB::statement("update $t set $set where id = $id")))->toThrow(QueryException::class, 'permission denied');
    }
    foreach (['store_expenses' => $d->id, 'store_sales' => $v->id] as $t => $id) {
        expect(fn () => F::em(F::LOJA_A, fn () => DB::statement("delete from $t where id = $id")))->toThrow(QueryException::class, 'permission denied')
            ->and(fn () => F::em(F::LOJA_A, fn () => DB::statement("truncate $t")))->toThrow(QueryException::class, 'permission denied');
    }
});

it('anulacao: so os tres campos juntos, com motivo; a linha anulada nao muda mais', function () {
    $v = vendaNoBanco();
    $uid = $v->recorded_by_user_id;

    expect(fn () => F::em(F::LOJA_A, fn () => DB::statement("update store_sales set voided_at = now() where id = {$v->id}")))->toThrow(QueryException::class, 'store_sales_voided_check');
    F::em(F::LOJA_A, fn () => DB::statement("update store_sales set voided_at = now(), voided_by_user_id = $uid, voided_reason = 'Duplicada' where id = {$v->id}"));
    expect(fn () => F::em(F::LOJA_A, fn () => DB::statement("update store_sales set voided_reason = 'Outro' where id = {$v->id}")))->toThrow(QueryException::class, 'ja anulada');
});

it('o gatilho barra alteracao, DELETE e TRUNCATE ate para o dono', function () {
    if (! PlatformFixture::donoDisponivel()) {
        $this->markTestSkipped('NOT_RUN: credencial do dono ausente neste ambiente (rode no servico platform).');
    }
    $d = despesaNoBanco();
    $conn = PlatformConnection::get();
    $como = fn (string $sql) => fn () => PlatformConnection::context()->run(F::LOJA_A, fn () => $conn->statement($sql));

    expect($como("update store_expenses set amount = 1.00 where id = {$d->id}"))->toThrow(QueryException::class, 'somente insercao');
    expect($como("delete from store_expenses where id = {$d->id}"))->toThrow(QueryException::class, 'nao pode ser apagada');
    // D-50: com o estoque apontando para store_sales, o TRUNCATE simples ja para na FK; com CASCADE chega ao gatilho.
    expect($como('truncate store_sales'))->toThrow(QueryException::class, 'foreign key');
    expect($como('truncate store_sales cascade'))->toThrow(QueryException::class, 'em massa');
    expect($como('truncate store_expenses'))->toThrow(QueryException::class, 'em massa');
});

it('CHECKs: categoria, valor, total diferente de quantidade x preco e forma de pagamento sao recusados pelo banco', function () {
    $v = vendaNoBanco();
    $base = ['store_id' => F::LOJA_A, 'kind' => 'part', 'description' => 'Tela', 'quantity' => 2, 'unit_price' => '10.00', 'amount' => '20.00', 'method' => 'pix', 'recorded_by_user_id' => $v->recorded_by_user_id];
    $casos = [[['kind' => 'servico'], 'store_sales_kind_check'], [['amount' => '19.00'], 'store_sales_amount_check'],
        [['method' => 'boleto'], 'store_sales_method_check'], [['unit_cost' => '5.00', 'cost_amount' => '6.00'], 'store_sales_cost_check']];
    foreach ($casos as [$muda, $nome]) {
        expect(fn () => F::em(F::LOJA_A, fn () => DB::table('store_sales')->insert(array_merge($base, $muda))))->toThrow(QueryException::class, $nome);
    }
    $despesa = ['store_id' => F::LOJA_A, 'category' => 'cafezinho', 'description' => 'X', 'amount' => '0.00', 'spent_at' => now(), 'recorded_by_user_id' => $v->recorded_by_user_id];
    expect(fn () => F::em(F::LOJA_A, fn () => DB::table('store_expenses')->insert($despesa)))->toThrow(QueryException::class, 'store_expenses_');
    expect(fn () => F::em(F::LOJA_B, fn () => DB::table('store_sales')->insert($base)))->toThrow(QueryException::class, 'row-level security');
});

it('isolamento: sem contexto nada aparece; a loja A nao ve despesas nem vendas da B', function () {
    $a = [despesaNoBanco(), vendaNoBanco()];
    $b = [despesaNoBanco(F::LOJA_B), vendaNoBanco(F::LOJA_B)];

    expect((int) DB::selectOne('select count(*) as n from store_expenses')->n + (int) DB::selectOne('select count(*) as n from store_sales')->n)->toBe(0);
    $despesas = F::em(F::LOJA_A, fn () => StoreExpense::query()->pluck('id')->all());
    $vendas = F::em(F::LOJA_A, fn () => StoreSale::query()->pluck('id')->all());
    expect($despesas)->toContain($a[0]->id)->not->toContain($b[0]->id)
        ->and($vendas)->toContain($a[1]->id)->not->toContain($b[1]->id);
});
