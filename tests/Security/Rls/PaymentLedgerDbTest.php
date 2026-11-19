<?php

use App\Domain\Stores\PlatformConnection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\Support\AuthFixture as A;
use Tests\Support\FinanceFixture as M;
use Tests\Support\PlatformFixture;
use Tests\Support\QuoteFixture as Q;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\TransitionFixture as X;

// Lote 3.2 no banco (T-11, FIN-D03, G3-03, G3-04, G3-08): livros somente insercao e o gatilho tg_money_guard como
// backstop, testados por SQL direto (sem passar pela Action).
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

/**
 * Linha crua de pagamento para inserir pelo SQL.
 *
 * @param  array<string, mixed>  $extra
 * @return array<string, mixed>
 */
function linhaPagamento(object $os, string $valor, array $extra = []): array
{
    return array_merge(['store_id' => $os->store_id, 'service_order_id' => $os->id, 'type' => 'payment', 'amount' => $valor,
        'method' => 'pix', 'recorded_by_user_id' => $os->received_by_user_id, 'idempotency_key' => M::chave()], $extra);
}

it('catalogo: RLS ativa e forcada nas duas tabelas; o app so tem SELECT e INSERT', function () {
    foreach (['payments', 'financial_adjustments'] as $tabela) {
        $t = DB::selectOne("select c.relrowsecurity, c.relforcerowsecurity, (select count(*) from pg_policies p where p.tablename = c.relname and p.policyname = 'store_isolation') as politicas from pg_class c where c.relname = '$tabela' and c.relkind = 'r'");
        expect($t->relrowsecurity)->toBeTrue()->and($t->relforcerowsecurity)->toBeTrue()->and((int) $t->politicas)->toBe(1);
        $priv = collect(DB::select("select privilege_type from information_schema.role_table_grants where table_name = '$tabela' and grantee = 'tecnocel_app'"))->pluck('privilege_type')->all();
        expect($priv)->toEqualCanonicalizing(['SELECT', 'INSERT']);
    }
});

it('G3-03: o app nao altera, apaga nem trunca pagamento ou ajuste', function () {
    $admin = X::admin();
    $os = M::entregue($admin);
    $p = M::pagar($admin, $os, '100,00');
    $aj = M::ajustar($admin, $os, 'surcharge', '10,00');

    foreach (["update payments set amount = 1.00 where id = {$p->id}", "delete from payments where id = {$p->id}", 'truncate payments',
        "update financial_adjustments set amount = 1.00 where id = {$aj->id}", "delete from financial_adjustments where id = {$aj->id}"] as $sql) {
        expect(fn () => F::em(F::LOJA_A, fn () => DB::statement($sql)))->toThrow(QueryException::class, 'permission denied');
    }
});

it('G3-03: o gatilho barra UPDATE, DELETE e TRUNCATE ate para o dono', function () {
    if (! PlatformFixture::donoDisponivel()) {
        $this->markTestSkipped('NOT_RUN: credencial do dono ausente neste ambiente (rode no servico platform).');
    }
    $admin = X::admin();
    $os = M::entregue($admin);
    $p = M::pagar($admin, $os, '100,00');
    $conn = PlatformConnection::get();
    $como = fn (string $sql) => fn () => PlatformConnection::context()->run(F::LOJA_A, fn () => $conn->statement($sql));

    foreach (["update payments set amount = 1.00 where id = {$p->id}", "delete from payments where id = {$p->id}", 'truncate payments', 'truncate financial_adjustments'] as $sql) {
        expect($como($sql))->toThrow(QueryException::class, 'imutavel');
    }
});

it('G3-08 no banco: pagamento sem versao aprovada e recusado pelo gatilho', function () {
    $admin = X::admin();
    $os = Q::osEmDiagnostico();
    Q::enviar($admin, Q::rascunho($admin, $os));

    expect(fn () => F::em(F::LOJA_A, fn () => DB::table('payments')->insert(linhaPagamento($os, '10.00'))))->toThrow(QueryException::class, 'D-22');
});

