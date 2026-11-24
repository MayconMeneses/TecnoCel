<?php

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\Support\AuthFixture;
use Tests\Support\CustomerFixture as C;
use Tests\Support\RlsFixture as F;

// RLS das tabelas de clientes e de configuracao da loja (parte do RLS-10): isolamento, falha fechada e papel sem bypass.
it('customers e store_settings estao no catalogo de RLS (ativa, forcada, politica padrao)', function () {
    foreach (['customers', 'store_settings'] as $tabela) {
        $t = DB::selectOne(<<<'SQL'
            select c.relrowsecurity, c.relforcerowsecurity,
                   (select count(*) from pg_policies p where p.tablename = c.relname and p.policyname = 'store_isolation') as politicas
            from pg_class c where c.relname = ? and c.relkind = 'r'
            SQL, [$tabela]);
        expect($t->relrowsecurity)->toBeTrue("{$tabela}: RLS desativada")->and($t->relforcerowsecurity)->toBeTrue()->and((int) $t->politicas)->toBe(1);
    }
});

it('sem contexto de loja a consulta nao ve cliente algum', function () {
    C::criar(F::LOJA_A);

    expect((int) DB::selectOne('select count(*) as n from customers')->n)->toBe(0);
});

it('o contexto da loja A ve so os clientes dela, mesmo com SQL sem filtro', function () {
    $a = C::criar(F::LOJA_A);
    $b = C::criar(F::LOJA_B);

    $idsA = F::em(F::LOJA_A, fn () => collect(DB::select('select id from customers'))->pluck('id')->map(fn ($i) => (int) $i)->all());
    expect($idsA)->toContain($a->id)->not->toContain($b->id);
});

it('o banco recusa gravar cliente com store_id diferente do contexto, FK composta incluida', function () {
    F::em(F::LOJA_A, function (): void {
        expect(fn () => DB::table('customers')->insert(['store_id' => F::LOJA_B, 'name' => 'Cruzado', 'phone' => '1', 'phone_digits' => '5585999990000']))
            ->toThrow(QueryException::class);
    });
    $usuarioB = AuthFixture::usuario(F::LOJA_B);
    F::em(F::LOJA_A, function () use ($usuarioB): void {
        expect(fn () => DB::table('customers')->insert(['store_id' => F::LOJA_A, 'name' => 'Cruzado', 'phone' => '1', 'phone_digits' => '5585999990000', 'created_by_user_id' => $usuarioB->id]))
            ->toThrow(QueryException::class);
    });
});

it('o papel da aplicacao nao apaga cliente em uso (so o ja anonimizado, D-54) nem troca a loja de um cliente', function () {
    $a = C::criar(F::LOJA_A);

    F::em(F::LOJA_A, function () use ($a): void {
        expect(fn () => DB::table('customers')->where('id', $a->id)->delete())->toThrow(QueryException::class, 'depois de anonimizado');
        expect(fn () => DB::statement('truncate customers'))->toThrow(QueryException::class);
    });
    F::em(F::LOJA_A, function () use ($a): void {
        expect(fn () => DB::table('customers')->where('id', $a->id)->update(['store_id' => F::LOJA_B]))->toThrow(QueryException::class);
    });
});

it('constraints do banco: telefone e whatsapp malformados e nome curto sao recusados', function () {
    foreach ([['name' => 'A', 'phone_digits' => '5585999990000'], ['name' => 'Ok Nome', 'phone_digits' => '12'], ['name' => 'Ok Nome', 'phone_digits' => '5585999990000', 'whatsapp_phone' => '85999990000']] as $linha) {
        F::em(F::LOJA_A, function () use ($linha): void {
            expect(fn () => DB::table('customers')->insert($linha + ['store_id' => F::LOJA_A, 'phone' => '1']))->toThrow(QueryException::class);
        });
    }
});
