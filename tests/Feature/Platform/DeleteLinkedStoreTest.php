<?php

use App\Domain\Audit\Actions\RecordSecurityEvent;
use App\Domain\Audit\Enums\SecurityEventType;
use App\Domain\Finance\Actions\RecordServiceOrderCost;
use App\Domain\Finance\Actions\VoidServiceOrderCost;
use App\Domain\Printing\Actions\PrintOrderTicket;
use App\Domain\Printing\Actions\SaveDevice;
use App\Domain\ServiceOrders\Actions\CreateTrackingLink;
use App\Domain\ServiceOrders\Actions\RevokeTrackingLink;
use App\Domain\Settings\StoreLogo;
use App\Domain\Stock\StockPhoto;
use App\Domain\Stores\ProvisionConnection;
use App\Domain\Stores\StoreFiles;
use Illuminate\Database\QueryException;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\FinanceFixture as D;
use Tests\Support\PlatformFixture as P;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\StockFixture as K;
use Tests\Support\TransitionFixture as X;

// D-95 (PLATFORM_API.md 3.1.1): o Master apaga de vez uma loja que ele criou. Banco real, papel tecnocel_platform.
const SEGREDO_EXCLUSAO = 'segredo-de-teste-da-exclusao-com-mais-de-32';
const CHAVE_EXCLUSAO = 'chave-de-teste-da-exclusao';

beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
    config(['tecnocel.provision.secret' => SEGREDO_EXCLUSAO]);
    Storage::fake(StoreLogo::DISK);
});

// As lojas criadas aqui saem ao fim de cada teste: loja ligada que sobra deixa a sincronizacao de licenca mais lenta.
afterEach(function () {
    $conn = ProvisionConnection::get();
    foreach ($conn->table('platform_store_links')->where('api_key_encrypted', CHAVE_EXCLUSAO)->get(['client_id', 'store_id']) as $l) {
        $conn->transaction(fn () => $conn->statement('select app_private.delete_linked_store(?, ?)', [$l->client_id, $l->store_id]));
    }
});

/**
 * @param  array<string, mixed>  $corpo
 * @return TestResponse<Response>
 */
function pedirExclusao(array $corpo, string $segredo = SEGREDO_EXCLUSAO): TestResponse
{
    $cru = json_encode($corpo, JSON_THROW_ON_ERROR);
    $data = (string) time();
    $nonce = bin2hex(random_bytes(16));

    return test()->call('POST', '/platform/stores/delete', [], [], [], [
        'CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json', 'HTTP_X_TECNOCEL_TIMESTAMP' => $data,
        'HTTP_X_TECNOCEL_NONCE' => $nonce, 'HTTP_X_TECNOCEL_SIGNATURE' => hash_hmac('sha256', $data."\n".$nonce."\n".$cru, $segredo),
    ], $cru);
}

/** @return array{loja: int, cliente: int} loja ligada ao Master, com cliente, estoque, OS entregue, dinheiro, garantia e arquivos */
function lojaCheia(): array
{
    $conn = ProvisionConnection::get();
    $loja = (int) $conn->table('stores')->insertGetId(['name' => P::nomeUnico('Loja Excluir')]);
    $cliente = random_int(1_000_000, 900_000_000);
    ProvisionConnection::context()->run($loja, fn () => $conn->table('platform_store_links')->insert([
        'store_id' => $loja, 'client_id' => $cliente, 'api_key_encrypted' => CHAVE_EXCLUSAO,
    ]));
    $admin = X::admin($loja);
    C::criar($loja, 'Cliente Avulso');
    $item = K::item($admin);
    $os = D::aprovada($admin, $loja);
    $pagamento = D::pagar($admin, $os, '10,00');
    D::estornar($admin, $pagamento, '5,00');
    D::ajustar($admin, $os, 'discount', '1,00');
    D::entregue($admin, $loja);
    // D-99 a D-101: link cancelado e link ativo, assinatura e peca do estoque lancada e anulada na OS.
    F::em($loja, function () use ($admin, $os, $item): void {
        app(CreateTrackingLink::class)->handle($admin, $os->id);
        app(RevokeTrackingLink::class)->handle($admin, $os->id);
        app(CreateTrackingLink::class)->handle($admin, $os->id);
        DB::table('service_order_signatures')->insert(['store_id' => $os->store_id, 'service_order_id' => $os->id, 'signer_name' => 'Maria',
            'signature_sealed' => 'x', 'signature_sha256' => str_repeat('0', 64), 'recorded_by_user_id' => $admin->id]);
        $custo = app(RecordServiceOrderCost::class)->handle($admin, $os->id, '', '', '1', '10,00', $item->public_id);
        app(VoidServiceOrderCost::class)->handle($admin, $custo->id, 'Peça errada');
        // D-114: impressora com cupom da ordem na fila.
        app(SaveDevice::class)->handle($admin, null, 'Balcão', 'serial', 'plain', false, false);
        app(PrintOrderTicket::class)->again($admin, $os->id);
        expect(DB::table('print_jobs')->where('service_order_id', $os->id)->count())->toBe(1);
    });
    F::em($loja, fn () => app(RecordSecurityEvent::class)->handle(DB::connection(), SecurityEventType::UserCreated, $loja, ['target_id' => $admin->id], userId: $admin->id));
    Storage::disk(StockPhoto::DISK)->put(StockPhoto::path($item), 'x');
    Storage::disk(StoreLogo::DISK)->put(StoreLogo::path($loja), 'x');
    Storage::disk(StoreLogo::DISK)->put("stores/{$loja}/os/1/a.jpg", 'x');
    DB::table('sessions')->insert(['id' => bin2hex(random_bytes(20)), 'user_id' => $admin->id, 'payload' => '', 'last_activity' => time()]);

    return ['loja' => $loja, 'cliente' => $cliente];
}

