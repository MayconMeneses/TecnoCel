<?php

use App\Support\Tenancy\SetStoreContext;
use App\Support\Tenancy\StoreContextAlreadySetException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\Support\RlsFixture as F;

// RLS-05: o contexto nao persiste na conexao reaproveitada (commit, rollback, excecao, requisicoes seguidas).
beforeEach(fn () => F::reset());

it('RLS-05: apos commit a conexao fica sem contexto e a mesma conexao e reaproveitada', function () {
    F::semear();
    $pid = DB::selectOne('select pg_backend_pid() as p')->p;

    $dentro = F::em(F::LOJA_A, fn () => F::contextoDaConexao());

    expect($dentro)->toBe((string) F::LOJA_A)
        ->and(DB::selectOne('select pg_backend_pid() as p')->p)->toBe($pid)
        ->and(F::contextoDaConexao())->toBeNull()
        ->and(F::total())->toBe(0);
});

it('RLS-05: apos rollback por excecao a conexao fica sem contexto', function () {
    F::semear();

    expect(fn () => F::em(F::LOJA_A, function () {
        DB::table('rls_probes')->insert(['store_id' => F::LOJA_A, 'label' => 'sera-desfeito']);
        throw new RuntimeException('falha no meio');
    }))->toThrow(RuntimeException::class, 'falha no meio');

    expect(F::contextoDaConexao())->toBeNull()
        ->and(F::total())->toBe(0)
        ->and(F::em(F::LOJA_A, fn () => F::total()))->toBe(2);
});

it('RLS-05: apos erro de SQL dentro do contexto o proximo contexto parte limpo', function () {
    expect(fn () => F::em(F::LOJA_A, fn () => DB::table('rls_probes')->insert(['store_id' => F::LOJA_B, 'label' => 'x'])))
        ->toThrow(QueryException::class);

    expect(F::contextoDaConexao())->toBeNull()
        ->and(F::em(F::LOJA_B, fn () => F::contextoDaConexao()))->toBe((string) F::LOJA_B);
});

it('RLS-05: contexto aninhado ou vazado e recusado', function () {
    expect(fn () => F::em(F::LOJA_A, fn () => F::em(F::LOJA_B, fn () => 1)))
        ->toThrow(StoreContextAlreadySetException::class);

    // Contexto residual na conexao (simula vazamento): a abertura de um novo contexto recusa.
    expect(fn () => DB::transaction(function () {
        DB::select("select set_config('app.store_id', '101', true)");
        F::em(F::LOJA_B, fn () => 1);
    }))->toThrow(StoreContextAlreadySetException::class);
    expect(F::contextoDaConexao())->toBeNull();
});

it('RLS-05: duas requisicoes seguidas nao compartilham contexto; excecao na requisicao nao vaza', function () {
    F::semear();
    Route::middleware('web')->get('/_sonda', fn () => response()->json([
        'contexto' => F::contextoDaConexao(),
        'linhas' => F::total(),
        'rotulos' => DB::table('rls_probes')->orderBy('label')->pluck('label'),
    ]));
    Route::middleware('web')->get('/_sonda-erro', function () {
        throw new RuntimeException('erro na requisicao');
    });

    $a = $this->withSession([SetStoreContext::SESSION_KEY => F::LOJA_A])->get('/_sonda');
    $a->assertOk()->assertJsonPath('contexto', (string) F::LOJA_A)->assertJsonPath('rotulos', ['a1', 'a2']);
    expect(F::contextoDaConexao())->toBeNull();

    $b = $this->withSession([SetStoreContext::SESSION_KEY => F::LOJA_B])->get('/_sonda');
    $b->assertOk()->assertJsonPath('rotulos', ['b1', 'b2']);

    $anonima = $this->flushSession()->get('/_sonda');
    $anonima->assertOk()->assertJsonPath('contexto', null)->assertJsonPath('linhas', 0);

    $this->withoutExceptionHandling();
    expect(fn () => $this->withSession([SetStoreContext::SESSION_KEY => F::LOJA_A])->get('/_sonda-erro'))
        ->toThrow(RuntimeException::class);
    expect(F::contextoDaConexao())->toBeNull();
});

it('RLS-05: loja invalida na sessao responde 403 e nao abre contexto', function () {
    Route::middleware('web')->get('/_sonda-403', fn () => 'ok');

    $this->withSession([SetStoreContext::SESSION_KEY => 'abc'])->get('/_sonda-403')->assertForbidden();
    $this->withSession([SetStoreContext::SESSION_KEY => 0])->get('/_sonda-403')->assertForbidden();
    expect(F::contextoDaConexao())->toBeNull();
});
