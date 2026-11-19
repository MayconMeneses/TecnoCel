<?php

use App\Domain\Finance\Actions\RecordServiceOrderCost;
use App\Domain\Finance\Actions\VoidServiceOrderCost;
use App\Domain\Finance\Data\PeriodResult;
use App\Domain\Finance\Models\ServiceOrderFinancials;
use App\Domain\Quotes\Actions\RefuseQuote;
use App\Domain\ServiceOrders\Actions\DeliverServiceOrder;
use App\Domain\ServiceOrders\Enums\ServiceOrderTransition as T;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;
use Tests\Support\AuthFixture as A;
use Tests\Support\FinanceFixture as M;
use Tests\Support\QuoteFixture as Q;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\TransitionFixture as X;
use Tests\Support\WarrantyFixture as W;

// Lote 3.3, G3-05 (FINANCIAL_RULES secao 9): formulas por periodo e por OS contra os exemplos calculados a mao. A suite
// nao limpa o banco e as lojas de teste acumulam lancamentos de execucoes anteriores. Por isso cada teste guarda o
// resultado de outubro a dezembro antes de lancar e compara so a variacao que ele mesmo causou (deterministico mesmo
// que o ano sorteado repita o de outra execucao); o ano sorteado bem no futuro so reduz o ruido. O relogio da
// aplicacao viaja para as datas do exemplo (horario de Fortaleza).
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
    // PERIODO_ANO_FIXO repete o mesmo ano de proposito (prova de que a comparacao por variacao aguenta colisoes).
    $this->ano = (int) (getenv('PERIODO_ANO_FIXO') ?: random_int(2200, 2900));
    $this->base = [];
    foreach ([F::LOJA_A, F::LOJA_B] as $loja) {
        foreach ([10, 11, 12] as $mes) {
            $this->base[$loja][$mes] = M::mes($loja, $this->ano, $mes);
        }
    }
});

/** O que o teste somou ao mes desde o inicio (resultado atual menos a linha de base). */
function variacao(object $teste, int $loja, int $mes): PeriodResult
{
    $agora = M::mes($loja, $teste->ano, $mes);
    $antes = $teste->base[$loja][$mes];
    $menos = fn (string $campo) => $agora->{$campo}->subtract($antes->{$campo});

    return new PeriodResult($menos('payments'), $menos('refunds'), $menos('revenue'), $menos('directCost'), $menos('warrantyCost'), $menos('grossResult'));
}

afterEach(fn () => $this->travelBack());

/** Leva o relogio a um instante local de Fortaleza do ano sorteado. */
function emFortaleza(object $teste, string $mesDiaHora): void
{
    $teste->travelTo(CarbonImmutable::parse("{$teste->ano}-$mesDiaHora", 'America/Fortaleza'));
}

function dec(?object $m): ?string
{
    return $m?->toDecimalString();
}

it('EX-01: dois pagamentos no mes somam 500,00; variante com o segundo em dezembro divide 200,00 e 300,00', function () {
    $admin = X::admin();
    $os = M::entregue($admin, valor: '500,00');
    $os2 = M::entregue($admin, valor: '500,00');

    emFortaleza($this, '11-05 10:00');
    M::pagar($admin, $os, '200,00');
    expect(dec(M::saldo($os)->receivable))->toBe('300.00');
    emFortaleza($this, '11-20 10:00');
    M::pagar($admin, $os, '300,00');
    expect(dec(M::saldo($os)->receivable))->toBe('0.00')->and(dec(variacao($this, F::LOJA_A, 11)->revenue))->toBe('500.00');

    M::pagar($admin, $os2, '200,00');
    emFortaleza($this, '12-02 10:00');
    M::pagar($admin, $os2, '300,00');
    expect(dec(variacao($this, F::LOJA_A, 11)->revenue))->toBe('700.00')->and(dec(variacao($this, F::LOJA_A, 12)->revenue))->toBe('300.00');
});

