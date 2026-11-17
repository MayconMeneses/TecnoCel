<?php

use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Enums\ServiceOrderTransition as T;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\Stores\PlatformConnection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\Support\AuthFixture as A;
use Tests\Support\PlatformFixture;
use Tests\Support\RlsFixture as F;
use Tests\Support\TransitionFixture as X;

// G2-09 (DB-008): service_order_events e somente insercao; RLS no catalogo; FK composta; CHECKs; isolamento entre lojas.
beforeEach(fn () => A::isolarCache());

/**
 * Cria uma OS com um evento real (iniciar diagnostico) e devolve [os, ator, evento].
 *
 * @return array{0: ServiceOrder, 1: User, 2: object}
 */
function osComEvento(int $loja = F::LOJA_A): array
{
    $tec = X::tecnico($loja);
    $os = X::agir($tec, X::os($loja, $tec), T::StartDiagnosis);

    return [$os, $tec, X::eventos($os)[0]];
}

it('service_order_events esta no catalogo de RLS (ativa, forcada, politica padrao) e o app so tem SELECT e INSERT', function () {
    $t = DB::selectOne(<<<'SQL'
        select c.relrowsecurity, c.relforcerowsecurity,
               (select count(*) from pg_policies p where p.tablename = c.relname and p.policyname = 'store_isolation') as politicas
        from pg_class c where c.relname = 'service_order_events' and c.relkind = 'r'
        SQL);
    expect($t->relrowsecurity)->toBeTrue()->and($t->relforcerowsecurity)->toBeTrue()->and((int) $t->politicas)->toBe(1);

    $priv = collect(DB::select("select privilege_type from information_schema.role_table_grants where table_name = 'service_order_events' and grantee = 'tecnocel_app'"))->pluck('privilege_type')->all();
    expect($priv)->toEqualCanonicalizing(['SELECT', 'INSERT']);
});

it('G2-09: o app nao consegue UPDATE, DELETE nem TRUNCATE de evento (privilegio revogado)', function () {
    [$os, , $evento] = osComEvento();

    foreach (["update service_order_events set reason = 'adulterado' where id = {$evento->id}", "delete from service_order_events where id = {$evento->id}", 'truncate service_order_events'] as $sql) {
        expect(fn () => F::em(F::LOJA_A, fn () => DB::statement($sql)))->toThrow(QueryException::class, 'permission denied');
    }
    expect(X::eventos($os))->toHaveCount(1);
});

it('G2-09: o gatilho barra UPDATE, DELETE e TRUNCATE de evento ate para o dono', function () {
    if (! PlatformFixture::donoDisponivel()) {
        $this->markTestSkipped('NOT_RUN: credencial do dono ausente neste ambiente (rode no servico platform).');
    }
    [, , $evento] = osComEvento();
    $conn = PlatformConnection::get();

    foreach (["update service_order_events set reason = 'x' where id = {$evento->id}", "delete from service_order_events where id = {$evento->id}"] as $sql) {
        expect(fn () => PlatformConnection::context()->run(F::LOJA_A, fn () => $conn->statement($sql)))->toThrow(QueryException::class, 'somente insercao');
    }
    expect(fn () => $conn->statement('truncate service_order_events'))->toThrow(QueryException::class, 'somente insercao');
});

it('o evento nao pode ser escrito em nome de outra loja nem apontar para OS ou usuario de outra loja', function () {
    [$os, $tec] = osComEvento();
    [$osB, $tecB] = osComEvento(F::LOJA_B);
    $base = ['store_id' => F::LOJA_A, 'service_order_id' => $os->id, 'type' => 'assigned', 'actor_user_id' => $tec->id];

    $recusa = fn (array $linha, string $texto) => expect(fn () => F::em(F::LOJA_A, fn () => DB::table('service_order_events')->insert($linha)))->toThrow(QueryException::class, $texto);
    $recusa(array_merge($base, ['store_id' => F::LOJA_B]), 'row-level security');
    $recusa(array_merge($base, ['service_order_id' => $osB->id]), 'service_order_events_order_fk');
    $recusa(array_merge($base, ['actor_user_id' => $tecB->id]), 'service_order_events_actor_fk');
    expect(F::em(F::LOJA_A, fn () => DB::table('service_order_events')->insert($base)))->toBeTrue();
});

