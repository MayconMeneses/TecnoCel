<?php

use App\Domain\ServiceOrders\Actions\OpenServiceOrder;
use App\Domain\ServiceOrders\Actions\ReserveProtocolNumber;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\ServiceOrders\Models\ServiceOrderCounter;
use App\Support\Tenancy\CurrentStore;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\RlsFixture as F;
use Tests\Support\ServiceOrderFixture as S;

// OS-M01 / DB-M02: protocolo unico por loja sob concorrencia real, com DUAS conexoes ao PostgreSQL.
// O PHP e de um fio so, entao a concorrencia e provada assim: a conexao A segura o lock do contador (transacao aberta)
// e a conexao B tenta reservar com lock_timeout curto; B precisa esperar (e estourar o tempo), nao furar a fila.

beforeEach(function () {
    A::isolarCache();
    config(['database.connections.pgsql_b' => config('database.connections.pgsql')]);
    DB::purge('pgsql_b');
});

afterEach(function () {
    DB::purge('pgsql_b');
});

/** Roda o callback numa transacao da conexao B, com o contexto da loja e lock_timeout de 300 ms. */
function naConexaoB(int $loja, string $padrao, Closure $callback): mixed
{
    $b = DB::connection('pgsql_b');
    $b->beginTransaction();
    DB::setDefaultConnection('pgsql_b');
    $atual = app(CurrentStore::class);
    $jaTinha = $atual->has();
    try {
        $b->select("select set_config('app.store_id', ?, true)", [(string) $loja]);
        $b->statement("set local lock_timeout = '300ms'");
        if (! $jaTinha) {
            $atual->set($loja);
        }
        $resultado = $callback();
        $b->commit();

        return $resultado;
    } catch (Throwable $e) {
        $b->rollBack();
        throw $e;
    } finally {
        if (! $jaTinha) {
            $atual->clear();
        }
        DB::setDefaultConnection($padrao);
    }
}

function reservar(): int
{
    $r = app(ReserveProtocolNumber::class);

    return $r->advance($r->lock(), ReserveProtocolNumber::currentYear());
}

it('a segunda conexao espera o lock do contador: sem lock liberado ela estoura o tempo, nao fura a fila', function () {
    $padrao = DB::getDefaultConnection();
    $numeroA = null;

    F::em(F::LOJA_A, function () use ($padrao, &$numeroA): void {
        $numeroA = reservar();
        expect(fn () => naConexaoB(F::LOJA_A, $padrao, fn () => reservar()))->toThrow(QueryException::class, 'lock timeout');
    });
    $numeroB = naConexaoB(F::LOJA_A, $padrao, fn () => reservar());

    expect($numeroB)->toBe($numeroA + 1);
});

it('a abertura de OS pela Action tambem espera o lock e so entao recebe o numero seguinte', function () {
    $padrao = DB::getDefaultConnection();
    $ator = S::atendente();
    $cliente = C::criar(F::LOJA_A);
    $numeroA = null;

    F::em(F::LOJA_A, function () use ($padrao, $ator, $cliente, &$numeroA): void {
        $numeroA = reservar();
        expect(fn () => naConexaoB(F::LOJA_A, $padrao, fn () => app(OpenServiceOrder::class)->handle($ator, $cliente->id, S::dados(), bin2hex(random_bytes(16)))))
            ->toThrow(QueryException::class, 'lock timeout');
    });
    $os = naConexaoB(F::LOJA_A, $padrao, fn () => app(OpenServiceOrder::class)->handle($ator, $cliente->id, S::dados(), bin2hex(random_bytes(16))));

    expect($os->number)->toBe($numeroA + 1);
});

it('vinte reservas alternando as duas conexoes dao numeros distintos e consecutivos', function () {
    $padrao = DB::getDefaultConnection();
    $numeros = [];
    for ($i = 0; $i < 10; $i++) {
        $numeros[] = F::em(F::LOJA_A, fn () => reservar());
        $numeros[] = naConexaoB(F::LOJA_A, $padrao, fn () => reservar());
    }

    expect(count(array_unique($numeros)))->toBe(20)
        ->and($numeros)->toBe(range($numeros[0], $numeros[0] + 19));
});

it('a reserva so vale se a transacao confirma: rollback nao deixa buraco no protocolo', function () {
    $antes = F::em(F::LOJA_A, fn () => ServiceOrderCounter::query()->firstOrFail()->last_service_order_number);
    try {
        F::em(F::LOJA_A, function (): void {
            reservar();
            throw new RuntimeException('falha depois de reservar');
        });
    } catch (RuntimeException) {
    }
    $depois = F::em(F::LOJA_A, fn () => ServiceOrderCounter::query()->firstOrFail()->last_service_order_number);

    expect($depois)->toBe($antes);
});

it('cada loja tem a propria sequencia: reservar na loja B nao mexe no contador da loja A', function () {
    $contadorA = fn () => F::em(F::LOJA_A, fn () => ServiceOrderCounter::query()->firstOrFail()->last_service_order_number);
    F::em(F::LOJA_A, fn () => reservar());
    $a = $contadorA();
    $b1 = F::em(F::LOJA_B, fn () => reservar());
    $b2 = F::em(F::LOJA_B, fn () => reservar());

    expect($b2)->toBe($b1 + 1)->and($contadorA())->toBe($a);
});

it('o banco recusa protocolo repetido na mesma loja, mesmo se a aplicacao falhar', function () {
    $ator = S::atendente();
    $os = S::criar(F::LOJA_A, [], null, $ator);

    F::em(F::LOJA_A, function () use ($os, $ator): void {
        $linha = S::linha(F::LOJA_A, $os->customer_id, $ator->id, ['number' => $os->number]);
        expect(fn () => DB::table('service_orders')->insert($linha))->toThrow(QueryException::class, 'service_orders_store_year_number_unique');
    });
    expect(F::em(F::LOJA_A, fn () => ServiceOrder::query()->where('number', $os->number)->count()))->toBe(1);
});

it('o mesmo numero pode existir em lojas diferentes', function () {
    $a = S::criar(F::LOJA_A);
    $b = S::criar(F::LOJA_B);
    $atorA = S::atendente(F::LOJA_A);
    $atorB = S::atendente(F::LOJA_B);
    // Numero alto e aleatorio, fora da faixa do contador: o banco de teste e persistente e um numero baixo reutilizado
    // na loja B acabaria colidindo com o contador quando ele chegasse la (poluicao entre execucoes).
    $numero = random_int(500000000, 900000000);
    F::em(F::LOJA_A, function () use ($a, $atorA, $numero): void {
        expect(DB::table('service_orders')->insert(S::linha(F::LOJA_A, $a->customer_id, $atorA->id, ['number' => $numero])))->toBeTrue();
    });
    F::em(F::LOJA_B, function () use ($b, $atorB, $numero): void {
        $linha = S::linha(F::LOJA_B, $b->customer_id, $atorB->id, ['number' => $numero]);
        expect(DB::table('service_orders')->insert($linha))->toBeTrue();
    });
});
