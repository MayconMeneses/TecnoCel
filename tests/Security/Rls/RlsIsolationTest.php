<?php

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\Support\RlsFixture as F;

// RLS-01, RLS-02, RLS-04 (complemento), RLS-09 sobre a tabela-sonda, como tecnocel_app e sem RefreshDatabase.
beforeEach(fn () => F::reset());

it('RLS-01: sem contexto SELECT devolve 0 linhas e INSERT falha', function () {
    F::semear();

    expect(F::contextoDaConexao())->toBeNull()
        ->and(F::total())->toBe(0)
        ->and(fn () => DB::table('rls_probes')->insert(['store_id' => F::LOJA_A, 'label' => 'x']))
        ->toThrow(QueryException::class);
});

it('RLS-02: com contexto A nao le, altera nem apaga linhas de B', function () {
    $ids = F::semear();

    F::em(F::LOJA_A, function () use ($ids) {
        expect(DB::table('rls_probes')->pluck('label')->sort()->values()->all())->toBe(['a1', 'a2'])
            ->and(DB::table('rls_probes')->where('id', $ids['b'][0])->count())->toBe(0)
            ->and(DB::table('rls_probes')->where('id', $ids['b'][0])->update(['label' => 'hack']))->toBe(0)
            ->and(DB::table('rls_probes')->where('id', $ids['b'][0])->delete())->toBe(0)
            ->and(DB::table('rls_probes')->delete())->toBe(2);
    });

    F::em(F::LOJA_B, fn () => expect(DB::table('rls_probes')->pluck('label')->sort()->values()->all())->toBe(['b1', 'b2']));
});

it('RLS-02: INSERT com store_id de outra loja e recusado (WITH CHECK)', function () {
    F::em(F::LOJA_A, function () {
        expect(fn () => DB::table('rls_probes')->insert(['store_id' => F::LOJA_B, 'label' => 'x']))
            ->toThrow(QueryException::class, 'row-level security');
    });
    expect(F::em(F::LOJA_B, fn () => F::total()))->toBe(0);
});

it('RLS-02: UPDATE que move a linha para outra loja e recusado', function () {
    $ids = F::semear();
    F::em(F::LOJA_A, function () use ($ids) {
        expect(fn () => DB::table('rls_probes')->where('id', $ids['a'][0])->update(['store_id' => F::LOJA_B]))
            ->toThrow(QueryException::class, 'row-level security');
    });
});

it('RLS-04: o app nao desliga a RLS (row_security=off erra em vez de contornar) nem altera a tabela', function () {
    F::semear();

    expect(fn () => DB::transaction(function () {
        DB::statement('set local row_security = off');
        DB::select('select * from rls_probes');
    }))->toThrow(QueryException::class);
    expect(fn () => DB::statement('alter table rls_probes disable row level security'))->toThrow(QueryException::class)
        ->and(fn () => DB::statement('drop policy store_isolation on rls_probes'))->toThrow(QueryException::class);

    $dono = DB::selectOne("select pg_get_userbyid(relowner) as dono from pg_class where relname = 'rls_probes'");
    expect($dono->dono)->toBe('tecnocel_owner');
});

it('RLS-09: consulta crua sem filtro, como app, devolve so a loja atual', function () {
    F::semear();

    F::em(F::LOJA_A, fn () => expect(collect(DB::select('select label from rls_probes order by label'))->pluck('label')->all())->toBe(['a1', 'a2']));
    F::em(F::LOJA_B, fn () => expect(collect(DB::select('select * from rls_probes'))->pluck('store_id')->unique()->values()->all())->toBe([F::LOJA_B]));
});
