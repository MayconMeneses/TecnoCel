<?php

use App\Domain\Identity\Actions\ListUsers;
use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\Models\User;
use App\Domain\SupportMode\Actions\EnsureSupportUser;
use App\Domain\SupportMode\SupportAccess;
use App\Support\Tenancy\LoginLookup;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Tests\Support\RlsFixture;
use Tests\Support\RoleFixture;

// Usuario "Suporte" por loja (D-81, T-21): unico, fora do login, da lista e da gestao de usuarios, sem permissao
// propria fora de uma sessao de suporte conferida.

function suporteDa(int $loja): User
{
    return RlsFixture::em($loja, fn () => app(EnsureSupportUser::class)->handle($loja));
}

it('cria um usuario Suporte por loja e repete o mesmo nas entradas seguintes', function () {
    $a = suporteDa(RlsFixture::LOJA_A);
    expect(suporteDa(RlsFixture::LOJA_A)->id)->toBe($a->id)
        ->and($a->isSupport())->toBeTrue()->and($a->store_id)->toBe(RlsFixture::LOJA_A)
        ->and(suporteDa(RlsFixture::LOJA_B)->id)->not->toBe($a->id);
    expect(RlsFixture::em(RlsFixture::LOJA_A, fn () => DB::table('users')->where('kind', 'support')->count()))->toBe(1);
});

it('o banco recusa um segundo Suporte na mesma loja e um tipo desconhecido', function (string $tipo) {
    suporteDa(RlsFixture::LOJA_A);
    RlsFixture::em(RlsFixture::LOJA_A, fn () => DB::table('users')->insert([
        'store_id' => RlsFixture::LOJA_A, 'name' => 'X', 'email' => 'x'.bin2hex(random_bytes(4)).'@teste.local', 'password' => 'x', 'kind' => $tipo,
    ]));
})->throws(QueryException::class)->with(['support', 'admin']);

it('o login nao acha o usuario Suporte, mas acha um funcionario', function () {
    $suporte = suporteDa(RlsFixture::LOJA_A);
    $func = RoleFixture::usuario([Role::Attendant]);
    expect(app(LoginLookup::class)->find($suporte->email))->toBe([])
        ->and(app(LoginLookup::class)->find($func->email))->toBe([['user_id' => $func->id, 'store_id' => RlsFixture::LOJA_A]]);
});

it('fica fora da lista de usuarios e nenhum administrador o ve ou altera', function () {
    $suporte = suporteDa(RlsFixture::LOJA_A);
    $admin = RoleFixture::usuario([Role::Administrator]);
    $lista = RlsFixture::em(RlsFixture::LOJA_A, fn () => app(ListUsers::class)->handle($admin));
    expect(collect($lista)->pluck('id'))->not->toContain($suporte->id)->toContain($admin->id)
        ->and(Gate::forUser($admin)->allows('view', $suporte))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('update', $suporte))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('update', $admin))->toBeTrue();
});

it('sem sessao de suporte conferida nao tem permissao nenhuma, e nunca pede MFA', function () {
    $suporte = suporteDa(RlsFixture::LOJA_A);
    expect($suporte->permissions())->toBe([])->and($suporte->requiresMfa())->toBeFalse();

    app(SupportAccess::class)->grant([Permission::StockView, Permission::UsersManage]);
    expect($suporte->hasPermission(Permission::StockView))->toBeTrue()->and($suporte->requiresMfa())->toBeFalse();

    app()->forgetScopedInstances();
    expect($suporte->permissions())->toBe([]);
});
