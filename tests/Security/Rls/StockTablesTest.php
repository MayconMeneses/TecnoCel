<?php

use App\Domain\Finance\Actions\RecordStoreSale;
use App\Domain\Stores\PlatformConnection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\Support\AuthFixture as A;
use Tests\Support\PlatformFixture;
use Tests\Support\RlsFixture as F;
use Tests\Support\StockFixture as K;
use Tests\Support\TransitionFixture as X;

// D-50: stock_items e stock_movements com RLS forcada; o livro e somente insercao (ate para o dono) e tem a regra de
// sinal por tipo no banco; o cadastro so muda precos, minimo, codigo e arquivamento; venda de aparelho tem campos certos.
beforeEach(fn () => A::isolarCache());

it('catalogo: RLS forcada; app sem DELETE; livro so SELECT e INSERT; item com UPDATE so das colunas permitidas', function () {
    foreach (['stock_items', 'stock_movements'] as $tabela) {
        $t = DB::selectOne("select c.relrowsecurity, c.relforcerowsecurity from pg_class c where c.relname = '$tabela' and c.relkind = 'r'");
        expect($t->relrowsecurity)->toBeTrue()->and($t->relforcerowsecurity)->toBeTrue();
        $privs = collect(DB::select("select privilege_type from information_schema.role_table_grants where table_name = '$tabela' and grantee = 'tecnocel_app'"))->pluck('privilege_type')->all();
        expect($privs)->toEqualCanonicalizing(['SELECT', 'INSERT']);
    }
    $colunas = collect(DB::select("select column_name from information_schema.column_privileges where table_name = 'stock_items' and grantee = 'tecnocel_app' and privilege_type = 'UPDATE'"))->pluck('column_name')->all();
    expect($colunas)->toEqualCanonicalizing(['name', 'unit_cost', 'sale_price', 'min_quantity', 'barcode', 'archived_at', 'removed_at', 'photo_version']);
});

it('o app nao altera nem apaga movimento, nao muda tipo ou IMEI do item e nao apaga item', function () {
    $item = K::item(X::admin(), 2);
    $mov = F::em(F::LOJA_A, fn () => $item->movements()->firstOrFail());

    foreach (["update stock_movements set quantity_delta = 99 where id = {$mov->id}", "delete from stock_movements where id = {$mov->id}",
        "update stock_items set device_imei = '490154203237518' where id = {$item->id}", "update stock_items set kind = 'device' where id = {$item->id}",
        "delete from stock_items where id = {$item->id}", 'truncate stock_movements'] as $sql) {
        expect(fn () => F::em(F::LOJA_A, fn () => DB::statement($sql)))->toThrow(QueryException::class, 'permission denied');
    }
});

it('regra de sinal por tipo no banco e uma baixa por venda', function () {
    $admin = X::admin();
    $item = K::item($admin, 2);
    $inserir = fn (string $tipo, int $delta, ?string $motivo = null) => F::em(F::LOJA_A, fn () => DB::table('stock_movements')->insert([
        'store_id' => F::LOJA_A, 'stock_item_id' => $item->id, 'type' => $tipo, 'quantity_delta' => $delta, 'reason' => $motivo, 'recorded_by_user_id' => $admin->id,
    ]));

    expect(fn () => $inserir('entry', -1))->toThrow(QueryException::class, 'stock_movements_type_check')
        ->and(fn () => $inserir('sale', -1))->toThrow(QueryException::class, 'stock_movements_type_check')
        ->and(fn () => $inserir('adjustment', -1))->toThrow(QueryException::class, 'stock_movements_type_check')
        ->and(fn () => $inserir('entry', 0))->toThrow(QueryException::class, 'stock_movements_delta_check');
    $venda = F::em(F::LOJA_A, fn () => app(RecordStoreSale::class)->handle($admin, 'accessory', '', '1', '50,00', '', 'pix', [], $item->public_id));
    expect(fn () => F::em(F::LOJA_A, fn () => DB::table('stock_movements')->insert([
        'store_id' => F::LOJA_A, 'stock_item_id' => $item->id, 'type' => 'sale', 'quantity_delta' => -1, 'store_sale_id' => $venda->id, 'recorded_by_user_id' => $admin->id,
    ])))->toThrow(QueryException::class, 'stock_movements_sale_once');
});

it('o dono tambem nao altera nem apaga o livro e nao apaga item (gatilhos)', function () {
    if (! PlatformFixture::donoDisponivel()) {
        $this->markTestSkipped('NOT_RUN: credencial do dono ausente neste ambiente (rode no servico platform).');
    }
    $item = K::item(X::admin(), 1);
    $conn = PlatformConnection::get();
    $como = fn (string $sql) => fn () => PlatformConnection::context()->run(F::LOJA_A, fn () => $conn->statement($sql));

    expect($como("update stock_movements set quantity_delta = 5 where stock_item_id = {$item->id}"))->toThrow(QueryException::class, 'somente insercao')
        ->and($como("delete from stock_movements where stock_item_id = {$item->id}"))->toThrow(QueryException::class, 'somente insercao')
        ->and($como("delete from stock_items where id = {$item->id}"))->toThrow(QueryException::class, 'arquive')
        ->and($como('truncate stock_movements'))->toThrow(QueryException::class, 'somente insercao');
});

it('venda: aparelho precisa de marca, modelo e estado; peca nao leva campos de aparelho; campos de aparelho nao mudam', function () {
    $admin = X::admin();
    $base = ['store_id' => F::LOJA_A, 'description' => 'Teste', 'quantity' => 1, 'unit_price' => '10.00', 'amount' => '10.00', 'method' => 'pix', 'recorded_by_user_id' => $admin->id];

    expect(fn () => F::em(F::LOJA_A, fn () => DB::table('store_sales')->insert([...$base, 'kind' => 'device'])))->toThrow(QueryException::class, 'store_sales_device_check')
        ->and(fn () => F::em(F::LOJA_A, fn () => DB::table('store_sales')->insert([...$base, 'kind' => 'part', 'device_brand' => 'X'])))->toThrow(QueryException::class, 'store_sales_device_check');
    $id = F::em(F::LOJA_A, fn () => DB::table('store_sales')->insertGetId([...$base, 'kind' => 'device', 'device_brand' => 'Moto', 'device_model' => 'G', 'device_condition' => 'new']));
    expect(fn () => F::em(F::LOJA_A, fn () => DB::statement("update store_sales set device_imei = '490154203237518' where id = $id")))->toThrow(QueryException::class, 'permission denied');
    if (PlatformFixture::donoDisponivel()) {
        $conn = PlatformConnection::get();
        expect(fn () => PlatformConnection::context()->run(F::LOJA_A, fn () => $conn->statement("update store_sales set device_imei = '490154203237518' where id = $id")))->toThrow(QueryException::class, 'somente insercao');
    }
});
