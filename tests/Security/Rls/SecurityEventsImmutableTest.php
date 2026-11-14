<?php

use App\Domain\Stores\PlatformConnection;
use Illuminate\Database\QueryException;
use Tests\Support\PlatformFixture;
use Tests\Support\RlsFixture as F;

// RLS-09/teste 10 do doc 07: o gatilho tg_block_mutation recusa UPDATE, DELETE e TRUNCATE ate para o dono.
// Exige a credencial do dono: roda no servico "platform" (docker compose run --rm platform vendor/bin/pest ...).
beforeEach(function () {
    if (! PlatformFixture::donoDisponivel()) {
        $this->markTestSkipped('NOT_RUN: credencial do dono ausente neste ambiente (rode no servico platform).');
    }
});

it('o gatilho barra UPDATE, DELETE e TRUNCATE de security_events mesmo para o dono', function () {
    $conn = PlatformConnection::get();
    $ctx = PlatformConnection::context();
    $ctx->run(F::LOJA_A, fn () => $conn->table('security_events')->insert(['store_id' => F::LOJA_A, 'type' => 'login_ok']));

    foreach (["update security_events set severity = 'warning'", 'delete from security_events'] as $sql) {
        expect(fn () => PlatformConnection::context()->run(F::LOJA_A, fn () => $conn->statement($sql)))
            ->toThrow(QueryException::class, 'somente insercao');
    }
    expect(fn () => $conn->statement('truncate security_events'))->toThrow(QueryException::class, 'somente insercao');
});
