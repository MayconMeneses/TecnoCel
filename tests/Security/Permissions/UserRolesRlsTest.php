<?php

use App\Domain\Identity\Enums\Role;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;

it('user_roles: uma loja nao enxerga nem altera papeis da outra', function () {
    $a = R::usuario([Role::Attendant], F::LOJA_A, mfa: false);
    $b = R::usuario([Role::Technician], F::LOJA_B, mfa: false);

    F::em(F::LOJA_A, function () use ($a, $b): void {
        $ids = DB::table('user_roles')->pluck('user_id')->map(fn ($i) => (int) $i)->all();
        expect($ids)->toContain($a->id)->not->toContain($b->id)
            ->and(DB::table('user_roles')->where('user_id', $b->id)->delete())->toBe(0);
    });
    F::em(F::LOJA_B, fn () => expect(DB::table('user_roles')->where('user_id', $b->id)->count())->toBe(1));
});

it('user_roles: o banco barra papel da loja A ligado a usuario da loja B (FK composta) e papel invalido', function () {
    $b = R::usuario([], F::LOJA_B, mfa: false);

    F::em(F::LOJA_A, function () use ($b): void {
        expect(fn () => DB::transaction(fn () => DB::table('user_roles')->insert(['store_id' => F::LOJA_A, 'user_id' => $b->id, 'role' => 'attendant'])))
            ->toThrow(QueryException::class);
    });
    $a = R::usuario([], F::LOJA_A, mfa: false);
    F::em(F::LOJA_A, function () use ($a): void {
        expect(fn () => DB::transaction(fn () => DB::table('user_roles')->insert(['store_id' => F::LOJA_A, 'user_id' => $a->id, 'role' => 'superuser'])))
            ->toThrow(QueryException::class);
    });
});

it('o papel da aplicacao nao apaga usuarios (so desativa) e nao altera linhas de user_roles', function () {
    $priv = fn (string $tabela) => collect(DB::select("select privilege_type from information_schema.role_table_grants where table_name = ? and grantee = 'tecnocel_app'", [$tabela]))->pluck('privilege_type')->all();

    expect($priv('users'))->not->toContain('DELETE')
        ->and($priv('user_roles'))->toEqualCanonicalizing(['SELECT', 'INSERT', 'DELETE']);
});