it('G3-04 no banco: pagamento acima do teto e estorno acima do saldo estornavel sao recusados pelo gatilho', function () {
    $admin = X::admin();
    $os = M::entregue($admin);
    $p = M::pagar($admin, $os, '500,00');

    expect(fn () => F::em(F::LOJA_A, fn () => DB::table('payments')->insert(linhaPagamento($os, '50.01'))))->toThrow(QueryException::class, 'acima do saldo da OS');
    $estorno = ['type' => 'refund', 'refund_of_payment_id' => $p->id, 'reason' => 'Teste de estorno'];
    expect(fn () => F::em(F::LOJA_A, fn () => DB::table('payments')->insert(linhaPagamento($os, '500.01', $estorno))))->toThrow(QueryException::class, 'saldo estornavel');
    expect(F::em(F::LOJA_A, fn () => DB::table('payments')->insert(linhaPagamento($os, '500.00', $estorno))))->toBeTrue();
});

it('no banco: ajuste nao deixa o cobrado abaixo do recebido; estorno precisa apontar pagamento da mesma OS', function () {
    $admin = X::admin();
    $os = M::entregue($admin);
    $outra = M::entregue($admin);
    $p = M::pagar($admin, $os, '500,00');
    $ajuste = ['store_id' => F::LOJA_A, 'service_order_id' => $os->id, 'amount' => '-50.01', 'reason' => 'Teste de ajuste', 'created_by_user_id' => $admin->id];

    expect(fn () => F::em(F::LOJA_A, fn () => DB::table('financial_adjustments')->insert($ajuste)))->toThrow(QueryException::class, 'abaixo do recebido');
    expect(fn () => F::em(F::LOJA_A, fn () => DB::table('payments')->insert(linhaPagamento($outra, '1.00', ['type' => 'refund', 'refund_of_payment_id' => $p->id, 'reason' => 'Teste de estorno']))))
        ->toThrow(QueryException::class, 'mesma OS');
});

it('CHECKs: valor zero, metodo invalido, estorno sem motivo, pagamento com origem e chave repetida sao recusados', function () {
    $admin = X::admin();
    $os = M::entregue($admin);
    $p = M::pagar($admin, $os, '10,00');
    $casos = [[['amount' => '0.00'], 'payments_amount_check'], [['method' => 'boleto'], 'payments_method_check'],
        [['type' => 'refund', 'refund_of_payment_id' => $p->id], 'payments_refund_reason_check'],
        [['refund_of_payment_id' => $p->id], 'payments_refund_link_check'], [['idempotency_key' => $p->idempotency_key], 'payments_idempotency_unique']];

    foreach ($casos as [$muda, $nome]) {
        expect(fn () => F::em(F::LOJA_A, fn () => DB::table('payments')->insert(linhaPagamento($os, '1.00', $muda))))->toThrow(QueryException::class, $nome);
    }
});

it('isolamento: sem contexto nada aparece; a loja A nao ve pagamentos da B nem grava em OS da B', function () {
    $a = M::pagar(X::admin(), M::entregue(X::admin()), '10,00');
    $osB = M::entregue(X::admin(F::LOJA_B), F::LOJA_B);
    $b = M::pagar(X::admin(F::LOJA_B), $osB, '10,00');

    expect((int) DB::selectOne('select count(*) as n from payments')->n)->toBe(0);
    $ids = F::em(F::LOJA_A, fn () => collect(DB::select('select id from payments'))->pluck('id')->map(fn ($i) => (int) $i)->all());
    expect($ids)->toContain($a->id)->not->toContain($b->id);
    expect(fn () => F::em(F::LOJA_A, fn () => DB::table('payments')->insert(linhaPagamento($osB, '1.00'))))->toThrow(QueryException::class);
});
