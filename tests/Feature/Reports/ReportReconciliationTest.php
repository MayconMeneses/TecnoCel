<?php

use App\Domain\Finance\Actions\RecordServiceOrderCost;
use App\Domain\Finance\Actions\VoidServiceOrderCost;
use App\Domain\Identity\Models\User;
use App\Domain\Reports\Period;
use App\Domain\Reports\StoreReport;
use App\Domain\ServiceOrders\Enums\ServiceOrderTransition as T;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Support\Money\Money;
use Tests\Support\AuthFixture as A;
use Tests\Support\FinanceFixture as M;
use Tests\Support\LedgerRecount;
use Tests\Support\ReportFixture as RF;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\TransitionFixture as X;

// G5-01 (lote 5.4, REPORTS_CATALOG secao 4): os totais do relatorio conciliam com os livros recontados linha a linha
// (LedgerRecount), o ano e a soma dos doze meses, e um mes fechado nao muda com correcoes lancadas depois (regra 4).
// A conciliacao compara o periodo inteiro da loja, entao vale mesmo com dados de outras execucoes no mesmo periodo.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
    $this->ano = random_int(2200, 2900);
});

afterEach(fn () => $this->travelBack());

function custoDoRelatorio(User $admin, ServiceOrder $os, string $valor): int
{
    return F::em($os->store_id, fn () => app(RecordServiceOrderCost::class)->handle($admin, $os->id, 'part', 'Tela original', '1', $valor))->id;
}

function anularCustoDoRelatorio(User $admin, int $custoId): void
{
    F::em(F::LOJA_A, fn () => app(VoidServiceOrderCost::class)->handle($admin, $custoId, 'Lançado em dobro'));
}

/** @return array{payments: int, refunds: int, costs: int, receivable: int, charged: int, received: int, delivered: int} */
function contaDoRelatorio(StoreReport $r): array
{
    return [
        'payments' => $r->result->payments->cents(), 'refunds' => $r->result->refunds->cents(),
        'costs' => $r->result->directCost->add($r->result->warrantyCost)->cents(),
        'receivable' => $r->receivable->cents(), 'charged' => $r->charged->cents(),
        'received' => $r->counts['received'], 'delivered' => $r->counts['delivered'],
    ];
}

it('G5-01: relatorio do mes e do ano concilia com os livros recontados; o ano e a soma dos meses', function () {
    $admin = X::admin();
    $this->travelTo(RF::local("{$this->ano}-03-05 10:00"));
    $a = M::entregue($admin);                                   // cobrado 550,00
    M::pagar($admin, $a, '200,00', metodo: 'cash');
    $pix = M::pagar($admin, $a, '300,00');
    $errado = custoDoRelatorio($admin, $a, '80,00');
    custoDoRelatorio($admin, $a, '120,00');
    $this->travelTo(RF::local("{$this->ano}-03-20 10:00"));
    M::estornar($admin, $pix, '50,00');
    M::ajustar($admin, $a, 'discount', '30,00');
    anularCustoDoRelatorio($admin, $errado);
    $b = M::aprovada($admin, valor: '400,00');
    M::pagar($admin, $b, '100,00', metodo: 'credit_card');
    $this->travelTo(RF::local("{$this->ano}-04-02 10:00"));
    $b = X::agir($admin, X::recarregar($b), T::CompleteService);
    M::entregue($admin, valor: '90,00');

    F::em(F::LOJA_A, function (): void {
        foreach ([Period::month($this->ano, 3), Period::month($this->ano, 4), Period::year($this->ano)] as $p) {
            $r = StoreReport::build($p);
            $metodos = array_sum(array_map(fn (string $k) => $r->receipts[$k]->cents(), ['cash', 'pix', 'debit_card', 'credit_card']));
            expect(contaDoRelatorio($r))->toBe(LedgerRecount::of($p))
                ->and($metodos)->toBe($r->result->payments->cents())
                ->and($r->receipts['refunds']->cents())->toBe($r->result->refunds->cents())
                ->and($r->result->revenue->cents())->toBe($r->result->payments->cents() - $r->result->refunds->cents())
                ->and($r->result->grossResult->cents())->toBe($r->result->revenue->cents() - $r->result->directCost->cents() - $r->result->warrantyCost->cents());
        }

        $ano = StoreReport::build(Period::year($this->ano));
        $meses = array_map(fn (int $m) => StoreReport::build(Period::month($this->ano, $m)), range(1, 12));
        $somaMeses = fn (Closure $campo): int => array_sum(array_map($campo, $meses));
        expect($somaMeses(fn ($r) => $r->result->revenue->cents()))->toBe($ano->result->revenue->cents())
            ->and($somaMeses(fn ($r) => $r->result->directCost->cents()))->toBe($ano->result->directCost->cents())
            ->and($somaMeses(fn ($r) => $r->charged->cents()))->toBe($ano->charged->cents())
            ->and($somaMeses(fn ($r) => $r->counts['received']))->toBe($ano->counts['received'])
            ->and($somaMeses(fn ($r) => $r->counts['delivered']))->toBe($ano->counts['delivered'])
            ->and($somaMeses(fn ($r) => $r->counts['completed']))->toBe($ano->counts['completed'])
            ->and($somaMeses(fn ($r) => $r->customers))->toBeGreaterThanOrEqual($ano->customers)
            ->and($ano->receivable->cents())->toBe($meses[11]->receivable->cents());   // posicao: a do ultimo dia do ano
    });
});

it('G5-01, regra 4: um mes fechado e o mesmo antes e depois de estorno, anulacao, ajuste e nova conclusao no mes seguinte', function () {
    $admin = X::admin();
    $this->travelTo(RF::local("{$this->ano}-06-10 10:00"));
    $os = M::entregue($admin, valor: '300,00');
    $pago = M::pagar($admin, $os, '300,00');
    $custo = custoDoRelatorio($admin, $os, '70,00');
    $outra = X::agir($admin, M::aprovada($admin, valor: '150,00'), T::CompleteService);
    $junho = F::em(F::LOJA_A, fn () => StoreReport::build(Period::month($this->ano, 6)));
    $julho0 = F::em(F::LOJA_A, fn () => StoreReport::build(Period::month($this->ano, 7)));

    $this->travelTo(RF::local("{$this->ano}-07-03 10:00"));
    M::estornar($admin, $pago, '40,00');
    anularCustoDoRelatorio($admin, $custo);
    M::ajustar($admin, $os, 'surcharge', '25,00');
    $outra = X::agir($admin, X::recarregar($outra), T::BackToRepair, motivo: 'Voltou a falhar');
    X::agir($admin, X::recarregar($outra), T::CompleteService);

    F::em(F::LOJA_A, function () use ($junho, $julho0): void {
        $julho = StoreReport::build(Period::month($this->ano, 7));
        expect(StoreReport::build(Period::month($this->ano, 6)))->toEqual($junho)
            ->and($julho->result->refunds->subtract($julho0->result->refunds))->toEqual(Money::ofCents(4000))
            ->and($julho->result->directCost->subtract($julho0->result->directCost))->toEqual(Money::ofCents(-7000))
            ->and($julho->charged->subtract($julho0->charged))->toEqual(Money::ofCents(2500))
            ->and($julho->counts['completed'] - $julho0->counts['completed'])->toBe(0);   // a nova conclusao nao conta de novo (R-2)
    });
});
