<?php

use App\Domain\Customers\Models\Customer;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\Warranty\RepairWarrantyTermPdf;
use App\Livewire\ServiceOrders\WarrantyPanel;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\FinanceFixture as M;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\TransitionFixture as X;

// D-66: termo de garantia do conserto em PDF, depois da entrega da OS consertada. Traz a OS, o cliente, o aparelho,
// os itens e totais do orcamento aprovado e o prazo; so quem ve os valores baixa; sem garantia, outra loja: 404.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

function termoHtml(ServiceOrder $os): string
{
    return F::em($os->store_id, fn () => app(RepairWarrantyTermPdf::class)->html(ServiceOrder::query()->with('customer')->findOrFail($os->id)));
}

it('o termo traz a OS, o cliente, o aparelho, os itens e o total do orcamento aprovado e o prazo da garantia', function () {
    $admin = X::admin();
    $os = M::entregue($admin, valor: '350,00');
    $html = termoHtml($os);

    expect($html)->toContain('Termo de garantia do conserto')->toContain($os->protocol())
        ->toContain('R$ 350,00')->toContain('Garantia até')->toContain('Maria da Silva')
        ->toContain(e($os->device_brand))->toContain('Prazo da garantia');
});

it('texto do cadastro sai escapado no termo', function () {
    $admin = X::admin();
    $os = M::entregue($admin);
    F::em(F::LOJA_A, fn () => Customer::query()->whereKey($os->customer_id)->firstOrFail()->forceFill(['name' => '<script>alert(1)</script>'])->save());

    expect(termoHtml($os))->not->toContain('<script>alert(1)</script>')->toContain('&lt;script&gt;');
});

it('baixa o PDF: administrador sim; tecnico sem valores nao; OS sem entrega ou de outra loja da 404', function () {
    $admin = X::admin();
    $os = M::entregue($admin);
    C::como($admin);
    $r = $this->get(route('ordens.termo', ['order' => $os->public_id]))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect(substr((string) $r->getContent(), 0, 4))->toBe('%PDF');

    $aberta = M::aprovada($admin);
    C::como($admin);
    $this->get(route('ordens.termo', ['order' => $aberta->public_id]))->assertNotFound();

    $outra = M::entregue(X::admin(F::LOJA_B), F::LOJA_B);
    C::como($admin);
    $this->get(route('ordens.termo', ['order' => $outra->public_id]))->assertNotFound();

    C::como(X::tecnico());
    $this->get(route('ordens.termo', ['order' => $os->public_id]))->assertForbidden();
});

it('o quadro de garantia da OS mostra o botao do termo so para quem ve os valores', function () {
    $admin = X::admin();
    $os = M::entregue($admin);

    F::em(F::LOJA_A, function () use ($admin, $os): void {
        $this->actingAs($admin);
        Livewire::test(WarrantyPanel::class, ['orderId' => $os->id])->assertSeeHtml('data-termo-conserto')->assertSeeHtml('aria-label="Imprimir termo de garantia"');
    });
});
