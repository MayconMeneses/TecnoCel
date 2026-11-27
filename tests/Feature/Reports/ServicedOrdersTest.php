<?php

use App\Domain\Customers\Models\Customer;
use App\Domain\Reports\Period;
use App\Domain\Reports\PeriodChoice;
use App\Domain\Reports\ReportCsv;
use App\Domain\Reports\ServicedOrders;
use App\Domain\Reports\StoreReport;
use App\Livewire\Reports\Index;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\ReportFixture as RF;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\TransitionFixture as X;

// D-52: "Servicos realizados" com uma linha por OS concluida: nome do cliente, modelo do aparelho e item, com link
// para a OS (o que foi feito e o retorno em garantia). So na tela; o CSV continua sem dado pessoal.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
    $this->ano = random_int(2200, 2900);
});

afterEach(fn () => $this->travelBack());

it('lista a OS concluida com cliente, aparelho, item e link; outra loja e outro periodo ficam de fora', function () {
    $admin = X::admin();
    $item = 'troca de conector '.RF::sufixo();
    $this->travelTo(RF::local("{$this->ano}-05-12 10:00"));
    $os = RF::concluida($admin, $item);
    $outraLoja = RF::concluida(X::admin(F::LOJA_B), 'troca de tela '.RF::sufixo(), F::LOJA_B);
    $this->travelBack();
    $cliente = F::em(F::LOJA_A, fn () => Customer::query()->findOrFail($os->customer_id)->name);

    $linhas = F::em(F::LOJA_A, fn () => app(ServicedOrders::class)->list(Period::month($this->ano, 5)));
    $minha = collect($linhas)->firstWhere('public_id', $os->public_id);
    expect($minha)->not->toBeNull()->and($minha['customer'])->toBe($cliente)->and($minha['items'])->toBe($item)
        ->and($minha['device'])->toBe(trim($os->device_brand.' '.$os->device_model))
        ->and(collect($linhas)->pluck('public_id'))->not->toContain($outraLoja->public_id)
        // Outro periodo: a OS concluida em maio nao entra em junho (o ano sorteado pode ter OS de outros testes).
        ->and(collect(F::em(F::LOJA_A, fn () => app(ServicedOrders::class)->list(Period::month($this->ano, 6))))->pluck('public_id'))->not->toContain($os->public_id);

    F::em(F::LOJA_A, function () use ($admin, $os, $cliente, $item): void {
        $this->actingAs($admin);
        Livewire::test(Index::class)->set('ano', (string) $this->ano)->set('mes', '5')
            ->assertSeeHtml('data-servicos')->assertSee($cliente)->assertSee($item)
            ->assertSeeHtml(route('ordens.show', ['order' => $os->public_id]));
    });
    $escolha = PeriodChoice::parse(['tipo' => 'mes', 'ano' => (string) $this->ano, 'mes' => '5', 'de' => '', 'ate' => '']);
    $csv = F::em(F::LOJA_A, fn () => ReportCsv::render($escolha, StoreReport::build($escolha->period)));
    expect($csv)->toContain($item)->not->toContain($cliente);
});
