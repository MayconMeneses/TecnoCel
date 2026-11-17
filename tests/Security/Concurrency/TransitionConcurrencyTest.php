<?php

use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Actions\TransitionServiceOrder;
use App\Domain\ServiceOrders\Data\TransitionRequest;
use App\Domain\ServiceOrders\Enums\ServiceOrderStatus as St;
use App\Domain\ServiceOrders\Enums\ServiceOrderTransition as T;
use App\Domain\ServiceOrders\Exceptions\StaleServiceOrderException;
use App\Support\Tenancy\CurrentStore;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Support\AuthFixture as A;
use Tests\Support\RlsFixture as F;
use Tests\Support\TransitionFixture as X;

// G2-02 (OS-D12): duas transicoes simultaneas na mesma OS, com DUAS conexoes reais ao PostgreSQL. A conexao A segura o
// lock da linha (transacao aberta); a B tenta e precisa esperar (lock_timeout) em vez de furar a fila. Depois que A confirma,
// a B ve a versao nova e recebe o conflito 409; so uma transicao vence.
beforeEach(function () {
    A::isolarCache();
    config(['database.connections.pgsql_b' => config('database.connections.pgsql')]);
    DB::purge('pgsql_b');
});

afterEach(fn () => DB::purge('pgsql_b'));

/** Roda o callback numa transacao da conexao B (contexto da loja e lock_timeout de 300 ms). */
function transicaoNaConexaoB(int $loja, string $padrao, Closure $callback): mixed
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

function tentarTransicao(User $ator, int $osId, T $acao, int $versao, ?string $motivo = null): mixed
{
    return app(TransitionServiceOrder::class)->handle($ator, $osId, $acao, new TransitionRequest($versao, $motivo));
}

it('G2-02: com a linha travada pela conexao A, a B espera; depois do commit de A, a B recebe 409 e so uma vence', function () {
    $padrao = DB::getDefaultConnection();
    $admin = X::admin();
    $os = X::os(F::LOJA_A, X::tecnico());
    $versaoDaTela = $os->version; // as duas "telas" abriram na mesma versao

    F::em(F::LOJA_A, function () use ($padrao, $admin, $os, $versaoDaTela): void {
        $a = tentarTransicao($admin, $os->id, T::StartDiagnosis, $versaoDaTela);
        expect($a->status)->toBe(St::InDiagnosis);
        // A ainda nao confirmou: a B nao consegue a linha.
        expect(fn () => transicaoNaConexaoB(F::LOJA_A, $padrao, fn () => tentarTransicao($admin, $os->id, T::Cancel, $versaoDaTela, 'Cliente desistiu')))
            ->toThrow(QueryException::class, 'lock timeout');
    });

    // A confirmou. A B, com a versao antiga da tela, recebe o conflito (nao sobrescreve).
    expect(fn () => transicaoNaConexaoB(F::LOJA_A, $padrao, fn () => tentarTransicao($admin, $os->id, T::Cancel, $versaoDaTela, 'Cliente desistiu')))
        ->toThrow(StaleServiceOrderException::class);

    $final = X::recarregar($os);
    expect($final->status)->toBe(St::InDiagnosis)->and($final->version)->toBe($versaoDaTela + 1)
        ->and(X::eventos($os))->toHaveCount(1);
});

it('G2-02: a B com a versao atual (depois de recarregar) consegue, uma por vez', function () {
    $padrao = DB::getDefaultConnection();
    $admin = X::admin();
    $os = X::os(F::LOJA_A, X::tecnico());
    F::em(F::LOJA_A, fn () => tentarTransicao($admin, $os->id, T::StartDiagnosis, $os->version));
    $atual = X::recarregar($os);

    $b = transicaoNaConexaoB(F::LOJA_A, $padrao, fn () => tentarTransicao($admin, $os->id, T::Cancel, $atual->version, 'Cliente desistiu'));

    expect($b->status)->toBe(St::Cancelled)->and(X::eventos($os))->toHaveCount(2);
});

it('G2-02: sem versao antiga, a segunda transicao incompativel com o novo estado e recusada pelo estado', function () {
    $padrao = DB::getDefaultConnection();
    $admin = X::admin();
    $os = X::os(F::LOJA_A, X::tecnico());
    F::em(F::LOJA_A, fn () => tentarTransicao($admin, $os->id, T::StartDiagnosis, $os->version));
    $atual = X::recarregar($os);

    // Mesma acao repetida por outra aba, ja com a versao atual: o estado de origem nao e mais "recebido".
    expect(fn () => transicaoNaConexaoB(F::LOJA_A, $padrao, fn () => tentarTransicao($admin, $os->id, T::StartDiagnosis, $atual->version)))
        ->toThrow(ValidationException::class);
});
