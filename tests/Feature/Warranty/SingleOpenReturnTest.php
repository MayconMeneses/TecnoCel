<?php

use App\Domain\ServiceOrders\Enums\ServiceOrderTransition as T;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use Illuminate\Validation\ValidationException;
use Tests\Support\AuthFixture as A;
use Tests\Support\FinanceFixture as M;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\TransitionFixture as X;
use Tests\Support\WarrantyFixture as W;

// Auditoria de 2026-12-10 (item 9): um retorno em garantia aberto por vez para a mesma OS.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

it('segundo retorno da mesma OS e recusado com o numero do aberto; duplo clique e retorno encerrado passam', function () {
    $admin = X::admin();
    $original = M::entregue($admin);
    $chave = bin2hex(random_bytes(16));
    $primeiro = W::abrir($admin, $original, chave: $chave);

    expect(W::abrir($admin, $original, chave: $chave)->id)->toBe($primeiro->id)
        ->and(fn () => W::abrir($admin, $original))->toThrow(ValidationException::class, $primeiro->protocol())
        ->and(F::em(F::LOJA_A, fn () => ServiceOrder::query()->where('origin_service_order_id', $original->id)->count()))->toBe(1);

    X::agir($admin, X::recarregar($primeiro), T::Cancel, 'Cliente desistiu do retorno');
    expect(W::abrir($admin, $original)->id)->not->toBe($primeiro->id);
});

it('o retorno de outra OS nao atrapalha', function () {
    $admin = X::admin();
    W::abrir($admin, M::entregue($admin));

    expect(W::abrir($admin, M::entregue($admin))->kind)->toBe('warranty_return');
});