/** @return array<string, int> linhas da loja em cada tabela que o app le */
function linhasDaLoja(int $loja): array
{
    return F::em($loja, function () use ($loja): array {
        $total = [];
        foreach (DB::select("select c.relname as t from pg_class c join pg_attribute a on a.attrelid = c.oid and a.attname = 'store_id'
            where c.relnamespace = 'public'::regnamespace and c.relkind = 'r' and has_table_privilege(c.oid, 'select') order by 1") as $l) {
            $total[(string) $l->t] = DB::table((string) $l->t)->where('store_id', $loja)->count();
        }

        return $total;
    });
}

/** @return list<string> gatilhos desligados (deve ser sempre vazio) */
function gatilhosDesligados(): array
{
    return array_column(DB::select("select tgname from pg_trigger where not tgisinternal and tgenabled <> 'O'"), 'tgname');
}

it('apaga a loja inteira, com arquivos e sessoes, e nao toca em nenhuma outra', function () {
    $alvo = lojaCheia();
    $vizinha = lojaCheia();
    $antes = linhasDaLoja($vizinha['loja']);
    $fixaAntes = linhasDaLoja(F::LOJA_A);
    $sessoes = DB::table('sessions')->count();
    expect(array_filter(linhasDaLoja($alvo['loja'])))->toHaveKeys(['customers', 'service_orders', 'payments', 'warranties', 'stock_movements', 'users', 'security_events',
        'service_order_tracking_links', 'service_order_signatures', 'service_order_costs']);

    pedirExclusao(['action' => 'delete-store', 'clientId' => $alvo['cliente'], 'operator' => 'master.7'])
        ->assertOk()->assertExactJson(['storeId' => $alvo['loja'], 'filesRemoved' => true]);

    expect(array_sum(linhasDaLoja($alvo['loja'])))->toBe(0)
        ->and(DB::table('stores')->where('id', $alvo['loja'])->exists())->toBeFalse()
        ->and(ProvisionConnection::get()->table('platform_store_links')->where('client_id', $alvo['cliente'])->exists())->toBeFalse()
        ->and(DB::table('sessions')->count())->toBe($sessoes - 1)
        ->and(linhasDaLoja($vizinha['loja']))->toBe($antes)
        ->and(linhasDaLoja(F::LOJA_A))->toBe($fixaAntes)
        ->and(gatilhosDesligados())->toBe([]);
    $disco = Storage::disk(StoreLogo::DISK);
    expect($disco->allFiles("stores/{$alvo['loja']}"))->toBe([])->and($disco->allFiles("stock-photos/{$alvo['loja']}"))->toBe([])
        ->and($disco->exists(StoreLogo::path($alvo['loja'])))->toBeFalse()
        ->and($disco->exists(StoreLogo::path($vizinha['loja'])))->toBeTrue()
        ->and($disco->allFiles("stores/{$vizinha['loja']}"))->toHaveCount(1);
});

it('repetir o pedido, ou pedir por cliente desconhecido, nao apaga nada', function () {
    $lojas = DB::table('stores')->count();

    foreach ([1, 2] as $_) {
        pedirExclusao(['action' => 'delete-store', 'clientId' => 999_999_999_999, 'operator' => 'master.7'])
            ->assertOk()->assertExactJson(['storeId' => null, 'filesRemoved' => null]);
    }
    expect(DB::table('stores')->count())->toBe($lojas);
});

it('sem assinatura certa, sem a acao no corpo ou com dado invalido, recusa e a loja continua', function () {
    $alvo = lojaCheia();
    $certo = ['action' => 'delete-store', 'clientId' => $alvo['cliente'], 'operator' => 'master.7'];

    pedirExclusao($certo, str_repeat('x', 40))->assertStatus(401);
    foreach ([['action' => null], ['action' => 'create'], ['clientId' => 0], ['clientId' => (string) $alvo['cliente']], ['operator' => 'a@b.com'], ['operator' => '']] as $troca) {
        pedirExclusao(array_merge($certo, $troca))->assertStatus(422);
    }
    expect(DB::table('stores')->where('id', $alvo['loja'])->exists())->toBeTrue();
});

it('falha no meio desfaz tudo: a loja, os dados e os gatilhos ficam como estavam', function () {
    $alvo = lojaCheia();
    $antes = linhasDaLoja($alvo['loja']);
    $conn = ProvisionConnection::get();

    try {
        $conn->transaction(function () use ($conn, $alvo): void {
            $conn->statement('select app_private.delete_linked_store(?, ?)', [$alvo['cliente'], $alvo['loja']]);
            expect($conn->table('stores')->where('id', $alvo['loja'])->exists())->toBeFalse();
            throw new RuntimeException('falha simulada');
        });
    } catch (RuntimeException) {
    }
    expect(linhasDaLoja($alvo['loja']))->toBe($antes)->and(gatilhosDesligados())->toBe([]);
});

it('a funcao do banco recusa loja de outro cliente e loja sem ligacao, e o app nao pode chama-la', function () {
    $alvo = lojaCheia();
    $outra = lojaCheia();
    $apagar = fn (string $conexao, int $cliente, int $loja) => fn () => DB::connection($conexao)->transaction(
        fn () => DB::connection($conexao)->statement('select app_private.delete_linked_store(?, ?)', [$cliente, $loja]));

    expect($apagar('pgsql_platform', $alvo['cliente'], $outra['loja']))->toThrow(QueryException::class, 'nao pertence a este cliente')
        ->and($apagar('pgsql_platform', $alvo['cliente'], F::LOJA_A))->toThrow(QueryException::class, 'nao pertence a este cliente')
        ->and($apagar((string) config('database.default'), $alvo['cliente'], $alvo['loja']))->toThrow(QueryException::class, 'permission denied');
    expect(DB::table('stores')->whereIn('id', [$alvo['loja'], $outra['loja'], F::LOJA_A])->count())->toBe(3);
});

it('arquivo que nao saiu e avisado, e repetir o pedido com o numero da loja refaz a limpeza; loja viva nunca perde arquivo', function () {
    $alvo = lojaCheia();
    $viva = lojaCheia();
    $pedido = ['action' => 'delete-store', 'clientId' => $alvo['cliente'], 'operator' => 'master.7'];
    app()->bind(StoreFiles::class, fn () => new class extends StoreFiles
    {
        public function deleteAll(int $storeId): bool
        {
            return false;
        }
    });
    pedirExclusao($pedido)->assertOk()->assertExactJson(['storeId' => $alvo['loja'], 'filesRemoved' => false]);
    app()->offsetUnset(StoreFiles::class);

    $disco = Storage::disk(StoreLogo::DISK);
    expect($disco->allFiles("stores/{$alvo['loja']}"))->toHaveCount(1);
    pedirExclusao($pedido + ['storeId' => $alvo['loja']])->assertOk()->assertExactJson(['storeId' => null, 'filesRemoved' => true]);
    expect($disco->allFiles("stores/{$alvo['loja']}"))->toBe([]);

    pedirExclusao($pedido + ['storeId' => $viva['loja']])->assertOk()->assertExactJson(['storeId' => null, 'filesRemoved' => null]);
    expect($disco->allFiles("stores/{$viva['loja']}"))->toHaveCount(1);
});
