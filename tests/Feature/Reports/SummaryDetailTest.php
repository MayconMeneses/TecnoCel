<?php

use App\Domain\Credit\Actions\ReceiveDebtPayment;
use App\Domain\Credit\Actions\ReverseDebtReceipt;
use App\Domain\Credit\Models\CustomerDebt;
use App\Domain\Customers\Models\Customer;
use App\Domain\Finance\Actions\RecordStoreSale;
use App\Domain\Finance\Actions\VoidStoreEntry;
use App\Domain\Finance\Card\PaymentChoice;
use App\Domain\Finance\Models\StoreSale;
use App\Domain\Identity\Models\User;
use App\Domain\Reports\PeriodChoice;
use App\Domain\Reports\StoreReport;
use App\Domain\Reports\SummaryEntries;
use App\Domain\Reports\SummaryTile;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Livewire\Finance\Sales;
use App\Livewire\Reports\SummaryDetail;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\FinanceFixture as M;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;
use Tests\Support\TransitionFixture as X;

// D-119: cada quadro do resumo do mes abre a lista que forma o numero; a soma da lista e o numero do quadro.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

/**
 * Uma venda paga, uma anulada, uma com fiado recebido em duas partes, e uma OS entregue com pagamento e estorno.
 *
 * @return array{marca: string, cliente: Customer, paga: StoreSale, anulada: StoreSale, fiada: StoreSale, divida: CustomerDebt, os: ServiceOrder, admin: User, atd: User}
 */
function movimentoDoMes(int $loja = F::LOJA_A): array
{
    $atd = S::atendente($loja);
    $admin = X::admin($loja);
    $marca = 'Resumo '.bin2hex(random_bytes(4));
    $cliente = C::criar($loja, 'Cliente '.$marca);
    $vender = fn (string $nome, ?PaymentChoice $escolha = null): StoreSale => F::em($loja, fn () => app(RecordStoreSale::class)
        ->handle($atd, 'accessory', $nome, '1', '120,00', '', 'pix', customer: $cliente->public_id, pagamento: $escolha ?? new PaymentChoice));
    $paga = $vender("Paga {$marca}");
    $anulada = $vender("Anulada {$marca}");
    F::em($loja, fn () => app(VoidStoreEntry::class)->handle($admin, StoreSale::class, $anulada->id, 'Cliente desistiu'));
    $fiada = $vender("Fiada {$marca}", new PaymentChoice(credit: true, paidNow: '20,00'));
    $divida = F::em($loja, fn () => CustomerDebt::query()->where('store_sale_id', $fiada->id)->firstOrFail());
    foreach (['30,00', '15,00'] as $valor) {
        F::em($loja, fn () => app(ReceiveDebtPayment::class)->handle($atd, $divida->public_id, 'pix', $valor, bin2hex(random_bytes(16))));
    }
    $os = M::entregue($admin, $loja);
    M::estornar($admin, M::pagar($admin, $os, '50,00'), '10,00');

    return ['marca' => $marca, 'cliente' => $cliente, 'paga' => $paga, 'anulada' => $anulada, 'fiada' => $fiada, 'divida' => $divida, 'os' => $os, 'admin' => $admin, 'atd' => $atd];
}

it('a soma da lista e igual ao numero de cada quadro', function () {
    movimentoDoMes();
    F::em(F::LOJA_A, function (): void {
        $p = PeriodChoice::currentMonth()->period;
        $r = StoreReport::build($p);
        $e = app(SummaryEntries::class);
        foreach ([[SummaryTile::Received, 'received'], [SummaryTile::Completed, 'completed'], [SummaryTile::Delivered, 'delivered']] as [$q, $chave]) {
            expect($e->totals($q, $p)['count'])->toBe($r->counts[$chave], $q->value)->toBeGreaterThan(0);
        }
        foreach ([[SummaryTile::Revenue, $r->result->revenue], [SummaryTile::Sales, $r->operations->sales], [SummaryTile::CreditReceived, $r->operations->creditReceived],
            [SummaryTile::TotalRevenue, $r->operations->totalRevenue], [SummaryTile::Receivable, $r->receivable]] as [$q, $valor]) {
            expect($e->totals($q, $p)['total']->format())->toBe($valor->format(), $q->value);
        }
    });
});