it('EX-02: estorno no mes seguinte deixa outubro intacto e novembro negativo; o abatimento zera o a receber', function () {
    $admin = X::admin();
    $os = M::entregue($admin, valor: '400,00');

    emFortaleza($this, '10-28 15:00');
    $p = M::pagar($admin, $os, '400,00');
    emFortaleza($this, '11-03 09:00');
    M::estornar($admin, $p, '400,00');

    expect(dec(variacao($this, F::LOJA_A, 10)->revenue))->toBe('400.00')
        ->and(dec(variacao($this, F::LOJA_A, 11)->revenue))->toBe('-400.00')
        ->and(dec(M::saldo($os)->receivable))->toBe('400.00');
    M::ajustar($admin, $os, 'discount', '400,00', 'Serviço desfeito');
    expect(dec(M::saldo($os)->charged))->toBe('0.00')->and(dec(M::saldo($os)->receivable))->toBe('0.00');
});

it('EX-03 / FIN-010: recusa nao gera cobrado, a receber nem faturamento', function () {
    $admin = X::admin();
    $os = Q::osEmDiagnostico();
    $v = Q::enviar($admin, Q::rascunho($admin, $os));
    $versao = Q::versaoDaOs($v);
    emFortaleza($this, '11-10 10:00');
    F::em(F::LOJA_A, fn () => app(RefuseQuote::class)->handle($admin, $v->id, $versao));
    $os = X::recarregar($os);
    F::em(F::LOJA_A, fn () => app(DeliverServiceOrder::class)->handle($admin, $os->id, 'Maria', $os->version));

    $f = F::em(F::LOJA_A, fn () => ServiceOrderFinancials::query()->findOrFail($os->id));
    expect(dec($f->charged_amount))->toBe('0.00')->and(dec($f->receivable_amount))->toBe('0.00')->and($f->accepts_money)->toBeFalse()
        ->and(dec(variacao($this, F::LOJA_A, 11)->revenue))->toBe('0.00');
});

it('EX-06: abatimento de 100,00 deixa cobrado 500,00 e a receber 50,00; faturamento do mes fica 450,00', function () {
    $admin = X::admin();
    $os = M::entregue($admin, valor: '600,00');

    emFortaleza($this, '11-12 10:00');
    M::pagar($admin, $os, '450,00');
    emFortaleza($this, '11-14 10:00');
    M::ajustar($admin, $os, 'discount', '100,00', 'Cortesia da loja');

    $s = M::saldo($os);
    expect(dec($s->charged))->toBe('500.00')->and(dec($s->received))->toBe('450.00')->and(dec($s->receivable))->toBe('50.00')
        ->and(dec(variacao($this, F::LOJA_A, 11)->revenue))->toBe('450.00');
});

it('EX-08: pagamento as 22:30 do dia 30 em Fortaleza (01:30 UTC do dia 1) conta em novembro', function () {
    $admin = X::admin();
    $os = M::entregue($admin, valor: '100,00');

    $this->travelTo(CarbonImmutable::parse("{$this->ano}-12-01 01:30:00", 'UTC'));
    M::pagar($admin, $os, '100,00');

    expect(dec(variacao($this, F::LOJA_A, 11)->revenue))->toBe('100.00')->and(dec(variacao($this, F::LOJA_A, 12)->revenue))->toBe('0.00');
});

it('EX-09: sinal antes da aprovacao e recusado; sinal depois conta no mes; na entrega nasce o a receber de 500,00', function () {
    $admin = X::admin();
    $semAprovacao = Q::osEmDiagnostico();
    Q::enviar($admin, Q::rascunho($admin, $semAprovacao));
    emFortaleza($this, '10-31 10:00');
    expect(fn () => M::pagar($admin, $semAprovacao, '300,00'))->toThrow(ValidationException::class, 'orçamento aprovado');

    $os = M::aprovada($admin, valor: '800,00');
    emFortaleza($this, '11-02 10:00');
    M::pagar($admin, $os, '300,00');
    expect(M::saldo($os)->charged)->toBeNull()->and(M::saldo($os)->receivable)->toBeNull();
    emFortaleza($this, '11-12 10:00');
    $os = X::agir($admin, X::recarregar($os), T::CompleteService);
    F::em(F::LOJA_A, fn () => app(DeliverServiceOrder::class)->handle($admin, $os->id, 'Maria', $os->version));
    expect(dec(M::saldo($os)->receivable))->toBe('500.00');
    M::pagar($admin, $os, '500,00');

    expect(dec(variacao($this, F::LOJA_A, 11)->revenue))->toBe('800.00')->and(dec(variacao($this, F::LOJA_A, 10)->revenue))->toBe('0.00');
});

