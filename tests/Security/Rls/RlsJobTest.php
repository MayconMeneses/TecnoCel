<?php

use App\Support\Tenancy\NoStoreContextException;
use App\Support\Tenancy\StoreContextAlreadySetException;
use App\Support\Tenancy\StoreJobMiddleware;
use App\Support\Tenancy\StoreScopedJob;
use Illuminate\Support\Facades\DB;
use Tests\Support\RlsFixture as F;

// RLS-06: o job sem store_id falha; com a loja A nunca enxerga B.
beforeEach(fn () => F::reset());

function jobDaLoja(int $loja): StoreScopedJob
{
    return new class($loja) implements StoreScopedJob
    {
        public function __construct(private readonly int $loja) {}

        public function storeId(): int
        {
            return $this->loja;
        }
    };
}

it('RLS-06: job sem store_id (sem StoreScopedJob) falha e nao roda', function () {
    $rodou = false;

    expect(fn () => (new StoreJobMiddleware)->handle(new stdClass, function () use (&$rodou) {
        $rodou = true;
    }))->toThrow(NoStoreContextException::class);
    expect($rodou)->toBeFalse();
});

it('RLS-06: job com store_id invalido falha', function () {
    expect(fn () => (new StoreJobMiddleware)->handle(jobDaLoja(0), fn () => 1))
        ->toThrow(NoStoreContextException::class);
});

it('RLS-06: job da loja A enxerga so a loja A e limpa o contexto ao terminar', function () {
    F::semear();
    $job = jobDaLoja(F::LOJA_A);

    $rotulos = (new StoreJobMiddleware)->handle($job, fn () => DB::table('rls_probes')->orderBy('label')->pluck('label')->all());

    expect($rotulos)->toBe(['a1', 'a2'])
        ->and(F::contextoDaConexao())->toBeNull()
        ->and(F::total())->toBe(0);
});

it('RLS-06: job que falha desfaz a transacao e nao deixa contexto', function () {
    expect(fn () => (new StoreJobMiddleware)->handle(jobDaLoja(F::LOJA_A), function () {
        DB::table('rls_probes')->insert(['store_id' => F::LOJA_A, 'label' => 'meio']);
        throw new RuntimeException('job falhou');
    }))->toThrow(RuntimeException::class);

    expect(F::contextoDaConexao())->toBeNull()
        ->and(F::em(F::LOJA_A, fn () => F::total()))->toBe(0);
});

it('RLS-06: job recusa rodar se o contexto ja estava definido', function () {
    expect(fn () => F::em(F::LOJA_A, fn () => (new StoreJobMiddleware)->handle(jobDaLoja(F::LOJA_B), fn () => 1)))
        ->toThrow(StoreContextAlreadySetException::class);
});
