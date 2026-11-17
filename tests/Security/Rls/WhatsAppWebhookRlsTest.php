<?php

use App\Support\Tenancy\SetStoreContext;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture;
use Tests\Support\RlsFixture as F;
use Tests\Support\WebhookFixture as W;
use Tests\Support\WhatsAppFixture as WA;

/**
 * Executa e exige erro do banco, dentro de um savepoint (a transacao da loja continua utilizavel).
 *
 * @param  Closure(): mixed  $fn
 */
function barrado(Closure $fn, ?string $trecho = null): void
{
    try {
        DB::transaction($fn);
    } catch (QueryException $e) {
        if ($trecho !== null) {
            expect($e->getMessage())->toContain($trecho);
        }

        return;
    }
    throw new RuntimeException('O banco deveria ter recusado a operacao.');
}

// DB-010 / SEC-M06 / RLS-07 (funcao 2 de 3) / RLS-03 (catalogo) para o webhook do WhatsApp (lote 4.3).
it('resolve_store_by_phone_number_id: SECURITY DEFINER, dono owner, search_path fixo, sem EXECUTE publico, so ao app', function () {
    $f = DB::selectOne(<<<'SQL'
        select p.prosecdef, p.proconfig, pg_get_userbyid(p.proowner) as dono, pg_get_function_result(p.oid) as retorno,
               has_function_privilege('public', p.oid, 'EXECUTE') as publico,
               has_function_privilege('tecnocel_app', p.oid, 'EXECUTE') as app
        from pg_proc p join pg_namespace n on n.oid = p.pronamespace
        where n.nspname = 'app_private' and p.proname = 'resolve_store_by_phone_number_id'
        SQL);

    expect($f->prosecdef)->toBeTrue()->and((string) $f->proconfig)->toContain('search_path=pg_catalog, pg_temp')
        ->and($f->dono)->toBe('tecnocel_owner')->and($f->retorno)->toBe('bigint')
        ->and($f->publico)->toBeFalse()->and($f->app)->toBeTrue();
    $total = DB::selectOne("select count(*) as n from pg_proc p join pg_namespace n on n.oid = p.pronamespace where p.prosecdef and n.nspname in ('public', 'app_private')");
    expect((int) $total->n)->toBe(3);
});

it('a funcao devolve so o store_id da loja ativa dona do numero; desconhecido e loja suspensa dao nulo', function () {
    $a = WA::conta(F::LOJA_A);
    $suspensa = WA::conta(A::SUSPENSA);
    $r = fn (string $id) => DB::selectOne('select app_private.resolve_store_by_phone_number_id(?) as s', [$id])->s;

    expect((int) $r($a->phone_number_id))->toBe(F::LOJA_A)
        ->and($r('000000000000'))->toBeNull()
        ->and($r($suspensa->phone_number_id))->toBeNull()
        ->and($r("1' or '1'='1"))->toBeNull();
});

it('a politica lookup_read de whatsapp_accounts e so do dono e so de leitura; o app segue sem ver outras lojas', function () {
    $p = DB::selectOne("select roles, cmd from pg_policies where tablename = 'whatsapp_accounts' and policyname = 'lookup_read'");
    WA::conta(F::LOJA_B);

    expect((string) $p->roles)->toContain('tecnocel_owner')->and((string) $p->roles)->not->toContain('tecnocel_app')->and($p->cmd)->toBe('SELECT')
        ->and((int) DB::selectOne('select count(*) as n from whatsapp_accounts')->n)->toBe(0);
});

it('catalogo: tabelas novas com RLS forcada e privilegios minimos; eventos so atualizam as colunas de processamento', function () {
    foreach (['whatsapp_messages', 'whatsapp_webhook_events'] as $t) {
        $c = DB::selectOne("select relrowsecurity, relforcerowsecurity, (select count(*) from pg_policies p where p.tablename = c.relname and p.policyname = 'store_isolation') as pol from pg_class c where relname = ? and relkind = 'r'", [$t]);
        expect($c->relrowsecurity)->toBeTrue()->and($c->relforcerowsecurity)->toBeTrue()->and((int) $c->pol)->toBe(1);
    }
    $ev = collect(DB::select("select privilege_type from information_schema.role_table_grants where table_name = 'whatsapp_webhook_events' and grantee = 'tecnocel_app'"))->pluck('privilege_type')->all();
    $cols = collect(DB::select("select column_name from information_schema.column_privileges where table_name = 'whatsapp_webhook_events' and grantee = 'tecnocel_app' and privilege_type = 'UPDATE'"))->pluck('column_name')->sort()->values()->all();
    $msg = collect(DB::select("select privilege_type from information_schema.role_table_grants where table_name = 'whatsapp_messages' and grantee = 'tecnocel_app'"))->pluck('privilege_type')->all();

    expect($ev)->toEqualCanonicalizing(['SELECT', 'INSERT'])->and($cols)->toBe(['attempts', 'error', 'processed_at'])
        ->and($msg)->toEqualCanonicalizing(['SELECT', 'INSERT', 'UPDATE']);
});

