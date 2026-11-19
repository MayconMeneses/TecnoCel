<?php

use App\Domain\WhatsApp\Models\WhatsAppMessage;
use App\Domain\WhatsApp\Sending\SendClaim;
use App\Support\Tenancy\CurrentStore;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\Support\AuthFixture as A;
use Tests\Support\RlsFixture as F;
use Tests\Support\WebhookFixture as W;

// G4-04 (lote 4.4): dois workers tentam assumir a MESMA mensagem com DUAS conexoes reais ao PostgreSQL. A conexao A
// assume (queued -> sending) e segura a transacao; a B espera a linha (lock_timeout) e, depois do commit de A, nao
// assume, porque a mensagem ja nao esta "queued". So um envio sai.
beforeEach(function () {
    A::isolarCache();
    config(['database.connections.pgsql_b' => config('database.connections.pgsql')]);
    DB::purge('pgsql_b');
});

afterEach(fn () => DB::purge('pgsql_b'));

function assumirNaConexaoB(int $loja, string $padrao, int $mensagemId): mixed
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
        $resultado = SendClaim::claim($mensagemId);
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

/** Mensagem "queued" de verdade (a elegibilidade nao importa aqui: a tomada condicional vem antes dela). */
function mensagemNaFila(): int
{
    $m = W::mensagem(F::LOJA_A);
    F::em(F::LOJA_A, fn () => DB::table('whatsapp_messages')->where('id', $m['id'])->update(['status' => 'queued', 'wamid' => null, 'attempts' => 0, 'next_attempt_at' => null]));

    return $m['id'];
}

it('com a mensagem assumida pela conexao A, a B espera e, depois do commit de A, nao assume', function () {
    $padrao = DB::getDefaultConnection();
    $id = mensagemNaFila();

    F::em(F::LOJA_A, function () use ($padrao, $id): void {
        $assumiu = WhatsAppMessage::query()->whereKey($id)->where('status', 'queued')->increment('attempts', 1, ['status' => 'sending']);
        expect($assumiu)->toBe(1);
        expect(fn () => assumirNaConexaoB(F::LOJA_A, $padrao, $id))->toThrow(QueryException::class, 'lock timeout');
    });

    expect(assumirNaConexaoB(F::LOJA_A, $padrao, $id))->toBeNull();
    $final = F::em(F::LOJA_A, fn () => WhatsAppMessage::query()->findOrFail($id));
    expect($final->status)->toBe('sending')->and($final->attempts)->toBe(1);
});
