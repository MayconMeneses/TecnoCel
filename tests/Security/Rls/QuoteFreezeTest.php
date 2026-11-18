<?php

use App\Domain\Quotes\Models\QuoteItem;
use App\Domain\Stores\PlatformConnection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\Support\AuthFixture as A;
use Tests\Support\PlatformFixture;
use Tests\Support\QuoteFixture as Q;
use Tests\Support\RlsFixture as F;
use Tests\Support\TransitionFixture as X;

// G2-03 (OS-013, DB-009, RLS): congelamento da versao enviada no banco, RLS, FKs compostas e uma versao aberta por OS.
beforeEach(fn () => A::isolarCache());

/** @return array{0: object, 1: int, 2: int} versao enviada, id do primeiro item, id da OS */
function versaoEnviada(int $loja = F::LOJA_A): array
{
    $admin = X::admin($loja);
    $os = Q::osEmDiagnostico($loja);
    $v = Q::enviar($admin, Q::rascunho($admin, $os));
    $item = F::em($loja, fn () => QuoteItem::query()->where('quote_version_id', $v->id)->orderBy('position')->firstOrFail());

    return [$v, $item->id, $os->id];
}

it('as duas tabelas de orcamento estao no catalogo de RLS e o app nunca recebe DELETE de versao', function () {
    foreach (['service_order_quote_versions', 'service_order_quote_items'] as $tabela) {
        $t = DB::selectOne("select c.relrowsecurity, c.relforcerowsecurity, (select count(*) from pg_policies p where p.tablename = c.relname and p.policyname = 'store_isolation') as politicas from pg_class c where c.relname = '$tabela' and c.relkind = 'r'");
        expect($t->relrowsecurity)->toBeTrue()->and($t->relforcerowsecurity)->toBeTrue()->and((int) $t->politicas)->toBe(1);
    }
    $priv = fn (string $t) => collect(DB::select("select privilege_type from information_schema.role_table_grants where table_name = '$t' and grantee = 'tecnocel_app'"))->pluck('privilege_type')->all();
    expect($priv('service_order_quote_versions'))->toEqualCanonicalizing(['SELECT', 'INSERT', 'UPDATE'])
        ->and($priv('service_order_quote_items'))->toEqualCanonicalizing(['SELECT', 'INSERT', 'UPDATE', 'DELETE']);
});

it('G2-03: o gatilho barra UPDATE, DELETE e INSERT de item em versao enviada, ate pela conexao do app', function () {
    [$v, $itemId] = versaoEnviada();

    foreach (["update service_order_quote_items set unit_price = 1.00 where id = $itemId", "delete from service_order_quote_items where id = $itemId",
        'insert into service_order_quote_items (store_id, quote_version_id, position, kind, description, quantity, unit_price) values ('.F::LOJA_A.", {$v->id}, 9, 'part', 'Extra', 1, 1.00)"] as $sql) {
        expect(fn () => F::em(F::LOJA_A, fn () => DB::statement($sql)))->toThrow(QueryException::class, 'versao de orcamento congelada');
    }
    expect(F::em(F::LOJA_A, fn () => QuoteItem::query()->where('quote_version_id', $v->id)->count()))->toBe(2);
});

it('G2-03: o gatilho barra UPDATE de item e de valores da versao enviada ate para o dono', function () {
    if (! PlatformFixture::donoDisponivel()) {
        $this->markTestSkipped('NOT_RUN: credencial do dono ausente neste ambiente (rode no servico platform).');
    }
    [$v, $itemId] = versaoEnviada();
    $conn = PlatformConnection::get();
    $como = fn (string $sql) => fn () => PlatformConnection::context()->run(F::LOJA_A, fn () => $conn->statement($sql));

    expect($como("update service_order_quote_items set unit_price = 1.00 where id = $itemId"))->toThrow(QueryException::class, 'congelada');
    expect($como("delete from service_order_quote_items where id = $itemId"))->toThrow(QueryException::class, 'congelada');
    expect($como("update service_order_quote_versions set subtotal_amount = 1.00, total_amount = 1.00, discount_amount = 0 where id = {$v->id}"))->toThrow(QueryException::class, 'conteudo nao muda');
    expect($como("update service_order_quote_versions set notes = 'x' where id = {$v->id}"))->toThrow(QueryException::class, 'conteudo nao muda');
    expect($como("delete from service_order_quote_versions where id = {$v->id}"))->toThrow(QueryException::class, 'nao pode ser apagada');
    expect(Q::recarregar($v)->total_amount->toDecimalString())->toBe('550.00');
});

it('versao enviada: valores, observacao e envio nao mudam; DELETE de versao nao e permitido ao app', function () {
    [$v] = versaoEnviada();

    foreach (['subtotal_amount = 1.00, discount_amount = 0, total_amount = 1.00', "notes = 'adulterada'", "status = 'draft'", "sent_at = now() - interval '1 day'"] as $set) {
        expect(fn () => F::em(F::LOJA_A, fn () => DB::statement("update service_order_quote_versions set $set where id = {$v->id}")))->toThrow(QueryException::class);
    }
    expect(fn () => F::em(F::LOJA_A, fn () => DB::statement("delete from service_order_quote_versions where id = {$v->id}")))->toThrow(QueryException::class, 'permission denied');
    expect(Q::recarregar($v)->total_amount->toDecimalString())->toBe('550.00');
});

