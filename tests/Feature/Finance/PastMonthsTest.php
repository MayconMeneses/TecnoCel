<?php

use App\Domain\Finance\Actions\RecordStoreSale;
use App\Domain\Finance\Models\StoreExpense;
use App\Domain\Finance\Models\StoreSale;
use App\Domain\Reports\Period;
use App\Domain\Reports\StoreReport;
use App\Livewire\Finance\Expenses;
use App\Livewire\Finance\Sales;
use Carbon\CarbonImmutable;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;
use Tests\Support\TransitionFixture as X;

// Auditoria de 2026-12-10 (item 8): Vendas e Despesas por mes e por pagina; lancamento de mes anterior aparece e pode
// ser anulado, sem mexer no mes fechado.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

function vendaNoMes(CarbonImmutable $quando, string $nome): StoreSale
{
    test()->travelTo($quando);
    $atd = S::atendente();
    $v = F::em(F::LOJA_A, fn () => app(RecordStoreSale::class)->handle($atd, 'accessory', $nome, '1', '70,00', '', 'pix'));
    test()->travelBack();

    return $v;
}

it('venda do mes anterior: some do mes atual, aparece no mes escolhido e e anulada sem mudar o mes fechado', function () {
    $anterior = CarbonImmutable::now('America/Fortaleza')->startOfMonth()->subMonth()->addDays(9)->setTime(12, 0);
    $nome = 'Venda antiga '.bin2hex(random_bytes(4));
    $v = vendaNoMes($anterior, $nome);
    $fechado = fn () => F::em(F::LOJA_A, fn () => StoreReport::build(Period::month($anterior->year, $anterior->month))->operations->sales->toDecimalString());
    $antes = $fechado();
    $admin = X::admin();

    F::em(F::LOJA_A, function () use ($admin, $nome, $v, $anterior): void {
        $this->actingAs($admin);
        Livewire::test(Sales::class)->assertDontSee($nome)
            ->call('mudarMes', -1)->assertSet('mes', $anterior->format('Y-m'))->assertSee($nome)
            ->set("voidReasons.{$v->id}", 'Lançada errado')->call('void', $v->id)->assertHasNoErrors()->assertSee('Anulada: Lançada errado')
            ->call('mudarMes', 1)->assertDontSee($nome);
        Livewire::withQueryParams(['mes' => $anterior->format('Y-m')])->test(Sales::class)->assertSee($nome);
    });
    expect($fechado())->toBe($antes);
});

it('mes futuro, invalido ou adulterado cai no atual', function () {
    $admin = X::admin();
    $atual = CarbonImmutable::now('America/Fortaleza');
    F::em(F::LOJA_A, function () use ($admin, $atual): void {
        $this->actingAs($admin);
        foreach (['2099-01', '2026-13', "2026-01' OR 1=1", ''] as $mes) {
            Livewire::test(Sales::class)->set('mes', $mes)->set('pagina', PHP_INT_MAX)->assertOk()->assertSee('de '.$atual->year);
            Livewire::test(Expenses::class)->set('mes', $mes)->set('pagina', -5)->assertOk()->assertSee('de '.$atual->year);
        }
        Livewire::test(Sales::class)->call('mudarMes', 1)->assertSet('mes', $atual->format('Y-m'));
    });
});

it('mais de 50 vendas no mes: a segunda pagina mostra as mais antigas e a venda nova volta ao mes atual', function () {
    $mes = CarbonImmutable::parse('2021-03-05 12:00:00', 'America/Fortaleza');
    $marca = bin2hex(random_bytes(4));
    for ($i = 0; $i < 51; $i++) {
        vendaNoMes($mes->addHours($i + 1), $i === 0 ? 'Primeira '.$marca : 'Outra '.$marca);
    }
    $admin = X::admin();
    F::em(F::LOJA_A, function () use ($admin, $marca, $mes): void {
        // O livro e so de insercao e o banco de teste acumula rodadas: as primeiras do mes caem sempre na ultima pagina.
        $ultima = (int) ceil(StoreSale::query()->where('sold_at', '>=', $mes->startOfMonth())->where('sold_at', '<', $mes->addMonth()->startOfMonth())->count() / 50);
        $this->actingAs($admin);
        Livewire::test(Sales::class)->set('mes', '2021-03')->assertDontSee('Primeira '.$marca)->assertSee('Página 1 de')
            ->call('irPara', $ultima)->assertSee('Primeira '.$marca)
            ->dispatch('venda-registrada')->assertSet('mes', now('America/Fortaleza')->format('Y-m'))->assertSet('pagina', 1);
    });
});

it('despesa do mes anterior aparece no mes escolhido e pode ser anulada', function () {
    $admin = X::admin();
    $dia = CarbonImmutable::now('America/Fortaleza')->startOfMonth()->subMonth()->addDays(4);
    $nome = 'Energia antiga '.bin2hex(random_bytes(4));
    F::em(F::LOJA_A, function () use ($admin, $dia, $nome): void {
        $this->actingAs($admin);
        $tela = Livewire::test(Expenses::class)->set('category', 'internet')->set('description', $nome)->set('amount', '80,00')->set('day', $dia->format('Y-m-d'))
            ->call('record')->assertHasNoErrors()->assertDontSee($nome)
            ->call('mudarMes', -1)->assertSee($nome);
        $d = StoreExpense::query()->where('description', $nome)->sole();
        $tela->set("voidReasons.{$d->id}", 'Valor errado')->call('void', $d->id)->assertHasNoErrors();
        expect($d->refresh()->voided_at)->not->toBeNull();
    });
});
