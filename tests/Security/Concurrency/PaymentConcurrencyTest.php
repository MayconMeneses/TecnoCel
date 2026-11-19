<?php

use App\Domain\Finance\Actions\RecordPayment;
use App\Domain\Finance\Models\Payment;
use App\Support\Tenancy\CurrentStore;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Support\AuthFixture as A;
use Tests\Support\FinanceFixture as M;
use Tests\Support\RlsFixture as F;
use Tests\Support\TransitionFixture as X;

// Lote 3.2 (G3-02, G3-04): dois pagamentos simultaneos na mesma OS, com DUAS conexoes reais. A conexao A grava e
// segura a trava da OS; a B espera (lock_timeout). Depois do commit de A, a B ve o saldo novo e e recusada: o teto
// nunca e furado por concorrencia.
beforeEach(function () {
    A::isolarCache();
    config(['database.connections.pgsql_b' => config('database.connections.pgsql')]);
    DB::purge('pgsql_b');
});

afterEach(fn () => DB::purge('pgsql_b'));

function pagamentoNaConexaoB(int $loja, string $padrao, Closure $callback): mixed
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

it('com a OS travada pela conexao A, a B espera; depois do commit de A, o segundo pagamento acima do saldo e recusado', function () {
    $padrao = DB::getDefaultConnection();
    $admin = X::admin();
    $os = M::entregue($admin);
    $pagar = fn (string $valor) => app(RecordPayment::class)->handle($admin, $os->id, 'pix', $valor, M::chave());

    F::em(F::LOJA_A, function () use ($padrao, $pagar): void {
        $pagar('400,00');
        expect(fn () => pagamentoNaConexaoB(F::LOJA_A, $padrao, fn () => $pagar('400,00')))->toThrow(QueryException::class, 'lock timeout');
    });

    expect(fn () => pagamentoNaConexaoB(F::LOJA_A, $padrao, fn () => $pagar('400,00')))->toThrow(ValidationException::class, 'passa do saldo');
    expect(F::em(F::LOJA_A, fn () => Payment::query()->where('service_order_id', $os->id)->count()))->toBe(1);
});

it('a mesma chave enviada pela conexao B depois do commit de A devolve o mesmo lancamento', function () {
    $padrao = DB::getDefaultConnection();
    $admin = X::admin();
    $os = M::entregue($admin);
    $chave = M::chave();
    $pagar = fn () => app(RecordPayment::class)->handle($admin, $os->id, 'pix', '100,00', $chave);

    $a = F::em(F::LOJA_A, $pagar);
    $b = pagamentoNaConexaoB(F::LOJA_A, $padrao, $pagar);

    expect($b->id)->toBe($a->id)->and(F::em(F::LOJA_A, fn () => Payment::query()->where('service_order_id', $os->id)->count()))->toBe(1);
});