it('eventos: loja A nao ve eventos da B nem orfaos, nao altera payload nem apaga, e dedup_key e unica', function () {
    $conta = WA::conta(F::LOJA_A);
    $chave = hash('sha256', 'rls-'.bin2hex(random_bytes(6)));
    $linha = fn (?int $loja, string $k) => ['store_id' => $loja, 'dedup_key' => $k, 'phone_number_id' => $conta->phone_number_id, 'event_type' => 'other', 'payload' => '{"field":"x"}'];
    $kb = hash('sha256', 'rlsb-'.bin2hex(random_bytes(6)));
    $ko = hash('sha256', 'rlso-'.bin2hex(random_bytes(6)));
    F::em(F::LOJA_A, fn () => DB::table('whatsapp_webhook_events')->insert($linha(F::LOJA_A, $chave)));
    F::em(F::LOJA_B, fn () => DB::table('whatsapp_webhook_events')->insert($linha(F::LOJA_B, $kb)));
    DB::table('whatsapp_webhook_events')->insertOrIgnore($linha(null, $ko));

    F::em(F::LOJA_A, function () use ($chave, $kb, $ko, $linha): void {
        $vistas = DB::table('whatsapp_webhook_events')->pluck('dedup_key')->all();
        expect($vistas)->toContain($chave)->not->toContain($kb)->not->toContain($ko);
        barrado(fn () => DB::table('whatsapp_webhook_events')->where('dedup_key', $chave)->update(['payload' => '{}']), 'permission denied');
        barrado(fn () => DB::table('whatsapp_webhook_events')->where('dedup_key', $chave)->delete(), 'permission denied');
        expect(DB::table('whatsapp_webhook_events')->where('dedup_key', $kb)->update(['error' => 'x']))->toBe(0);
        expect(DB::table('whatsapp_webhook_events')->insertOrIgnore($linha(F::LOJA_A, $chave)))->toBe(0);
    });
    F::em(F::LOJA_A, fn () => barrado(fn () => DB::table('whatsapp_webhook_events')->insert($linha(F::LOJA_B, hash('sha256', 'x'.$chave))), 'row-level security'));
    expect((int) DB::selectOne('select count(*) as n from whatsapp_webhook_events')->n)->toBe(0);
});

it('mensagens: o banco barra wamid duplicado e estado inconsistente; FK composta barra cliente de outra loja', function () {
    $m = W::mensagem(F::LOJA_A);
    $cb = CustomerFixture::criar(F::LOJA_B);

    F::em(F::LOJA_A, function () use ($m, $cb): void {
        $base = fn (array $o) => $o + ['store_id' => F::LOJA_A, 'customer_id' => $cb->id, 'template_id' => $m['template'], 'kind' => 'quote_ready', 'to_phone' => '+5585999990000', 'idempotency_key' => 'k-'.bin2hex(random_bytes(6))];
        barrado(fn () => DB::table('whatsapp_messages')->insert($base(['wamid' => $m['wamid'], 'customer_id' => $m['customer']])), 'wamid_unique');
        barrado(fn () => DB::table('whatsapp_messages')->insert($base(['status' => 'delivered', 'customer_id' => $m['customer']])), 'wamid_check');
        barrado(fn () => DB::table('whatsapp_messages')->insert($base([])), 'customer_fk');
        barrado(fn () => DB::table('whatsapp_messages')->insert($base(['to_phone' => '85999', 'customer_id' => $m['customer']])), 'phone_check');
    });
});

it('a rota do webhook fica fora do grupo web (sem sessao, cookie nem CSRF) e tem limite de taxa', function () {
    foreach (['whatsapp.webhook.verify', 'whatsapp.webhook.receive'] as $nome) {
        $rota = Route::getRoutes()->getByName($nome);
        $mw = app('router')->gatherRouteMiddleware($rota);
        expect($rota)->not->toBeNull()
            ->and($rota->uri())->toBe('webhooks/whatsapp')
            ->and($rota->gatherMiddleware())->toContain('throttle:whatsapp-webhook')->not->toContain('web')
            ->and($mw)->not->toContain(StartSession::class)
            ->and($mw)->not->toContain(PreventRequestForgery::class)
            ->and($mw)->not->toContain(EncryptCookies::class)
            ->and($mw)->not->toContain(SetStoreContext::class);
    }
});

it('limite de taxa: acima do limite por minuto o webhook responde 429', function () {
    W::configurar();
    config(['whatsapp.webhook.rate_per_minute' => 3]);
    Http::fake();
    // O cache da suite e o do contêiner (banco): IP exclusivo do teste para o contador nao herdar outras requisicoes.
    test()->withServerVariables(['REMOTE_ADDR' => '198.51.100.'.random_int(1, 254)]);
    foreach (range(1, 3) as $i) {
        test()->get('/webhooks/whatsapp')->assertForbidden();
    }
    test()->get('/webhooks/whatsapp')->assertStatus(429);
    Http::assertNothingSent();
});
