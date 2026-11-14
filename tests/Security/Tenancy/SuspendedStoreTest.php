<?php

use App\Support\Tenancy\SetStoreContext;
use App\Support\Tenancy\StoreJobMiddleware;
use App\Support\Tenancy\StoreScopedJob;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\Support\RlsFixture as F;

// D-13: efeito da suspensao. Lojas fixas do banco de teste: 101 e 202 ativas, 303 suspensa; 999999 nao existe.
const LOJA_SUSPENSA = 303;
const LOJA_INEXISTENTE = 999999;

function jobSusp(int $loja): StoreScopedJob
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

it('requisicao de loja suspensa ou inexistente recebe 403, perde a loja da sessao e nao abre contexto', function () {
    Route::middleware('web')->get('/_sonda-susp', fn () => response()->json(['contexto' => F::contextoDaConexao()]));

    foreach ([LOJA_SUSPENSA, LOJA_INEXISTENTE] as $loja) {
        $this->withSession([SetStoreContext::SESSION_KEY => $loja])->get('/_sonda-susp')->assertForbidden();
        expect(session()->has(SetStoreContext::SESSION_KEY))->toBeFalse();
    }
    expect(F::contextoDaConexao())->toBeNull();
});

it('requisicao de loja ativa segue normal com o contexto da loja', function () {
    Route::middleware('web')->get('/_sonda-ativa', fn () => response()->json(['contexto' => F::contextoDaConexao()]));

    $this->withSession([SetStoreContext::SESSION_KEY => F::LOJA_A])->get('/_sonda-ativa')
        ->assertOk()->assertJsonPath('contexto', (string) F::LOJA_A);
});

it('job de loja suspensa ou inexistente e pulado sem rodar nem abrir contexto; o de loja ativa roda', function () {
    $rodou = 0;
    foreach ([LOJA_SUSPENSA, LOJA_INEXISTENTE] as $loja) {
        $resultado = (new StoreJobMiddleware)->handle(jobSusp($loja), function () use (&$rodou) {
            $rodou++;

            return 'rodou';
        });
        expect($resultado)->toBeNull();
    }
    expect($rodou)->toBe(0)->and(F::contextoDaConexao())->toBeNull();

    $ok = (new StoreJobMiddleware)->handle(jobSusp(F::LOJA_A), fn () => F::contextoDaConexao());
    expect($ok)->toBe((string) F::LOJA_A);
});

it('a funcao do scheduler nao lista loja suspensa', function () {
    $ids = collect(DB::select('select * from app_private.list_active_store_ids() as id'))->pluck('id')->map(fn ($i) => (int) $i)->all();

    expect($ids)->not->toContain(LOJA_SUSPENSA);
});
