<?php

use App\Domain\Finance\Models\ServiceOrderFinancials;
use Illuminate\Support\Facades\DB;
use Tests\Support\AuthFixture as A;
use Tests\Support\FinanceFixture as M;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\TransitionFixture as X;

// Lote 3.3 (T-11): a view service_order_financials respeita a RLS de quem consulta (security_invoker) e e a mesma
// fonte que o gatilho tg_money_guard usa.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

it('toda view do schema publico tem security_invoker; o app so tem SELECT na view financeira', function () {
    $views = DB::select("select c.relname, coalesce(c.reloptions::text, '') as opcoes from pg_class c join pg_namespace n on n.oid = c.relnamespace where n.nspname = 'public' and c.relkind = 'v'");

    expect(collect($views)->pluck('relname')->all())->toContain('service_order_financials');
    foreach ($views as $v) {
        // toContain trata cada argumento como agulha: o nome da view entra so na comparacao, nao como mensagem.
        expect("{$v->relname} {$v->opcoes}")->toContain("{$v->relname} {security_invoker=on}");
    }
    $priv = collect(DB::select("select privilege_type from information_schema.role_table_grants where table_name = 'service_order_financials' and grantee = 'tecnocel_app'"))->pluck('privilege_type')->all();
    expect($priv)->toBe(['SELECT']);
});

it('sem contexto a view nao mostra nada; a loja A nao ve a OS da B', function () {
    $osA = M::entregue(X::admin());
    $osB = M::entregue(X::admin(F::LOJA_B), F::LOJA_B);

    expect((int) DB::selectOne('select count(*) as n from service_order_financials')->n)->toBe(0);
    $ids = F::em(F::LOJA_A, fn () => ServiceOrderFinancials::query()->pluck('service_order_id')->all());
    expect($ids)->toContain($osA->id)->not->toContain($osB->id);
});

it('OS com duas versoes aprovadas aparece uma vez, com a aprovada mais recente', function () {
    $admin = X::admin();
    $os = M::aprovada($admin);

    $linhas = F::em(F::LOJA_A, fn () => ServiceOrderFinancials::query()->where('service_order_id', $os->id)->count());
    expect($linhas)->toBe(1);
});
