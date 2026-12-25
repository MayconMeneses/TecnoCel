<?php

use App\Support\Tenancy\CurrentStore;
use App\Support\Tenancy\StoreContext;
use Illuminate\Database\Connection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

// Fase 3 (T-20, PLATFORM_API.md 5): o papel tecnocel_platform so alcanca as tabelas do cadastro e respeita a RLS.
// Roda no ambiente normal de testes (credencial no .env); sem ela o teste falha em vez de pular.

function plataforma(): Connection
{
    return DB::connection('pgsql_platform');
}

function lojaDaPlataforma(): int
{
    $nome = 'Loja Papel '.bin2hex(random_bytes(5));
    plataforma()->table('stores')->insert(['name' => $nome]);

    return (int) plataforma()->table('stores')->where('name', $nome)->value('id');
}

/**
 * @template T
 *
 * @param  Closure(): T  $fn
 * @return T
 */
function naPlataforma(int $loja, Closure $fn): mixed
{
    return (new StoreContext(new CurrentStore, plataforma()))->run($loja, $fn);
}

it('conecta como tecnocel_platform, sem superusuario, BYPASSRLS, CREATEDB, CREATEROLE nem REPLICATION', function () {
    $p = plataforma()->selectOne('select current_user as u, rolsuper, rolbypassrls, rolcreatedb, rolcreaterole, rolreplication
        from pg_roles where rolname = current_user');

    expect($p->u)->toBe('tecnocel_platform')
        ->and($p->rolsuper)->toBeFalse()->and($p->rolbypassrls)->toBeFalse()->and($p->rolcreatedb)->toBeFalse()
        ->and($p->rolcreaterole)->toBeFalse()->and($p->rolreplication)->toBeFalse();
    $donos = plataforma()->selectOne("select count(*) as n from pg_class where pg_get_userbyid(relowner) = 'tecnocel_platform'");
    expect((int) $donos->n)->toBe(0);
});

it('nao le nem grava tabelas de clientes, OS, dinheiro ou estoque', function (string $tabela) {
    expect(fn () => plataforma()->table($tabela)->count())->toThrow(QueryException::class);
})->with(['customers', 'service_orders', 'payments', 'store_sales', 'stock_items', 'whatsapp_messages', 'store_settings', 'security_events']);

it('so tem os privilegios do cadastro, e o tecnocel_app nada nas tabelas novas', function () {
    $grants = collect(DB::select(<<<'SQL'
        select c.relname || ':' || acl.privilege_type as g
        from pg_class c join pg_namespace n on n.oid = c.relnamespace cross join lateral aclexplode(c.relacl) acl
        where n.nspname = 'public' and acl.grantee = 'tecnocel_platform'::regrole order by 1
        SQL))->pluck('g')->all();

    expect($grants)->toEqualCanonicalizing([
        'login_activations:DELETE', 'login_activations:INSERT', 'login_activations:SELECT', 'login_email_releases:INSERT', 'login_email_releases:SELECT',
        'platform_request_nonces:DELETE', 'platform_request_nonces:INSERT', 'platform_request_nonces:SELECT',
        'platform_store_links:INSERT', 'platform_store_links:SELECT', 'platform_store_links:UPDATE',
        'security_events:INSERT', 'store_licenses:INSERT', 'store_licenses:SELECT', 'store_licenses:UPDATE',
        'stores:INSERT', 'stores:SELECT', 'user_roles:INSERT', 'user_roles:SELECT', 'users:INSERT', 'users:SELECT',
    ]);
    foreach (['login_activations', 'login_email_releases', 'platform_store_links', 'store_licenses', 'platform_request_nonces'] as $t) {
        foreach (['SELECT', 'INSERT', 'UPDATE', 'DELETE'] as $p) {
            expect(DB::selectOne('select has_table_privilege(?, ?, ?) as ok', ['tecnocel_app', $t, $p])->ok)->toBeFalse("{$t} {$p}");
        }
    }
    $colunas = collect(DB::select(<<<'SQL'
        select a.attname from pg_attribute a cross join lateral aclexplode(a.attacl) acl
        where a.attrelid = 'users'::regclass and acl.grantee = 'tecnocel_platform'::regrole and acl.privilege_type = 'UPDATE'
        SQL))->pluck('attname')->all();
    expect($colunas)->toEqualCanonicalizing(['password', 'password_must_change', 'updated_at']);
});

it('grava usuario so na loja do contexto: outra loja e sem contexto sao recusados pela RLS', function () {
    $a = lojaDaPlataforma();
    $b = lojaDaPlataforma();
    $usuario = fn (int $loja) => ['store_id' => $loja, 'name' => 'Teste', 'email' => 'p'.bin2hex(random_bytes(5)).'@teste.local',
        'password' => 'x', 'status' => 'active', 'password_must_change' => true];

    $id = naPlataforma($a, fn () => plataforma()->table('users')->insertGetId($usuario($a)));
    expect($id)->toBeGreaterThan(0);
    expect(fn () => naPlataforma($a, fn () => plataforma()->table('users')->insert($usuario($b))))->toThrow(QueryException::class);
    expect(fn () => plataforma()->transaction(fn () => plataforma()->table('users')->insert($usuario($a))))->toThrow(QueryException::class);
    expect(naPlataforma($b, fn () => plataforma()->table('users')->where('id', $id)->count()))->toBe(0);
});

it('a ligacao e achada pelo client_id sem contexto, e o tecnocel_app nao a ve', function () {
    $loja = lojaDaPlataforma();
    $cliente = random_int(1_000_000, 9_000_000);
    plataforma()->table('platform_store_links')->insert(['store_id' => $loja, 'client_id' => $cliente, 'api_key_encrypted' => 'cifrado']);

    expect((int) plataforma()->table('platform_store_links')->where('client_id', $cliente)->value('store_id'))->toBe($loja);
    expect(fn () => DB::table('platform_store_links')->count())->toThrow(QueryException::class);
    expect(fn () => plataforma()->table('platform_store_links')->insert(['store_id' => $loja + 100000, 'client_id' => $cliente + 1,
        'api_key_encrypted' => 'x']))->toThrow(QueryException::class);
});

it('o nonce aceita so 32 hex e recusa repeticao', function () {
    $n = bin2hex(random_bytes(16));
    plataforma()->table('platform_request_nonces')->insert(['nonce' => $n]);

    expect(fn () => plataforma()->table('platform_request_nonces')->insert(['nonce' => $n]))->toThrow(QueryException::class)
        ->and(fn () => plataforma()->table('platform_request_nonces')->insert(['nonce' => str_repeat('Z', 32)]))->toThrow(QueryException::class);
});
