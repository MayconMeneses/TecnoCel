<?php

use App\Support\Tenancy\CrossStoreWriteException;
use App\Support\Tenancy\NoStoreContextException;
use Tests\Support\RlsFixture as F;
use Tests\Support\RlsProbe;

// BelongsToStore: falha fechado sem contexto; store_id fora de mass assignment (SEC-006).
beforeEach(fn () => F::reset());

it('consultar sem contexto lanca excecao (falha fechado)', function () {
    expect(fn () => RlsProbe::query()->get())->toThrow(NoStoreContextException::class)
        ->and(fn () => RlsProbe::count())->toThrow(NoStoreContextException::class)
        ->and(fn () => RlsProbe::find(1))->toThrow(NoStoreContextException::class);
});

it('criar sem contexto lanca excecao', function () {
    expect(fn () => RlsProbe::create(['label' => 'x']))->toThrow(NoStoreContextException::class);
});

it('o escopo filtra pela loja do contexto', function () {
    F::semear();

    F::em(F::LOJA_A, fn () => expect(RlsProbe::orderBy('label')->pluck('label')->all())->toBe(['a1', 'a2']));
    F::em(F::LOJA_B, fn () => expect(RlsProbe::orderBy('label')->pluck('label')->all())->toBe(['b1', 'b2']));
});

it('store_id vem do contexto e mass assignment de store_id e ignorado', function () {
    $modelo = F::em(F::LOJA_A, fn () => RlsProbe::create(['label' => 'novo', 'store_id' => F::LOJA_B]));

    expect($modelo->store_id)->toBe(F::LOJA_A);
    F::em(F::LOJA_B, fn () => expect(RlsProbe::count())->toBe(0));
});

it('forceFill com store_id de outra loja e recusado antes de gravar', function () {
    F::em(F::LOJA_A, function () {
        $m = new RlsProbe;
        $m->forceFill(['label' => 'x', 'store_id' => F::LOJA_B]);
        expect(fn () => $m->save())->toThrow(CrossStoreWriteException::class);
    });
});

it('nao permite trocar o store_id de um registro existente', function () {
    F::semear();

    F::em(F::LOJA_A, function () {
        $m = RlsProbe::firstOrFail();
        $m->store_id = F::LOJA_B;
        expect(fn () => $m->save())->toThrow(CrossStoreWriteException::class);
    });
});