it('CHECKs: tipo invalido, transicao sem de/para/acao, evento sem ator, payload nao objeto e motivo ausente', function () {
    [$os, $tec] = osComEvento();
    $base = ['store_id' => F::LOJA_A, 'service_order_id' => $os->id, 'type' => 'assigned', 'actor_user_id' => $tec->id];
    $casos = [
        [['type' => 'inventado'], 'service_order_events_type_check'],
        [['type' => 'status_changed'], 'service_order_events_transition_check'],
        [['actor_user_id' => null], 'service_order_events_actor_check'],
        [['payload' => '[1]'], 'service_order_events_payload_check'],
        [['action' => 'cancelar', 'reason' => null], 'service_order_events_reason_check'],
        [['action' => 'cancelar', 'reason' => '  '], 'service_order_events_reason_check'],
        [['to_status' => 'voando'], 'service_order_events_to_status_check'],
        [['request_key' => 'curta'], 'service_order_events_request_key_check'],
    ];
    foreach ($casos as [$muda, $nome]) {
        expect(fn () => F::em(F::LOJA_A, fn () => DB::table('service_order_events')->insert(array_merge($base, $muda))))->toThrow(QueryException::class, $nome);
    }
});

it('request_key unico por OS: o banco recusa a repeticao e aceita a mesma chave em outra OS', function () {
    [$os, $tec] = osComEvento();
    $outra = X::os(F::LOJA_A);
    $chave = bin2hex(random_bytes(16));
    $linha = fn (int $osId) => ['store_id' => F::LOJA_A, 'service_order_id' => $osId, 'type' => 'assigned', 'actor_user_id' => $tec->id, 'request_key' => $chave];

    F::em(F::LOJA_A, fn () => DB::table('service_order_events')->insert($linha($os->id)));
    expect(fn () => F::em(F::LOJA_A, fn () => DB::table('service_order_events')->insert($linha($os->id))))->toThrow(QueryException::class, 'service_order_events_request_key_unique');
    expect(F::em(F::LOJA_A, fn () => DB::table('service_order_events')->insert($linha($outra->id))))->toBeTrue();
});

it('isolamento: sem contexto nenhum evento aparece; a loja A nao ve eventos da B', function () {
    [$osA, , $eA] = osComEvento();
    [$osB, , $eB] = osComEvento(F::LOJA_B);

    expect((int) DB::selectOne('select count(*) as n from service_order_events')->n)->toBe(0);
    $ids = F::em(F::LOJA_A, fn () => collect(DB::select('select id from service_order_events'))->pluck('id')->map(fn ($i) => (int) $i)->all());
    expect($ids)->toContain((int) $eA->id)->not->toContain((int) $eB->id);
});

it('CHECK ck_status_outcome: pronto e entregue exigem outcome; os demais status nao aceitam outcome', function () {
    $os = X::os(F::LOJA_A);
    $casos = [
        [['status' => 'pronto_para_retirada', 'outcome' => null, 'made_available_at' => now()], 'ck_status_outcome'],
        [['status' => 'recebido', 'outcome' => 'not_repaired'], 'ck_status_outcome'],
        [['status' => 'pronto_para_retirada', 'outcome' => 'inventado', 'made_available_at' => now()], 'service_orders_outcome_check'],
    ];
    foreach ($casos as [$muda, $nome]) {
        expect(fn () => F::em(F::LOJA_A, fn () => DB::table('service_orders')->where('id', $os->id)->update($muda)))->toThrow(QueryException::class, $nome);
    }
});

it('versao: qualquer UPDATE de service_orders incrementa a versao no banco (gatilho)', function () {
    $os = X::os(F::LOJA_A);
    F::em(F::LOJA_A, fn () => DB::table('service_orders')->where('id', $os->id)->update(['diagnosis' => 'x']));

    expect(X::recarregar($os)->version)->toBe($os->version + 1);
});
