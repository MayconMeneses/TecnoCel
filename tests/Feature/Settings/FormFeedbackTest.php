<?php

use App\Livewire\Settings\PixForm;
use App\Livewire\Settings\StoreSettingsForm;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\TransitionFixture as X;

// Auditoria de 2026-12-10 (item 7): o aviso de salvo e o erro anterior nao sobrevivem a proxima tentativa.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

it('dados da loja: erro apaga o aviso de salvo e acerto apaga o erro', function () {
    $admin = X::admin();
    F::em(F::LOJA_A, function () use ($admin): void {
        $this->actingAs($admin);
        Livewire::test(StoreSettingsForm::class)
            ->set('tradeName', 'Loja de Teste')->call('save')->assertHasNoErrors()->assertSet('message', 'Dados da loja salvos.')
            ->set('tradeName', str_repeat('x', 500))->call('save')->assertHasErrors('tradeName')->assertSet('message', '')
            ->set('tradeName', 'Loja de Teste')->call('save')->assertHasNoErrors()->assertSet('message', 'Dados da loja salvos.');
    });
});

it('Pix: depois de um erro, salvar certo limpa o erro', function () {
    $admin = X::admin();
    F::em(F::LOJA_A, function () use ($admin): void {
        $this->actingAs($admin);
        $tela = Livewire::test(PixForm::class)->set('pixKey', str_repeat('x', 300))->call('save')->assertSet('pixMessage', '');
        expect($tela->errors()->isNotEmpty())->toBeTrue();
        $tela->set('pixKey', '')->set('pixName', '')->set('pixCity', '')->call('save')->assertHasNoErrors();
    });
});
