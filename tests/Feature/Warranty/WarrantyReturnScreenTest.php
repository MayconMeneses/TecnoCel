<?php

use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Enums\ServiceOrderStatus as St;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Livewire\Warranty\ClaimPanel;
use App\Livewire\Warranty\OpenReturn;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\FinanceFixture as M;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;
use Tests\Support\TransitionFixture as X;
use Tests\Support\WarrantyFixture as W;

// Lote 3.5 (tela): abrir o retorno na OS original entregue e decidir a cobertura no painel da OS de retorno.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

it('atendente abre o retorno pela tela e vai para a nova OS; o tecnico nao ve o formulario', function () {
    $admin = X::admin();
    $original = M::entregue($admin);
    $atd = S::atendente();
    $tecId = $original->assigned_technician_id;
    $tec = F::em(F::LOJA_A, fn () => User::query()->findOrFail($tecId));

    C::como($tec);
    expect($this->get('/ordens/'.$original->public_id)->assertOk()->getContent())->not->toContain('Abrir retorno em garantia');
    C::como($atd);
    expect($this->get('/ordens/'.$original->public_id)->assertOk()->getContent())->toContain('Abrir retorno em garantia');

    F::em(F::LOJA_A, function () use ($atd, $original): void {
        $this->actingAs($atd);
        $tela = Livewire::test(OpenReturn::class, ['orderId' => $original->id]);
        $tela->call('open')->assertHasErrors(['reportedDefect']);
        $tela->set('reportedDefect', 'Tela voltou a piscar')->call('open')->assertHasNoErrors();
        $retorno = ServiceOrder::query()->where('origin_service_order_id', $original->id)->firstOrFail();
        $tela->assertRedirect(route('ordens.show', ['order' => $retorno->public_id]));
    });
});

it('painel: tecnico atribuido decide pela tela e inicia o conserto coberto; atendente ve a decisao sem o formulario', function () {
    $admin = X::admin();
    $tec = X::tecnico();
    $retorno = W::emDiagnostico($admin, M::entregue($admin), $tec);

    F::em(F::LOJA_A, function () use ($tec, $retorno): void {
        $this->actingAs($tec);
        Livewire::test(ClaimPanel::class, ['orderId' => $retorno->id])->assertSee('Pendente de decisão')->assertSee('Pendente de definição')
            ->set('coverage', 'covered')->set('coverageReason', 'Mesma tela trocada no conserto original')->call('decide')
            ->assertHasNoErrors()->assertRedirect(route('ordens.show', ['order' => $retorno->public_id]));
        Livewire::test(ClaimPanel::class, ['orderId' => $retorno->id])->assertSee('Coberto pela garantia')->assertSee('Garantia coberta: iniciar conserto')
            ->call('startRepair')->assertHasNoErrors();
    });
    expect(X::recarregar($retorno)->status)->toBe(St::InRepair);

    $atd = S::atendente();
    F::em(F::LOJA_A, function () use ($retorno, $atd): void {
        $this->actingAs($atd);
        Livewire::test(ClaimPanel::class, ['orderId' => $retorno->id])->assertSee('Coberto pela garantia')->assertDontSee('Registrar decisão');
    });
});
