<?php

use App\Domain\Identity\Enums\Role;
use App\Domain\Settings\Models\StoreSettings;
use App\Livewire\Settings\StoreSettingsForm;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;

// DB-M04 (base): dados da loja gravados por loja, so pelo administrador, com senha recente.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

it('o administrador salva nome fantasia e contato; segundo salvamento atualiza a mesma linha', function () {
    $adm = R::usuario([Role::Administrator]);

    F::em(F::LOJA_A, function () use ($adm): void {
        $this->actingAs($adm);
        Livewire::test(StoreSettingsForm::class)->set('tradeName', 'Loja Teste Um')->set('phone', '(85) 3000-0000')->call('save')->assertHasNoErrors()->assertSee('Dados da loja salvos.');
        Livewire::test(StoreSettingsForm::class)->assertSet('tradeName', 'Loja Teste Um')->set('tradeName', 'Loja Teste Dois')->call('save')->assertHasNoErrors();
        expect(StoreSettings::query()->count())->toBe(1)->and(StoreSettings::query()->firstOrFail()->trade_name)->toBe('Loja Teste Dois');
    });
    // A outra loja nao enxerga nem altera a linha da loja A.
    F::em(F::LOJA_B, fn () => expect(StoreSettings::query()->where('trade_name', 'Loja Teste Dois')->count())->toBe(0));
});

it('valida o nome fantasia e recusa quem nao e administrador', function () {
    $adm = R::usuario([Role::Administrator]);
    $atendente = R::usuario([Role::Attendant], mfa: false);

    F::em(F::LOJA_A, function () use ($adm, $atendente): void {
        $this->actingAs($adm);
        Livewire::test(StoreSettingsForm::class)->set('tradeName', '')->call('save')->assertHasErrors(['tradeName']);
        $this->actingAs($atendente);
        Livewire::test(StoreSettingsForm::class)->assertForbidden();
    });
});

it('sem senha recente redireciona para confirmar e nao grava', function () {
    $adm = R::usuario([Role::Administrator]);
    R::senhaVencida();

    F::em(F::LOJA_A, function () use ($adm): void {
        $this->actingAs($adm);
        Livewire::test(StoreSettingsForm::class)->set('tradeName', 'Sem Senha')->call('save')->assertRedirect(route('password.confirm'));
        expect(DB::table('store_settings')->where('trade_name', 'Sem Senha')->exists())->toBeFalse();
    });
});
