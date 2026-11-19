<?php

use App\Domain\Communication\Actions\RecordConsent;
use App\Domain\Stores\PlatformConnection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\FinanceFixture as M;
use Tests\Support\PlatformFixture;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;
use Tests\Support\TransitionFixture as X;

// Lote 4.1 no banco (T-11, LGPD): livro de consentimento somente insercao e pos-venda com RLS e uma tarefa por OS.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

it('catalogo: RLS forcada; consentimento so SELECT e INSERT; pos-venda sem DELETE', function () {
    foreach (['communication_consents', 'customer_follow_ups'] as $tabela) {
        $t = DB::selectOne("select c.relrowsecurity, c.relforcerowsecurity from pg_class c where c.relname = '$tabela' and c.relkind = 'r'");
        expect($t->relrowsecurity)->toBeTrue()->and($t->relforcerowsecurity)->toBeTrue();
    }
    $priv = fn (string $t) => collect(DB::select("select privilege_type from information_schema.role_table_grants where table_name = '$t' and grantee = 'tecnocel_app'"))->pluck('privilege_type')->all();
    expect($priv('communication_consents'))->toEqualCanonicalizing(['SELECT', 'INSERT'])
        ->and($priv('customer_follow_ups'))->toEqualCanonicalizing(['SELECT', 'INSERT', 'UPDATE']);
});

it('consentimento: o app nao altera nem apaga; o dono tambem nao (gatilho)', function () {
    $c = C::criar();
    F::em(F::LOJA_A, fn () => DB::table('customers')->where('id', $c->id)->update(['whatsapp_phone' => '+5585'.random_int(900000000, 999999999)]));
    $atd = S::atendente();
    $linha = F::em(F::LOJA_A, fn () => app(RecordConsent::class)->handle($atd, $c->id, 'after_sales', 'granted', 'counter'));

    foreach (["update communication_consents set status = 'revoked' where id = {$linha->id}", "delete from communication_consents where id = {$linha->id}"] as $sql) {
        expect(fn () => F::em(F::LOJA_A, fn () => DB::statement($sql)))->toThrow(QueryException::class, 'permission denied');
    }
    if (PlatformFixture::donoDisponivel()) {
        $conn = PlatformConnection::get();
        expect(fn () => PlatformConnection::context()->run(F::LOJA_A, fn () => $conn->statement("update communication_consents set status = 'revoked' where id = {$linha->id}")))
            ->toThrow(QueryException::class, 'somente insercao');
    }
});

it('CHECKs: autorizacao sem versao do texto, origem invalida e registro de balcao sem responsavel sao recusados', function () {
    $c = C::criar();
    $adminId = X::admin()->id;
    $base = ['store_id' => F::LOJA_A, 'customer_id' => $c->id, 'channel' => 'whatsapp', 'purpose' => 'after_sales', 'status' => 'granted', 'source' => 'counter',
        'consent_text_version' => 'v1', 'recorded_by_user_id' => $adminId];
    $casos = [[['consent_text_version' => null], 'communication_consents_text_check'], [['source' => 'email'], 'communication_consents_source_check'],
        [['recorded_by_user_id' => null], 'communication_consents_author_check'], [['purpose' => 'marketing'], 'communication_consents_purpose_check']];

    foreach ($casos as [$muda, $nome]) {
        expect(fn () => F::em(F::LOJA_A, fn () => DB::table('communication_consents')->insert(array_merge($base, $muda))))->toThrow(QueryException::class, $nome);
    }
});

it('pos-venda: uma tarefa por OS e tipo; cancelada exige motivo; a loja A nao ve tarefas da B', function () {
    $os = M::entregue(X::admin());
    $osB = M::entregue(X::admin(F::LOJA_B), F::LOJA_B);
    $linha = F::em(F::LOJA_A, fn () => DB::table('customer_follow_ups')->where('service_order_id', $os->id)->first());

    expect(fn () => F::em(F::LOJA_A, fn () => DB::table('customer_follow_ups')->insert(['store_id' => F::LOJA_A, 'customer_id' => $linha->customer_id, 'service_order_id' => $os->id,
        'kind' => 'after_sales_7d', 'due_at' => now()->format('Y-m-d H:i:sP')])))->toThrow(QueryException::class, 'customer_follow_ups_order_kind_unique')
        ->and(fn () => F::em(F::LOJA_A, fn () => DB::table('customer_follow_ups')->where('id', $linha->id)->update(['status' => 'cancelled'])))->toThrow(QueryException::class, 'customer_follow_ups_cancel_check');
    expect(F::em(F::LOJA_A, fn () => DB::table('customer_follow_ups')->where('service_order_id', $osB->id)->count()))->toBe(0);
});
