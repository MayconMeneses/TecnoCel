<?php

use App\Domain\Finance\Actions\RecordServiceOrderCost;
use App\Domain\Reports\FinancialIndicators;
use App\Domain\Reports\MonthlyTrend;
use App\Domain\Reports\Period;
use App\Livewire\Reports\Index;
use App\Support\Money\Money;
use App\Support\Ui\ReportCharts;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\FinanceFixture as M;
use Tests\Support\ReportFixture as RF;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\TransitionFixture as X;

// D-38 e D-42: graficos de lucro e gastos. Cada mes do grafico vem de FinancialIndicators (result e operations), o mesmo
// calculo dos blocos da tela; a janela e de 12 meses ate o mes do fim do periodo.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
    $this->ano = random_int(2200, 2900);
});

afterEach(fn () => $this->travelBack());

it('o grafico mensal usa o mesmo resultado do bloco Financeiro e a janela de 12 meses ate o fim do periodo', function () {
    $admin = X::admin();
    $this->travelTo(RF::local("{$this->ano}-10-05 10:00"));
    $os = M::aprovada($admin);
    M::pagar($admin, $os, '120,00');
    F::em(F::LOJA_A, fn () => app(RecordServiceOrderCost::class)->handle($admin, $os->id, 'part', 'Tela', '1', '30,00'));
    $this->travelTo(RF::local("{$this->ano}-11-10 10:00"));
    M::pagar($admin, M::aprovada($admin), '200,00');
    $this->travelBack();

    F::em(F::LOJA_A, function (): void {
        $pontos = app(MonthlyTrend::class)->build(Period::month($this->ano, 11));
        expect($pontos)->toHaveCount(12)
            ->and($pontos[0]['title'])->toBe('dez/'.($this->ano - 1))
            ->and($pontos[11]['title'])->toBe("nov/{$this->ano}");
        foreach ([10 => 10, 11 => 11] as $indice => $mes) {
            $r = app(FinancialIndicators::class)->result(Period::month($this->ano, $mes));
            $op = app(FinancialIndicators::class)->operations(Period::month($this->ano, $mes), $r);
            // D-42: receita = OS + vendas; gastos = custos das OS + custo das vendas + despesas; resultado = lucro liquido.
            expect($pontos[$indice]['revenue']->equals($op->totalRevenue))->toBeTrue()
                ->and($pontos[$indice]['costs']->equals($op->totalCosts($r)))->toBeTrue()
                ->and($pontos[$indice]['result']->equals($op->netResult))->toBeTrue();
        }
        expect($pontos[10]['revenue']->cents())->toBeGreaterThanOrEqual(12000)
            ->and($pontos[10]['costs']->cents())->toBeGreaterThanOrEqual(3000);

        $anual = app(MonthlyTrend::class)->build(Period::year($this->ano));
        expect($anual[0]['title'])->toBe("jan/{$this->ano}")->and($anual[11]['title'])->toBe("dez/{$this->ano}");
    });
});

it('a tela mostra os graficos com os valores do periodo, sem repetir os indicadores data-ind', function () {
    $admin = X::admin();
    $this->travelTo(RF::local("{$this->ano}-11-10 10:00"));
    M::pagar($admin, M::aprovada($admin), '150,00');
    $this->travelBack();

    F::em(F::LOJA_A, function () use ($admin): void {
        $this->actingAs($admin);
        $r = app(FinancialIndicators::class)->result(Period::month($this->ano, 11));
        $html = Livewire::test(Index::class)->set('tipo', 'mes')->set('ano', (string) $this->ano)->set('mes', '11')
            ->assertOk()->assertSee('Lucro e gastos')->assertSee('Últimos 12 meses até o fim do período')
            ->assertSeeHtml('data-grafico="periodo"')->assertSeeHtml('data-grafico="meses"')
            ->assertSee('Ver os números mês a mês')->html();
        expect(substr_count($html, 'data-ind="revenue"'))->toBe(1)
            ->and($html)->toContain($r->revenue->format());
    });
});

it('resultado negativo fica abaixo da linha do zero e em vermelho; barras proporcionais sem float', function () {
    $p = fn (int $rec, int $cus) => ['label' => 'x', 'title' => 'x', 'revenue' => Money::ofCents($rec), 'costs' => Money::ofCents($cus), 'result' => Money::ofCents($rec - $cus)];
    $g = ReportCharts::months([$p(10000, 2000), $p(0, 5000)]);

    expect($g['groups'][1]['result'])->toBeGreaterThan($g['zero'])
        ->and($g['groups'][0]['result'])->toBeLessThan($g['zero'])
        ->and($g['groups'][1]['revenue']['h'])->toBe(0);

    $b = ReportCharts::bars(['a' => Money::ofCents(40000), 'b' => Money::ofCents(10000), 'c' => Money::ofCents(-30000)], 460);
    expect($b['a']['width'])->toBe(460)->and($b['b']['width'])->toBe(115)->and($b['c'])->toBe(['width' => 345, 'negative' => true]);
    expect(ReportCharts::bars(['a' => Money::zero()], 460)['a']['width'])->toBe(0);
});