it('rascunho continua editavel no banco e so passa a enviado com itens cujo subtotal confere', function () {
    $admin = X::admin();
    $v = Q::rascunho($admin, Q::osEmDiagnostico());

    expect(F::em(F::LOJA_A, fn () => DB::table('service_order_quote_versions')->where('id', $v->id)->update(['notes' => 'ok'])))->toBe(1);
    expect(fn () => F::em(F::LOJA_A, fn () => DB::table('service_order_quote_versions')->where('id', $v->id)->update(['status' => 'sent', 'sent_by_user_id' => $admin->id, 'subtotal_amount' => 10, 'discount_amount' => 0, 'total_amount' => 10])))
        ->toThrow(QueryException::class, 'subtotal diverge');
});

it('desconto percentual: o banco confere o arredondamento e congela os pontos-base depois do envio', function () {
    $admin = X::admin();
    $rascunho = Q::rascunho($admin, Q::osEmDiagnostico(), Q::dados(null, 'percent', '10'));
    expect($rascunho->discount_basis_points)->toBe(1000)->and($rascunho->discount_amount->toDecimalString())->toBe('55.00');

    // 5% de 550,00 seria 27,50: pontos-base que nao batem com o valor sao recusados ate no rascunho.
    expect(fn () => F::em(F::LOJA_A, fn () => DB::table('service_order_quote_versions')->where('id', $rascunho->id)->update(['discount_basis_points' => 500])))
        ->toThrow(QueryException::class, 'quote_versions_discount_percent_check');

    $enviada = Q::enviar($admin, $rascunho);
    expect($enviada->discount_basis_points)->toBe(1000);
    expect(fn () => F::em(F::LOJA_A, fn () => DB::table('service_order_quote_versions')->where('id', $enviada->id)->update(['discount_basis_points' => null])))
        ->toThrow(QueryException::class, 'desconto nao muda');
    expect(Q::recarregar($enviada)->discount_basis_points)->toBe(1000);
});

it('uma versao aberta por OS tambem no banco, e FKs compostas barram OS e versao de outra loja', function () {
    $admin = X::admin();
    $os = Q::osEmDiagnostico();
    $v = Q::rascunho($admin, $os);
    $osB = Q::osEmDiagnostico(F::LOJA_B);
    $base = ['store_id' => F::LOJA_A, 'service_order_id' => $os->id, 'number' => 2, 'created_by_user_id' => $admin->id];

    expect(fn () => F::em(F::LOJA_A, fn () => DB::table('service_order_quote_versions')->insert($base)))->toThrow(QueryException::class, 'quote_versions_one_open');
    expect(fn () => F::em(F::LOJA_A, fn () => DB::table('service_order_quote_versions')->insert(array_merge($base, ['service_order_id' => $osB->id]))))->toThrow(QueryException::class, 'quote_versions_order_fk');
    $itemB = ['store_id' => F::LOJA_B, 'quote_version_id' => $v->id, 'position' => 9, 'kind' => 'part', 'description' => 'Peca', 'quantity' => 1, 'unit_price' => 1];
    expect(fn () => F::em(F::LOJA_B, fn () => DB::table('service_order_quote_items')->insert($itemB)))->toThrow(QueryException::class, 'quote_items_version_fk');
    expect(fn () => F::em(F::LOJA_B, fn () => DB::table('service_order_quote_versions')->insert(array_merge($base, ['store_id' => F::LOJA_A]))))->toThrow(QueryException::class, 'row-level security');
});

it('CHECKs de item: quantidade, preco, tipo e descricao invalidos sao recusados pelo banco', function () {
    $v = Q::rascunho(X::admin(), Q::osEmDiagnostico());
    $base = ['store_id' => F::LOJA_A, 'quote_version_id' => $v->id, 'position' => 9, 'kind' => 'part', 'description' => 'Peca', 'quantity' => 1, 'unit_price' => 1];
    $casos = [[['quantity' => 0], 'quote_items_quantity_check'], [['unit_price' => -1], 'quote_items_unit_price_check'], [['kind' => 'brinde'], 'quote_items_kind_check'], [['description' => ' '], 'quote_items_description_check']];

    foreach ($casos as [$muda, $nome]) {
        expect(fn () => F::em(F::LOJA_A, fn () => DB::table('service_order_quote_items')->insert(array_merge($base, $muda))))->toThrow(QueryException::class, $nome);
    }
});

it('isolamento: sem contexto nenhuma versao aparece; a loja A nao ve versoes nem itens da B', function () {
    [$vA] = versaoEnviada();
    [$vB] = versaoEnviada(F::LOJA_B);

    expect((int) DB::selectOne('select count(*) as n from service_order_quote_versions')->n)->toBe(0)
        ->and((int) DB::selectOne('select count(*) as n from service_order_quote_items')->n)->toBe(0);
    $ids = F::em(F::LOJA_A, fn () => collect(DB::select('select id from service_order_quote_versions'))->pluck('id')->map(fn ($i) => (int) $i)->all());
    expect($ids)->toContain($vA->id)->not->toContain($vB->id);
});
