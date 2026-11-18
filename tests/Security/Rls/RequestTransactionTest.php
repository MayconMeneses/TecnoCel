<?php

use Illuminate\Support\Facades\Route;
use Tests\Support\AuthFixture as A;
use Tests\Support\RlsFixture as F;
use Tests\Support\RlsProbe;

// T-02, OS-D12: a transacao aberta por SetStoreContext nao pode confirmar escrita de uma requisicao que terminou em erro.
beforeEach(function () {
    A::isolarCache();
    Route::middleware(['web', 'auth'])->get('/_teste/escreve-e-falha/{marca}', function (string $marca) {
        RlsProbe::query()->create(['label' => $marca]);
        throw new RuntimeException('falha depois de escrever');
    });
    Route::middleware(['web', 'auth'])->get('/_teste/escreve-e-responde/{marca}', function (string $marca) {
        RlsProbe::query()->create(['label' => $marca]);

        return response('ok');
    });
});

it('requisicao que termina em erro desfaz o que gravou', function () {
    $user = A::usuario();
    $marca = 'falha-'.bin2hex(random_bytes(6));

    $this->withSession(A::sessaoDe($user))->actingAs($user)->get('/_teste/escreve-e-falha/'.$marca)->assertStatus(500);

    expect(F::em(F::LOJA_A, fn () => RlsProbe::query()->where('label', $marca)->count()))->toBe(0);
});

it('resposta 4xx confirma o que gravou: contador de tentativas e auditoria nao podem ser desfeitos', function () {
    Route::middleware(['web', 'auth'])->get('/_teste/escreve-e-nega/{marca}', function (string $marca) {
        RlsProbe::query()->create(['label' => $marca]);
        abort(403);
    });
    $user = A::usuario();
    $marca = 'negado-'.bin2hex(random_bytes(6));

    $this->withSession(A::sessaoDe($user))->actingAs($user)->get('/_teste/escreve-e-nega/'.$marca)->assertForbidden();

    expect(F::em(F::LOJA_A, fn () => RlsProbe::query()->where('label', $marca)->count()))->toBe(1);
});

it('requisicao que termina bem confirma o que gravou', function () {
    $user = A::usuario();
    $marca = 'ok-'.bin2hex(random_bytes(6));

    $this->withSession(A::sessaoDe($user))->actingAs($user)->get('/_teste/escreve-e-responde/'.$marca)->assertOk();

    expect(F::em(F::LOJA_A, fn () => RlsProbe::query()->where('label', $marca)->count()))->toBe(1);
});
