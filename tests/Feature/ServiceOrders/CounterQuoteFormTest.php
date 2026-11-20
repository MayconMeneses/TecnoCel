<?php

use App\Domain\Quotes\Models\QuoteVersion;
use App\Domain\ServiceOrders\Enums\ServiceOrderStatus as St;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Livewire\ServiceOrders\Form;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;
use Tests\Support\TransitionFixture as X;

// D-39 (tela): opcionais recolhidos em "Mais detalhes" e orcamento na abertura, com os erros do aparelho e do
// orcamento juntos e cada um no seu campo.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

it('mostra o essencial, recolhe os opcionais e so abre o bloco do orcamento quando pedido', function () {
    $ator = S::atendente();
    $cliente = C::criar(F::LOJA_A, 'Cliente Enxuto');

    F::em(F::LOJA_A, function () use ($ator, $cliente): void {
        $this->actingAs($ator);
        Livewire::test(Form::class, ['customer' => $cliente])
            ->assertSeeHtml('<details class="mais-detalhes"')
            ->assertSee('Mais detalhes (opcional)')
            ->assertSee('Lançar orçamento agora')
            ->assertDontSee('Técnico responsável')
            ->set('quote.enabled', true)
            ->assertSee('Técnico responsável')->assertSee('Valor da mão de obra (R$)')
            ->assertSet('quote.approvedByName', 'Cliente Enxuto');
    });
});

it('abre a OS com orcamento aprovado no balcao pela tela e vai para o detalhe', function () {
    $ator = S::atendente();
    $tec = X::tecnico();
    $cliente = C::criar(F::LOJA_A);

    F::em(F::LOJA_A, function () use ($ator, $tec, $cliente): void {
        $this->actingAs($ator);
        Livewire::test(Form::class, ['customer' => $cliente])
            ->set('brand', 'Samsung')->set('model', 'A54')->set('reportedDefect', 'Tela trincada')
            ->set('quote.enabled', true)->set('quote.technicianId', (string) $tec->id)
            ->set('quote.laborDescription', 'Troca de tela')->set('quote.laborPrice', '90,00')
            ->set('quote.partDescription', 'Tela')->set('quote.partPrice', '210,00')
            ->set('quote.approvedNow', true)->set('quote.partAvailability', 'available')
            ->call('save')->assertHasNoErrors()->assertRedirect();
        $os = ServiceOrder::query()->where('customer_id', $cliente->id)->sole();
        expect($os->status)->toBe(St::InRepair)
            ->and(QuoteVersion::query()->where('service_order_id', $os->id)->sole()->total_amount->cents())->toBe(30000);
    });
});

it('erros do aparelho e do orcamento voltam juntos, cada um no campo certo, e nada e gravado', function () {
    $ator = S::atendente();
    $cliente = C::criar(F::LOJA_A);

    F::em(F::LOJA_A, function () use ($ator, $cliente): void {
        $this->actingAs($ator);
        Livewire::test(Form::class, ['customer' => $cliente])
            ->set('model', 'A54')->set('reportedDefect', 'Nao liga')
            ->set('quote.enabled', true)->set('quote.partDescription', 'Bateria')->set('quote.partPrice', 'abc')
            ->call('save')
            ->assertHasErrors(['brand', 'quote.technicianId', 'quote.partPrice'])
            ->assertHasNoErrors(['quote.laborPrice'])
            ->assertNoRedirect();
        expect(ServiceOrder::query()->where('customer_id', $cliente->id)->count())->toBe(0);
    });
});

it('erro em campo recolhido abre o "Mais detalhes" para a pessoa ver onde corrigir', function () {
    $ator = S::atendente();
    $cliente = C::criar(F::LOJA_A);

    F::em(F::LOJA_A, function () use ($ator, $cliente): void {
        $this->actingAs($ator);
        Livewire::test(Form::class, ['customer' => $cliente])
            ->set('brand', 'Xiaomi')->set('model', 'Redmi')->set('reportedDefect', 'Nao carrega')->set('imei', '123')
            ->call('save')->assertHasErrors(['imei'])
            ->assertSeeHtml('<details class="mais-detalhes"  open');
    });
});
