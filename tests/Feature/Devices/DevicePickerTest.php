<?php

use App\Domain\Devices\Enums\DeviceType;
use App\Domain\ServiceOrders\Actions\DeliverServiceOrder;
use App\Domain\ServiceOrders\Enums\ServiceOrderTransition as T;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\Stock\Models\StockItem;
use App\Livewire\Devices\PicksDevice;
use App\Livewire\Finance\Sales;
use App\Livewire\ServiceOrders\Form;
use App\Livewire\Stock\Create;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\FinanceFixture as M;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;
use Tests\Support\StockFixture as K;
use Tests\Support\TransitionFixture as X;
use Tests\Support\WarrantyFixture as W;

// D-61 (telas): tipo, pesquisa, listas de marca e modelo e as capacidades do modelo escolhido, iguais no estoque, na
// venda e na OS. O resultado e escolhido pela chave; o texto do aparelho nunca vem do navegador.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

it('estoque: pesquisar e escolher preenche marca e modelo e mostra so as capacidades daquele modelo', function () {
    $atd = S::atendente();
    $imei = K::imei();

    F::em(F::LOJA_A, function () use ($atd, $imei): void {
        $this->actingAs($atd);
        Livewire::test(Create::class)->set('kind', 'device')
            ->set('deviceSearch', 'iphone 16 pro max')->assertSee('iPhone 16 Pro Max')
            ->call('pickDevice', PicksDevice::deviceKey('Apple', 'iPhone 16 Pro Max'))->assertSet('deviceBrand', 'Apple')->assertSet('deviceModel', 'iPhone 16 Pro Max')->assertSet('deviceSearch', '')
            ->assertSeeHtml('value="1 TB"')->assertDontSeeHtml('value="128 GB"')
            ->set('deviceStorage', '512 GB')->set('deviceCondition', 'new')->set('deviceImei', $imei)->set('unitCost', '5.000,00')->set('salePrice', '7.000,00')
            ->call('save')->assertHasNoErrors()->assertRedirect();
    });
    $item = F::em(F::LOJA_A, fn () => StockItem::query()->where('device_imei', $imei)->firstOrFail());

    expect($item->device_type)->toBe(DeviceType::Phone)->and($item->name)->toBe('Apple iPhone 16 Pro Max 512 GB');
});

it('trocar o tipo limpa a escolha; relogio e fone escondem o IMEI e a pesquisa so traz o tipo escolhido', function () {
    $atd = S::atendente();
    F::em(F::LOJA_A, function () use ($atd): void {
        $this->actingAs($atd);
        Livewire::test(Create::class)->set('kind', 'device')
            ->set('deviceBrand', 'Samsung')->set('deviceModel', 'Galaxy A15')->set('deviceImei', '490154203237518')->assertSeeHtml('id="device-imei"')
            ->set('deviceType', 'watch')->assertSet('deviceBrand', '')->assertSet('deviceModel', '')->assertSet('deviceImei', '')
            ->assertDontSeeHtml('id="device-imei"')
            ->set('deviceSearch', 'galaxy a15')->assertSee('Nenhum modelo na lista')
            ->set('deviceSearch', 'galaxy watch')->assertSee('Galaxy Watch7')
            ->call('pickDevice', PicksDevice::deviceKey('Samsung', 'Galaxy A15'))->assertSet('deviceBrand', '');
    });
});

