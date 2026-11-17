<?php

use App\Domain\WhatsApp\Models\WhatsAppAccount;
use App\Domain\WhatsApp\Models\WhatsAppTemplate;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\Support\RlsFixture as F;
use Tests\Support\WhatsAppFixture as W;

// RLS-03/RLS-08/RLS-10 para whatsapp_accounts e whatsapp_templates (lote 4.2).
it('as tabelas do WhatsApp estao no catalogo de RLS (ativa, forcada, politica padrao) e o app nao tem DELETE', function () {
    foreach (['whatsapp_accounts', 'whatsapp_templates'] as $tabela) {
        $t = DB::selectOne(<<<'SQL'
            select c.relrowsecurity, c.relforcerowsecurity,
                   (select count(*) from pg_policies p where p.tablename = c.relname and p.policyname = 'store_isolation') as politicas
            from pg_class c where c.relname = ? and c.relkind = 'r'
            SQL, [$tabela]);
        expect($t->relrowsecurity)->toBeTrue("{$tabela}: RLS desativada")->and($t->relforcerowsecurity)->toBeTrue()->and((int) $t->politicas)->toBe(1);

        $priv = collect(DB::select("select privilege_type from information_schema.role_table_grants where table_name = ? and grantee = 'tecnocel_app'", [$tabela]))->pluck('privilege_type')->all();
        expect($priv)->toEqualCanonicalizing(['SELECT', 'INSERT', 'UPDATE']);
    }
});

it('sem contexto de loja nada e visivel; cada loja ve so a propria conta e os proprios templates', function () {
    $a = W::conta(F::LOJA_A);
    $b = W::conta(F::LOJA_B);
    $ta = W::template($a);
    $tb = W::template($b);

    expect((int) DB::selectOne('select count(*) as n from whatsapp_accounts')->n)->toBe(0)
        ->and((int) DB::selectOne('select count(*) as n from whatsapp_templates')->n)->toBe(0);

    $idsA = F::em(F::LOJA_A, fn () => collect(DB::select('select id from whatsapp_accounts'))->pluck('id')->map(fn ($i) => (int) $i)->all());
    expect($idsA)->toContain($a->id)->not->toContain($b->id);
    $tplA = F::em(F::LOJA_A, fn () => collect(DB::select('select id, store_id from whatsapp_templates'))->all());
    expect(collect($tplA)->pluck('id')->map(fn ($i) => (int) $i)->all())->toContain($ta->id)->not->toContain($tb->id)
        ->and(collect($tplA)->pluck('store_id')->map(fn ($i) => (int) $i)->unique()->all())->toBe([F::LOJA_A]);
});

it('IDOR: o id de conta ou template de outra loja nao e encontrado pelo modelo', function () {
    $b = W::conta(F::LOJA_B);
    $tb = W::template($b);

    F::em(F::LOJA_A, function () use ($b, $tb): void {
        expect(WhatsAppAccount::query()->find($b->id))->toBeNull()
            ->and(WhatsAppTemplate::query()->find($tb->id))->toBeNull()
            ->and(WhatsAppAccount::query()->where('phone_number_id', $b->phone_number_id)->exists())->toBeFalse();
    });
});

it('o banco recusa gravar conta com store_id diferente do contexto e template apontando conta de outra loja', function () {
    $b = W::conta(F::LOJA_B);

    F::em(F::LOJA_A, function (): void {
        expect(fn () => DB::table('whatsapp_accounts')->insert(['store_id' => F::LOJA_B, 'waba_id' => '1234567', 'phone_number_id' => '7654321', 'access_token' => 'x']))
            ->toThrow(QueryException::class);
    });
    F::em(F::LOJA_A, function () use ($b): void {
        expect(fn () => DB::table('whatsapp_templates')->insert([
            'store_id' => F::LOJA_A, 'whatsapp_account_id' => $b->id, 'purpose' => 'quote_ready',
            'meta_name' => 'x_tpl', 'category' => 'UTILITY',
        ]))->toThrow(QueryException::class, 'foreign key');
    });
});

it('o app nao apaga nem troca a loja de uma conta; conta e unica por loja e numero e unico no sistema', function () {
    $a = W::conta(F::LOJA_A);

    F::em(F::LOJA_A, function () use ($a): void {
        expect(fn () => DB::table('whatsapp_accounts')->where('id', $a->id)->delete())->toThrow(QueryException::class);
    });
    F::em(F::LOJA_A, function () use ($a): void {
        expect(fn () => DB::table('whatsapp_accounts')->where('id', $a->id)->update(['store_id' => F::LOJA_B]))->toThrow(QueryException::class);
    });
    expect(fn () => W::contaNova(F::LOJA_A))->toThrow(QueryException::class, 'whatsapp_accounts_store_unique');
    W::conta(F::LOJA_B);
    F::em(F::LOJA_B, function () use ($a): void {
        expect(fn () => DB::table('whatsapp_accounts')->update(['phone_number_id' => $a->phone_number_id]))->toThrow(QueryException::class, 'phone_number_id_unique');
    });
});

it('constraints: estado invalido e um unico template aprovado por finalidade', function () {
    $a = W::conta(F::LOJA_A);

    W::conta(F::LOJA_B);
    F::em(F::LOJA_B, function (): void {
        expect(fn () => DB::table('whatsapp_accounts')->update(['status' => 'qualquer']))->toThrow(QueryException::class);
    });
    W::template($a, ['status' => 'APPROVED']);
    F::em(F::LOJA_A, function () use ($a): void {
        expect(fn () => DB::table('whatsapp_templates')->insert([
            'store_id' => F::LOJA_A, 'whatsapp_account_id' => $a->id, 'purpose' => 'quote_ready',
            'meta_name' => 'outro_'.bin2hex(random_bytes(3)), 'category' => 'UTILITY', 'status' => 'APPROVED',
        ]))->toThrow(QueryException::class, 'one_approved');
    });
    expect(W::template($a, ['status' => 'PENDING'])->status->value)->toBe('PENDING');
});

it('o padrao da coluna de envio real e desligado (D-09)', function () {
    $c = DB::selectOne("select column_default from information_schema.columns where table_name = 'whatsapp_accounts' and column_name = 'real_sending_enabled'");

    expect($c->column_default)->toBe('false');
});
