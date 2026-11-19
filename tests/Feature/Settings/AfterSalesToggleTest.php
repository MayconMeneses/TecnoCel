<?php

use App\Domain\Identity\RecentPasswordRequiredException;
use App\Domain\Settings\Actions\ToggleAfterSales;
use App\Domain\Settings\Models\StoreSettings;
use Illuminate\Auth\Access\AuthorizationException;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\PlatformFixture;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;
use Tests\Support\TransitionFixture as X;

// Lote 4.4 (D-09): o pos-venda automatico so liga por quem gerencia a loja, com senha recente, e fica auditado.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

it('administrador com senha recente liga e desliga; a mudanca vai para security_events', function () {
    $admin = X::admin();

    F::em(F::LOJA_A, fn () => app(ToggleAfterSales::class)->handle($admin, true));
    expect(F::em(F::LOJA_A, fn () => StoreSettings::query()->first()->whatsapp_after_sales_enabled))->toBeTrue();
    F::em(F::LOJA_A, fn () => app(ToggleAfterSales::class)->handle($admin, false));

    $evento = collect(PlatformFixture::eventosDaLoja(F::LOJA_A))->where('type', 'store_after_sales_toggled')->last();
    expect(json_decode($evento->context, true))->toMatchArray(['previous' => true, 'new' => false])
        ->and(F::em(F::LOJA_A, fn () => StoreSettings::query()->first()->whatsapp_after_sales_enabled))->toBeFalse();
});

it('atendente nao altera; sem senha recente pede confirmacao; a tela da loja mostra o interruptor', function () {
    $admin = X::admin();
    $atd = S::atendente();

    expect(fn () => F::em(F::LOJA_A, fn () => app(ToggleAfterSales::class)->handle($atd, true)))->toThrow(AuthorizationException::class);
    R::senhaVencida();
    expect(fn () => F::em(F::LOJA_A, fn () => app(ToggleAfterSales::class)->handle($admin, true)))->toThrow(RecentPasswordRequiredException::class);
    R::senhaRecente();
    C::como($admin);
    expect($this->get(route('loja.dados'))->assertOk()->getContent())->toContain('Pós-venda por WhatsApp');
});
