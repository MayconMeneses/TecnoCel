<?php

use App\Domain\Finance\Actions\RecordStoreSale;
use App\Domain\Finance\Models\StoreSale;
use App\Support\Tenancy\CurrentStore;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Support\AuthFixture as A;
use Tests\Support\RlsFixture as F;
use Tests\Support\StockFixture as K;
use Tests\Support\TransitionFixture as X;

// D-50: duas vendas da ultima unidade ao mesmo tempo, com DUAS conexoes reais. A conexao A vende e segura a trava do
// item; a B espera (lock_timeout). Depois do commit de A, a B ve o saldo zerado e e recusada: estoque nunca negativo.
beforeEach(function () {
    A::isolarCache();
    config(['database.connections.pgsql_b' => config('database.connections.pgsql')]);
    DB::purge('pgsql_b');
});

afterEach(fn () => DB::purge('pgsql_b'));

function vendaNaConexaoB(int $loja, string $padrao, Closure $callback): mixed
{
    $b = DB::connection('pgsql_b');
    $b->beginTransaction();
    DB::setDefaultConnection('pgsql_b');
    $atual = app(CurrentStore::class);
    $jaTinha = $atual->has();
    try {
        $b->select("select set_config('app.store_id', ?, true)", [(string) $loja]);
        $b->statement("set local lock_timeout = '300ms'");
        if (! $jaTinha) {
            $atual->set($loja);
        }
        $resultado = $callback();
        $b->commit();

        return $resultado;
    } catch (Throwable $e) {
        $b->rollBack();
        throw $e;
    } finally {
        if (! $jaTinha) {
            $atual->clear();
        }
        DB::setDefaultConnection($padrao);
    }
}

it('com o item travado pela conexao A, a B espera; depois do commit de A, a segunda venda da ultima unidade e recusada', function () {
    $padrao = DB::getDefaultConnection();
    $admin = X::admin();
    $item = K::item($admin, 1);
    $vender = fn () => app(RecordStoreSale::class)->handle($admin, 'accessory', '', '1', '50,00', '', 'pix', [], $item->public_id);

    F::em(F::LOJA_A, function () use ($padrao, $vender): void {
        $vender();
        expect(fn () => vendaNaConexaoB(F::LOJA_A, $padrao, $vender))->toThrow(QueryException::class, 'lock timeout');
    });

    expect(fn () => vendaNaConexaoB(F::LOJA_A, $padrao, $vender))->toThrow(ValidationException::class, 'Sem estoque');
    expect(K::saldo($item))->toBe(0)->and(F::em(F::LOJA_A, fn () => StoreSale::query()->where('stock_item_id', $item->id)->count()))->toBe(1);
});
