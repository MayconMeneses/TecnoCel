<?php

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Support\AuthFixture as A;
use Tests\Support\ImageFixture as I;
use Tests\Support\RlsFixture as F;
use Tests\Support\ServiceOrderFixture as S;

// DB-M01, SEC-M03: service_order_attachments com RLS, remocao logica e privilegios minimos.
beforeEach(function () {
    A::isolarCache();
    Storage::fake('attachments');
});

it('esta no catalogo de RLS (ativa, forcada, politica padrao)', function () {
    $t = DB::selectOne(<<<'SQL'
        select c.relrowsecurity, c.relforcerowsecurity,
               (select count(*) from pg_policies p where p.tablename = c.relname and p.policyname = 'store_isolation') as politicas
        from pg_class c where c.relname = 'service_order_attachments' and c.relkind = 'r'
        SQL);

    expect($t->relrowsecurity)->toBeTrue()->and($t->relforcerowsecurity)->toBeTrue()->and((int) $t->politicas)->toBe(1);
});

it('o app tem SELECT, INSERT e UPDATE so das tres colunas de remocao; sem DELETE nem TRUNCATE', function () {
    $tabela = collect(DB::select("select privilege_type from information_schema.role_table_grants where table_name = 'service_order_attachments' and grantee = 'tecnocel_app'"))->pluck('privilege_type')->all();
    $colunas = collect(DB::select("select column_name from information_schema.column_privileges where table_name = 'service_order_attachments' and grantee = 'tecnocel_app' and privilege_type = 'UPDATE'"))->pluck('column_name')->all();

    expect($tabela)->toEqualCanonicalizing(['SELECT', 'INSERT'])
        // D-46: file_purged_at marca o arquivo apagado do disco pela eliminacao automatica.
        ->and($colunas)->toEqualCanonicalizing(['deleted_at', 'deleted_by_user_id', 'deleted_reason', 'file_purged_at']);
});

it('o app nao apaga nem altera o caminho do arquivo (DELETE e UPDATE de coluna fixa negados)', function () {
    $ator = S::atendente();
    $anexo = I::enviar($ator, S::criar(F::LOJA_A, [], null, $ator), I::jpeg());

    foreach (["delete from service_order_attachments where id = {$anexo->id}", "update service_order_attachments set storage_key = 'x' where id = {$anexo->id}", 'truncate service_order_attachments'] as $sql) {
        expect(fn () => F::em(F::LOJA_A, fn () => DB::statement($sql)))->toThrow(QueryException::class, 'permission denied');
    }
});

it('a loja B nao ve nem altera anexos da loja A', function () {
    $ator = S::atendente();
    $anexo = I::enviar($ator, S::criar(F::LOJA_A, [], null, $ator), I::jpeg());

    $vistos = F::em(F::LOJA_B, fn () => DB::table('service_order_attachments')->where('id', $anexo->id)->count());
    $afetadas = F::em(F::LOJA_B, fn () => DB::table('service_order_attachments')->where('id', $anexo->id)->update(['deleted_at' => now(), 'deleted_by_user_id' => 1, 'deleted_reason' => 'x']));

    expect($vistos)->toBe(0)->and($afetadas)->toBe(0);
});

it('CHECKs: remocao exige os tres campos juntos; dimensoes e hash validos; FK composta impede OS de outra loja', function () {
    $ator = S::atendente();
    $os = S::criar(F::LOJA_A, [], null, $ator);
    $osB = S::criar(F::LOJA_B);
    $anexo = I::enviar($ator, $os, I::jpeg());
    $base = fn (array $o = []): array => array_merge([
        'store_id' => F::LOJA_A, 'service_order_id' => $os->id, 'kind' => 'intake', 'storage_key' => 'stores/x/'.bin2hex(random_bytes(6)).'.jpg',
        'mime_type' => 'image/jpeg', 'size_bytes' => 10, 'width' => 10, 'height' => 10, 'sha256' => str_repeat('a', 64), 'uploaded_by_user_id' => $ator->id,
    ], $o);

    $invalidos = [
        'so deleted_at' => ['deleted_at' => now()],
        'largura acima de 12000' => ['width' => 12001],
        'hash invalido' => ['sha256' => 'ZZ'],
        'tipo invalido' => ['kind' => 'outro'],
        'mime invalido' => ['mime_type' => 'image/gif'],
        'OS de outra loja' => ['service_order_id' => $osB->id],
    ];
    foreach ($invalidos as $rotulo => $o) {
        expect(fn () => F::em(F::LOJA_A, fn () => DB::table('service_order_attachments')->insert($base($o))))->toThrow(QueryException::class);
    }
    expect(F::em(F::LOJA_A, fn () => DB::table('service_order_attachments')->insert($base())))->toBeTrue()
        ->and($anexo->id)->toBeInt();
});
