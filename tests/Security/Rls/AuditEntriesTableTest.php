<?php

use App\Domain\AuditTrail\Actions\RecordAuditEntry;
use App\Domain\AuditTrail\Enums\AuditAction;
use App\Domain\AuditTrail\Models\AuditEntry;
use App\Domain\Stores\PlatformConnection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\Support\AuthFixture as A;
use Tests\Support\PlatformFixture;
use Tests\Support\RlsFixture as F;
use Tests\Support\TransitionFixture as X;

// D-55: audit_entries com RLS forcada; o app so le e insere; ninguem altera nem apaga, nem o dono (gatilho).
beforeEach(fn () => A::isolarCache());

function auditoriaNoBanco(int $loja = F::LOJA_A): int
{
    $admin = X::admin($loja);

    return F::em($loja, function () use ($admin): int {
        DB::transaction(fn () => app(RecordAuditEntry::class)->handle($admin, AuditAction::StockItemUpdated, null, null, 'Item', ['sale_price' => '1'], ['sale_price' => '2']));

        return (int) AuditEntry::query()->max('id');
    });
}

it('catalogo: RLS forcada e o app so com SELECT e INSERT', function () {
    $t = DB::selectOne("select c.relrowsecurity, c.relforcerowsecurity from pg_class c where c.relname = 'audit_entries' and c.relkind = 'r'");
    $privs = collect(DB::select("select privilege_type from information_schema.role_table_grants where table_name = 'audit_entries' and grantee = 'tecnocel_app'"))->pluck('privilege_type')->all();

    expect($t->relrowsecurity)->toBeTrue()->and($t->relforcerowsecurity)->toBeTrue()->and($privs)->toEqualCanonicalizing(['SELECT', 'INSERT']);
});

it('o app nao altera nem apaga registro de auditoria; outra loja nao ve', function () {
    $id = auditoriaNoBanco();
    foreach (["update audit_entries set changes = '{}' where id = $id", "delete from audit_entries where id = $id", 'truncate audit_entries'] as $sql) {
        expect(fn () => F::em(F::LOJA_A, fn () => DB::statement($sql)))->toThrow(QueryException::class, 'permission denied');
    }
    expect(F::em(F::LOJA_B, fn () => AuditEntry::query()->whereKey($id)->exists()))->toBeFalse()
        ->and(F::em(F::LOJA_A, fn () => AuditEntry::query()->whereKey($id)->exists()))->toBeTrue();
});

it('o dono tambem nao altera nem apaga (gatilho)', function () {
    if (! PlatformFixture::donoDisponivel()) {
        $this->markTestSkipped('NOT_RUN: credencial do dono ausente neste ambiente (rode no servico platform).');
    }
    $id = auditoriaNoBanco();
    $conn = PlatformConnection::get();
    $como = fn (string $sql) => fn () => PlatformConnection::context()->run(F::LOJA_A, fn () => $conn->statement($sql));

    expect($como("update audit_entries set changes = '{}' where id = $id"))->toThrow(QueryException::class, 'somente insercao')
        ->and($como("delete from audit_entries where id = $id"))->toThrow(QueryException::class, 'somente insercao')
        ->and($como('truncate audit_entries'))->toThrow(QueryException::class, 'somente insercao');
});
