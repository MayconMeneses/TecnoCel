<?php

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

// RLS-04 (SEC-016, SEC-017): a aplicacao conecta como tecnocel_app, que nao pode ignorar a RLS.
it('conecta como tecnocel_app', function () {
    expect(DB::selectOne('select current_user as u')->u)->toBe('tecnocel_app');
});

it('nao e superusuario nem tem BYPASSRLS, CREATEDB, CREATEROLE ou REPLICATION', function () {
    $papel = DB::selectOne('select rolsuper, rolbypassrls, rolcreatedb, rolcreaterole, rolreplication from pg_roles where rolname = current_user');

    expect($papel->rolsuper)->toBeFalse()
        ->and($papel->rolbypassrls)->toBeFalse()
        ->and($papel->rolcreatedb)->toBeFalse()
        ->and($papel->rolcreaterole)->toBeFalse()
        ->and($papel->rolreplication)->toBeFalse();
});

it('nao e dono de nenhum objeto do esquema public nem do banco', function () {
    $objetos = DB::selectOne(
        "select count(*) as n from pg_class c join pg_namespace n on n.oid = c.relnamespace
         where n.nspname = 'public' and c.relkind in ('r','p','S','v','m') and pg_get_userbyid(c.relowner) = current_user"
    );
    $banco = DB::selectOne('select pg_get_userbyid(datdba) as dono from pg_database where datname = current_database()');

    expect((int) $objetos->n)->toBe(0)
        ->and($banco->dono)->not->toBe('tecnocel_app');
});

it('encontra tabelas no esquema e todas pertencem ao tecnocel_owner', function () {
    $donos = DB::select("select distinct tableowner from pg_tables where schemaname = 'public'");

    expect(collect($donos)->pluck('tableowner')->all())->toBe(['tecnocel_owner']);
});

it('nao consegue criar objetos no esquema public', function () {
    expect(fn () => DB::statement('create table sonda_nao_permitida (id int)'))
        ->toThrow(QueryException::class);
});

it('o servidor usa SCRAM-SHA-256 para senhas', function () {
    $metodo = DB::selectOne("select setting from pg_settings where name = 'password_encryption'");

    expect($metodo->setting)->toBe('scram-sha-256');
});
