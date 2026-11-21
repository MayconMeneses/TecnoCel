<?php

use App\Domain\Finance\Actions\RecordStoreExpense;
use App\Domain\Finance\Actions\RecordStoreSale;
use App\Domain\Finance\Actions\VoidStoreEntry;
use App\Domain\Finance\Models\StoreSale;
use App\Domain\Reports\FinancialIndicators;
use App\Domain\Reports\Period;
use App\Domain\Reports\PeriodChoice;
use App\Domain\Reports\ReportCsv;
use App\Domain\Reports\StoreReport;
use Tests\Support\AuthFixture as A;
use Tests\Support\FinanceFixture as M;
use Tests\Support\ReportFixture as RF;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\TransitionFixture as X;

// D-42: vendas e despesas entram no relatorio sem mudar o faturamento das OS (D-04). Receita total = faturamento +
// vendas; lucro liquido = resultado bruto + vendas - custo das vendas - despesas. A anulacao conta no mes em que e
// feita, entao o mes fechado nao muda. Cada teste roda num ano sorteado (nao conta lancamentos de outros testes).
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
    $this->ano = random_int(2200, 2900);
});

afterEach(fn () => $this->travelBack());

it('receita total e lucro liquido conciliam com faturamento, vendas, custo das vendas e despesas', function () {
    $admin = X::admin();
    $this->travelTo(RF::local("{$this->ano}-05-10 10:00"));
    M::pagar($admin, M::aprovada($admin), '300,00');
    F::em(F::LOJA_A, function () use ($admin): void {
        app(RecordStoreSale::class)->handle($admin, 'accessory', 'Capinha', '4', '30,00', '10,00', 'pix');
        app(RecordStoreSale::class)->handle($admin, 'part', 'Bateria avulsa', '1', '150,00', '', 'cash');
        app(RecordStoreExpense::class)->handle($admin, 'rent', 'Aluguel de maio', '800,00', "{$this->ano}-05-05");
    });

    F::em(F::LOJA_A, function (): void {
        $fin = app(FinancialIndicators::class);
        $r = $fin->result(Period::month($this->ano, 5));
        $op = $fin->operations(Period::month($this->ano, 5), $r);
        expect($op->sales->cents())->toBe(27000)->and($op->salesCost->cents())->toBe(4000)->and($op->expenses->cents())->toBe(80000)
            ->and($op->totalRevenue->equals($r->revenue->add($op->sales)))->toBeTrue()
            ->and($op->netResult->equals($op->totalRevenue->subtract($op->totalCosts($r))))->toBeTrue()
            ->and($r->revenue->cents())->toBeGreaterThanOrEqual(30000);   // faturamento das OS nao inclui as vendas (D-04)
        expect($op->netResult->cents())->toBe($r->revenue->cents() - $r->directCost->cents() - $r->warrantyCost->cents() + 27000 - 4000 - 80000);
    });
});

it('anular uma venda no mes seguinte muda o mes seguinte e deixa o mes fechado como estava', function () {
    $admin = X::admin();
    $this->travelTo(RF::local("{$this->ano}-08-20 10:00"));
    $venda = F::em(F::LOJA_A, fn () => app(RecordStoreSale::class)->handle($admin, 'accessory', 'Fone', '1', '100,00', '40,00', 'pix'));
    $this->travelTo(RF::local("{$this->ano}-09-03 10:00"));
    F::em(F::LOJA_A, fn () => app(VoidStoreEntry::class)->handle($admin, StoreSale::class, $venda->id, 'Cliente devolveu'));
    $this->travelBack();

    F::em(F::LOJA_A, function (): void {
        $fin = app(FinancialIndicators::class);
        $agosto = $fin->operations(Period::month($this->ano, 8));
        $setembro = $fin->operations(Period::month($this->ano, 9));
        expect($agosto->sales->cents())->toBe(10000)->and($agosto->salesCost->cents())->toBe(4000)
            ->and($setembro->sales->cents())->toBe(-10000)->and($setembro->salesCost->cents())->toBe(-4000);
    });
});

it('a tela e o CSV mostram as mesmas linhas novas', function () {
    $admin = X::admin();
    $this->travelTo(RF::local("{$this->ano}-03-12 10:00"));
    F::em(F::LOJA_A, function () use ($admin): void {
        app(RecordStoreSale::class)->handle($admin, 'accessory', 'Película', '2', '20,00', '', 'cash');
        app(RecordStoreExpense::class)->handle($admin, 'energy', 'Luz de março', '90,00', "{$this->ano}-03-10");
    });
    $this->travelBack();

    F::em(F::LOJA_A, function (): void {
        $escolha = PeriodChoice::parse(['tipo' => 'mes', 'ano' => (string) $this->ano, 'mes' => '3', 'de' => '', 'ate' => '']);
        $r = StoreReport::build($escolha->period);
        $csv = ReportCsv::render($escolha, $r);
        expect($csv)->toContain('Financeiro (R$);Vendas no balcão (peças, acessórios e aparelhos);40,00')
            ->toContain('Financeiro (R$);Despesas da loja;90,00')
            ->toContain('Financeiro (R$);Lucro líquido;'.str_replace('.', ',', $r->operations->netResult->toDecimalString()));
    });
});
