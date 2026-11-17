<?php

use App\Domain\Identity\Enums\Role;
use App\Domain\Settings\Models\StoreSettings;
use App\Livewire\Settings\StoreSettingsForm;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;

// OS-M01: o contador vive em store_settings (uma linha por loja). A linha nasce pelo contador ou pelo primeiro
// salvamento dos dados da loja, o que vier antes; o banco de teste e persistente, entao os valores sao relativos.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

it('abrir OS e salvar os dados da loja convivem na mesma linha de store_settings sem perder o contador', function () {
    $contador = fn () => (int) F::em(F::LOJA_A, fn () => DB::table('store_settings')->value('last_service_order_number') ?? 0);
    $antes = $contador();

    $primeira = S::criar(F::LOJA_A);
    $segunda = S::criar(F::LOJA_A);
    expect($segunda->number)->toBe($primeira->number + 1)->and($contador())->toBe($antes + 2);

    $adm = R::usuario([Role::Administrator]);
    F::em(F::LOJA_A, function () use ($adm): void {
        $this->actingAs($adm);
        Livewire::test(StoreSettingsForm::class)->set('tradeName', 'Loja Contador')->call('save')->assertHasNoErrors();
        expect(StoreSettings::query()->count())->toBe(1);
    });

    expect($contador())->toBe($antes + 2)->and(S::criar(F::LOJA_A)->number)->toBe($segunda->number + 1);
});