it('pesquisa com erro de digitacao mostra a forma certa; tocar nela troca a pesquisa e mostra os modelos', function () {
    $atd = S::atendente();
    F::em(F::LOJA_A, function () use ($atd): void {
        $this->actingAs($atd);
        Livewire::test(Create::class)->set('kind', 'device')
            ->set('deviceSearch', 'samsumg galxy a15')->assertSee('Você quis dizer')->assertSee('Samsung Galaxy A15')->assertDontSee('Nenhum modelo na lista')
            ->call('useDeviceSuggestion')->assertSet('deviceSearch', 'Samsung Galaxy A15')->assertDontSee('Você quis dizer')
            ->call('pickDevice', PicksDevice::deviceKey('Samsung', 'Galaxy A15'))->assertSet('deviceBrand', 'Samsung')->assertSet('deviceModel', 'Galaxy A15')
            ->set('deviceSearch', 'iphnoe 13')->assertSee('iPhone 13')->call('useDeviceSuggestion')->assertSet('deviceSearch', 'iPhone 13')
            ->set('deviceSearch', 'xpto zzzz')->assertDontSee('Você quis dizer')->assertSee('Nenhum modelo na lista')
            ->call('useDeviceSuggestion')->assertSet('deviceSearch', 'xpto zzzz');
    });
});

it('a sugestao funciona igual na venda e na abertura da OS, e texto com codigo nao vira HTML', function () {
    $atd = S::atendente();
    $cliente = C::criar(F::LOJA_A);
    F::em(F::LOJA_A, function () use ($atd, $cliente): void {
        $this->actingAs($atd);
        Livewire::test(Sales::class)->set('kind', 'device')
            ->set('deviceSearch', 'motorla g54')->assertSee('Motorola G54')->call('useDeviceSuggestion')
            ->call('pickDevice', PicksDevice::deviceKey('Motorola', 'Moto G54 5G'))->assertSet('deviceBrand', 'Motorola')->assertSet('deviceModel', 'Moto G54 5G');
        Livewire::test(Form::class, ['customer' => $cliente])->set('deviceType', 'tablet')
            ->set('deviceSearch', 'galxy tab s9')->assertSee('Você quis dizer')->call('useDeviceSuggestion')
            ->assertSee('Galaxy Tab S9 FE')->call('pickDevice', PicksDevice::deviceKey('Samsung', 'Galaxy Tab S9 FE'))->assertSet('brand', 'Samsung');
        Livewire::test(Create::class)->set('kind', 'device')
            ->set('deviceSearch', '<img src=x onerror=alert(1)> samsumg')->assertDontSeeHtml('<img src=x')
            ->set('deviceSearch', str_repeat('samsumg ', 40))->assertOk();
    });
});

it('OS: a abertura grava tipo e armazenamento escolhidos; o retorno em garantia copia os dois', function () {
    $atd = S::atendente();
    $cliente = C::criar(F::LOJA_A);
    F::em(F::LOJA_A, function () use ($atd, $cliente): void {
        $this->actingAs($atd);
        Livewire::test(Form::class, ['customer' => $cliente])->set('deviceType', 'tablet')
            ->set('deviceSearch', 'tab s9')->call('pickDevice', PicksDevice::deviceKey('Samsung', 'Galaxy Tab S9 FE'))->assertSet('brand', 'Samsung')->assertSet('model', 'Galaxy Tab S9 FE')
            ->set('storage', '256 GB')->set('reportedDefect', 'Tela riscada')->call('save')->assertHasNoErrors()->assertRedirect();
    });
    $os = F::em(F::LOJA_A, fn () => ServiceOrder::query()->where('customer_id', $cliente->id)->firstOrFail());

    // Retorno: OS consertada com tipo e armazenamento gravados antes da entrega (entregue nao muda mais).
    $admin = X::admin();
    $aprovada = M::aprovada($admin);
    F::em(F::LOJA_A, fn () => DB::table('service_orders')->where('id', $aprovada->id)->update(['device_type' => 'tablet', 'device_storage' => '128 GB']));
    $pronta = X::agir($admin, X::recarregar($aprovada), T::CompleteService);
    F::em(F::LOJA_A, fn () => app(DeliverServiceOrder::class)->handle($admin, $pronta->id, 'Maria da Silva', $pronta->version));
    $retorno = W::abrir($atd, X::recarregar($aprovada));

    expect($os->device_type)->toBe(DeviceType::Tablet)->and($os->device_storage)->toBe('256 GB')
        ->and($retorno->device_type)->toBe(DeviceType::Tablet)->and($retorno->device_storage)->toBe('128 GB');
});