it('resultado bruto (D-17): faturamento menos custos do periodo; custo anulado sai no mes da anulacao', function () {
    $admin = X::admin();
    $os = M::entregue($admin, valor: '300,00');

    emFortaleza($this, '10-08 10:00');
    $peca = F::em(F::LOJA_A, fn () => app(RecordServiceOrderCost::class)->handle($admin, $os->id, 'part', 'Tela', '1', '90,00'));
    $errado = F::em(F::LOJA_A, fn () => app(RecordServiceOrderCost::class)->handle($admin, $os->id, 'other', 'Frete', '1', '20,00'));
    emFortaleza($this, '10-10 10:00');
    M::pagar($admin, $os, '300,00');
    $out = variacao($this, F::LOJA_A, 10);
    expect(dec($out->revenue))->toBe('300.00')->and(dec($out->directCost))->toBe('110.00')->and(dec($out->warrantyCost))->toBe('0.00')
        ->and(dec($out->grossResult))->toBe('190.00');

    emFortaleza($this, '11-05 10:00');
    F::em(F::LOJA_A, fn () => app(VoidServiceOrderCost::class)->handle($admin, $errado->id, 'Frete lançado por engano'));
    expect(dec(variacao($this, F::LOJA_A, 10)->directCost))->toBe('110.00')
        ->and(dec(variacao($this, F::LOJA_A, 11)->directCost))->toBe('-20.00')
        ->and(dec(F::em(F::LOJA_A, fn () => ServiceOrderFinancials::query()->findOrFail($os->id))->direct_cost))->toBe('90.00');
    expect($peca->id)->toBeGreaterThan(0);
});

it('EX-04 / G3-06: custo do retorno coberto vai para o custo de garantia do mes; o pagamento e recusado', function () {
    $admin = X::admin();
    $tec = X::tecnico();
    $custo = fn ($os, $tipo, $desc, $valor) => F::em(F::LOJA_A, fn () => app(RecordServiceOrderCost::class)->handle($admin, $os->id, $tipo, $desc, '1', $valor));
    $original = M::entregue($admin, valor: '300,00');
    emFortaleza($this, '10-08 10:00');
    $custo($original, 'part', 'Tela', '90,00');
    emFortaleza($this, '10-10 10:00');
    M::pagar($admin, $original, '300,00');

    emFortaleza($this, '11-15 10:00');
    $retorno = W::emDiagnostico($admin, $original, $tec);
    W::decidir($tec, $retorno, 'covered');
    emFortaleza($this, '11-16 10:00');
    $custo($retorno, 'part', 'Tela nova', '120,00');
    $custo($retorno, 'third_party_service', 'Micro solda terceirizada', '30,00');

    $out = variacao($this, F::LOJA_A, 10);
    $nov = variacao($this, F::LOJA_A, 11);
    expect(dec($out->revenue))->toBe('300.00')->and(dec($out->directCost))->toBe('90.00')->and(dec($out->warrantyCost))->toBe('0.00')
        ->and(dec($nov->revenue))->toBe('0.00')->and(dec($nov->directCost))->toBe('0.00')->and(dec($nov->warrantyCost))->toBe('150.00')
        ->and(dec($nov->grossResult))->toBe('-150.00')
        ->and(dec(F::em(F::LOJA_A, fn () => ServiceOrderFinancials::query()->findOrFail($retorno->id))->warranty_cost))->toBe('150.00')
        ->and(fn () => M::pagar($admin, $retorno, '10,00'))->toThrow(ValidationException::class);
});

it('isolamento: o periodo da loja A nao soma lancamentos da loja B', function () {
    $osB = M::entregue(X::admin(F::LOJA_B), F::LOJA_B, '100,00');
    emFortaleza($this, '11-10 10:00');
    M::pagar(X::admin(F::LOJA_B), $osB, '100,00');

    expect(dec(variacao($this, F::LOJA_A, 11)->revenue))->toBe('0.00')->and(dec(variacao($this, F::LOJA_B, 11)->revenue))->toBe('100.00');
});