it('vendas: a paga, a anulada com valor negativo e so a parte paga na hora da fiada', function () {
    $m = movimentoDoMes();
    F::em(F::LOJA_A, function () use ($m): void {
        $linhas = collect(app(SummaryEntries::class)->page(SummaryTile::Sales, PeriodChoice::currentMonth()->period, 1));
        $de = fn (StoreSale $v) => $linhas->where('ref', $v->public_id)->map(fn (array $l): string => $l['kind'].' '.$l['amount']->toDecimalString())->sort()->values()->all();
        expect($de($m['paga']))->toBe(['Venda no balcão 120.00'])
            ->and($de($m['anulada']))->toBe(['Venda anulada -120.00', 'Venda no balcão 120.00'])
            ->and($de($m['fiada']))->toBe(['Venda no balcão 20.00'])
            ->and($linhas->firstWhere('ref', $m['paga']->public_id)['person'])->toBe($m['atd']->name)
            ->and($linhas->firstWhere('ref', $m['paga']->public_id)['method'])->toBe('Pix');
    });
});

it('fiado: recebimento entra e estorno sai na lista', function () {
    $m = movimentoDoMes();
    F::em(F::LOJA_A, function () use ($m): void {
        $p = PeriodChoice::currentMonth()->period;
        $antes = app(SummaryEntries::class)->totals(SummaryTile::CreditReceived, $p);
        $recibo = $m['divida']->receipts()->orderBy('id')->firstOrFail();
        app(ReverseDebtReceipt::class)->handle($m['admin'], $recibo->public_id, 'Lançado errado');
        $linhas = collect(app(SummaryEntries::class)->page(SummaryTile::CreditReceived, $p, 1))->where('ref', $m['cliente']->public_id);
        expect($linhas->map(fn (array $l): string => $l['amount']->toDecimalString())->sort()->values()->all())->toBe(['-30.00', '15.00', '30.00'])
            ->and($antes['total']->subtract(app(SummaryEntries::class)->totals(SummaryTile::CreditReceived, $p)['total'])->format())->toBe('R$ 30,00')
            ->and(app(SummaryEntries::class)->totals(SummaryTile::CreditReceived, $p)['total']->format())->toBe(StoreReport::build($p)->operations->creditReceived->format());
    });
});

it('outra loja nao aparece em nenhum quadro', function () {
    $b = movimentoDoMes(F::LOJA_B);
    F::em(F::LOJA_A, function () use ($b): void {
        $refs = [$b['paga']->public_id, $b['anulada']->public_id, $b['fiada']->public_id, $b['cliente']->public_id, $b['os']->public_id];
        foreach (SummaryTile::cases() as $q) {
            expect(collect(app(SummaryEntries::class)->page($q, PeriodChoice::currentMonth()->period, 1))->pluck('ref')->intersect($refs)->all())->toBe([], $q->value);
        }
    });
});

it('a tela abre todos os quadros para o administrador, com link para a origem; os outros papeis nao entram', function () {
    $m = movimentoDoMes();
    $mes = now('America/Fortaleza')->format('Y-m');
    C::como($m['admin']);
    foreach (SummaryTile::cases() as $q) {
        $this->get(route('resumo.detalhe', ['quadro' => $q->value, 'mes' => $mes]))->assertOk()->assertSee($q->label())->assertSee('data-detalhe-total', false);
    }
    $this->get('/resumo/inventado')->assertNotFound();
    $this->get(route('painel'))->assertOk()->assertSee(route('resumo.detalhe', ['quadro' => 'vendas', 'mes' => $mes]));
    C::como($m['atd']);
    $this->get(route('resumo.detalhe', ['quadro' => 'vendas']))->assertForbidden();
    C::como(X::tecnico());
    $this->get(route('resumo.detalhe', ['quadro' => 'vendas']))->assertForbidden();
    F::em(F::LOJA_A, function () use ($m): void {
        $this->actingAs($m['admin']);
        Livewire::test(SummaryDetail::class, ['quadro' => 'vendas'])->assertSee("Paga {$m['marca']}")
            ->assertSeeHtml('venda='.$m['paga']->public_id.'#venda-'.$m['paga']->public_id)
            ->set('mes', '2021-01')->assertSee('Nada neste mês.')->assertSeeHtml('<strong data-detalhe-total>R$ 0,00</strong>');
    });
});

it('o link da venda abre a tela de vendas na pagina em que ela esta', function () {
    $m = movimentoDoMes();
    F::em(F::LOJA_A, function () use ($m): void {
        for ($i = 0; $i < 51; $i++) {
            app(RecordStoreSale::class)->handle($m['atd'], 'accessory', 'Depois '.$i, '1', '1,00', '', 'pix');
        }
        $this->actingAs($m['admin']);
        $url = route('vendas.index', ['mes' => now('America/Fortaleza')->format('Y-m'), 'venda' => $m['paga']->public_id]);
        $this->get($url)->assertOk()->assertSee('id="venda-'.$m['paga']->public_id.'"', false);
        Livewire::withQueryParams(['venda' => 'x'])->test(Sales::class)->assertSet('pagina', 1);
    });
});
