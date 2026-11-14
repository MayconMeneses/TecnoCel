<?php

use App\Domain\Identity\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\Support\AuthFixture as A;
use Tests\Support\RlsFixture as F;

// RLS-07: find_login_by_email devolve so user_id e store_id, so de usuario ativo em loja ativa.

it('a funcao devolve exatamente user_id e store_id, sem hash nem outros campos', function () {
    $user = A::usuario();

    $linhas = DB::select('select * from app_private.find_login_by_email(?)', [strtoupper($user->email)]);

    expect($linhas)->toHaveCount(1)
        ->and(array_keys((array) $linhas[0]))->toBe(['user_id', 'store_id'])
        ->and((int) $linhas[0]->user_id)->toBe($user->id)
        ->and((int) $linhas[0]->store_id)->toBe(F::LOJA_A)
        ->and(json_encode($linhas))->not->toContain('$2y$');
});

it('a funcao nao devolve usuario inativo, de loja suspensa nem e-mail inexistente', function () {
    $inativo = A::usuario(F::LOJA_A, ['status' => 'inactive']);
    $suspensa = A::usuario(A::SUSPENSA);

    foreach ([$inativo->email, $suspensa->email, 'ninguem@teste.local'] as $email) {
        expect(DB::select('select * from app_private.find_login_by_email(?)', [$email]))->toBe([]);
    }
});

it('a funcao tem SECURITY DEFINER, search_path fixo e nenhum EXECUTE publico', function () {
    $f = DB::selectOne(<<<'SQL'
        select p.prosecdef, p.proconfig, has_function_privilege('public', p.oid, 'EXECUTE') as publico,
               has_function_privilege('tecnocel_app', p.oid, 'EXECUTE') as app
        from pg_proc p join pg_namespace n on n.oid = p.pronamespace
        where n.nspname = 'app_private' and p.proname = 'find_login_by_email'
        SQL);

    expect($f->prosecdef)->toBeTrue()
        ->and((string) $f->proconfig)->toContain('search_path=pg_catalog, pg_temp')
        ->and($f->publico)->toBeFalse()
        ->and($f->app)->toBeTrue();
});

it('sem contexto a aplicacao nao le nenhum usuario (RLS na tabela users)', function () {
    A::usuario();
    A::usuario(F::LOJA_B);

    expect((int) DB::selectOne('select count(*) as n from users')->n)->toBe(0);
});

it('no contexto da loja B o usuario da loja A nao e carregado nem alterado', function () {
    $userA = A::usuario(F::LOJA_A);

    F::em(F::LOJA_B, function () use ($userA) {
        expect(User::query()->find($userA->id))->toBeNull()
            ->and(DB::table('users')->where('id', $userA->id)->count())->toBe(0)
            ->and(DB::table('users')->where('id', $userA->id)->update(['name' => 'invadido']))->toBe(0);
    });
    expect(A::recarregar($userA)->name)->toBe('Usuario Teste');
});

it('o banco recusa e-mail repetido entre lojas e e-mail com maiusculas', function () {
    $user = A::usuario(F::LOJA_A);

    expect(fn () => A::usuario(F::LOJA_B, ['email' => $user->email]))->toThrow(QueryException::class);
    expect(fn () => A::usuario(F::LOJA_B, ['email' => 'MAIUSCULO'.bin2hex(random_bytes(3)).'@teste.local']))->toThrow(QueryException::class);
});

it('a aplicacao nao tem DELETE nem TRUNCATE em users', function () {
    $priv = collect(DB::select("select privilege_type from information_schema.role_table_grants where table_name = 'users' and grantee = 'tecnocel_app'"))->pluck('privilege_type')->sort()->values()->all();

    expect($priv)->toBe(['INSERT', 'SELECT', 'UPDATE']);
});
