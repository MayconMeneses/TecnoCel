<?php

use App\Domain\Customers\Models\Customer;
use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\Warranty\Actions\SearchWarranties;
use App\Livewire\Warranty\Index;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\FinanceFixture as M;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\TransitionFixture as X;

// D-66: aba Garantias. So OS entregues com garantia, pesquisa por protocolo, nome do cliente ou aparelho, visibilidade
// do tecnico como na lista de OS e nada de outra loja.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

/** @return list<int> ids das OS achadas pela pesquisa de garantias */
function garantiasAchadas(User $ator, string $texto): array
{
    return F::em($ator->store_id, fn () => collect(app(SearchWarranties::class)->handle($ator, $texto, 100)->items())->pluck('id')->all());
}

function renomearCliente(ServiceOrder $os, string $nome): void
{
    F::em($os->store_id, fn () => Customer::query()->whereKey($os->customer_id)->firstOrFail()->forceFill(['name' => $nome])->save());
}

it('acha pelo protocolo, pelo nome do cliente e pelo aparelho; so OS entregue com garantia', function () {
    $admin = X::admin();
    $fim = substr((string) hrtime(true), -6);
    $a = M::entregue($admin);
    $b = M::entregue($admin);
    renomearCliente($a, "Joana Prado {$fim}");
    renomearCliente($b, "Pedro Lima {$fim}");
    $aberta = M::aprovada($admin);
    renomearCliente($aberta, "Joana Prado {$fim}");
    $marca = $a->device_brand;
    $modelo = $a->device_model;

    expect(garantiasAchadas($admin, $a->protocol()))->toBe([$a->id])
        ->and(garantiasAchadas($admin, "joana {$fim}"))->toBe([$a->id])
        ->and(garantiasAchadas($admin, "{$fim}"))->not->toContain($aberta->id)
        ->and(garantiasAchadas($admin, mb_strtolower("{$marca} {$modelo} pedro {$fim}")))->toBe([$b->id])
        ->and(garantiasAchadas($admin, "pedro {$fim} zzzz"))->toBe([])
        ->and(garantiasAchadas($admin, ''))->toContain($a->id, $b->id)->not->toContain($aberta->id);
});

it('tecnico ve so as garantias das OS dele; outra loja nao aparece', function () {
    $admin = X::admin();
    $minha = M::entregue($admin);
    $outra = M::entregue($admin);
    // A OS entregue nao muda mais: o tecnico e o que ja estava nela.
    $tec = F::em(F::LOJA_A, fn () => User::query()->findOrFail($minha->assigned_technician_id));
    expect($outra->assigned_technician_id)->not->toBe($tec->id);
    $daLojaB = M::entregue(X::admin(F::LOJA_B), F::LOJA_B);

    expect(garantiasAchadas($tec, ''))->toContain($minha->id)->not->toContain($outra->id)
        ->and(garantiasAchadas($admin, ''))->not->toContain($daLojaB->id)
        ->and(garantiasAchadas($admin, $daLojaB->protocol()))->not->toContain($daLojaB->id);
});

it('a tela mostra situacao, datas e o termo; texto com codigo nao vira HTML', function () {
    $admin = X::admin();
    $os = M::entregue($admin);
    renomearCliente($os, '<b>Cliente</b> Teste');

    F::em(F::LOJA_A, function () use ($admin, $os): void {
        $this->actingAs($admin);
        Livewire::test(Index::class)->set('search', $os->protocol())
            ->assertSee('Ordem '.$os->protocol())->assertSee('Garantia até')->assertSeeHtml('data-tom="pronto"')
            ->assertSeeHtml('aria-label="Imprimir termo de garantia"')->assertDontSeeHtml('<b>Cliente</b>')
            ->set('search', 'zzzz-nada')->assertSee('Nenhuma garantia encontrada');
    });
    C::como($admin);
    $this->get(route('garantias.index'))->assertOk()->assertSee('Garantias');
    C::como(R::usuario([Role::Attendant], F::LOJA_A, mfa: false));
    $this->get(route('garantias.index'))->assertOk();
});
