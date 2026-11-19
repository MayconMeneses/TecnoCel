<?php

use App\Domain\Reports\Period;
use App\Domain\Reports\StoreReport;
use App\Domain\ServiceOrders\Actions\DeliverServiceOrder;
use App\Domain\ServiceOrders\Enums\ServiceOrderTransition as T;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\FinanceFixture as M;
use Tests\Support\ReportFixture as RF;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;
use Tests\Support\TransitionFixture as X;

// G5-02 (lote 5.4, REPORTS_CATALOG regras 2 e 3): cada indicador usa a data do proprio fato e cada OS conta uma vez.
// Uma OS recebida em janeiro, concluida em fevereiro, paga tres vezes em marco e entregue em abril aparece em cada mes
// so no indicador daquele fato. Comparacao pela variacao de cada indicador (EV-FIX-05).
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
    $this->ano = random_int(2200, 2900);
});

afterEach(fn () => $this->travelBack());

/**
 * Indicadores de um mes da loja A em numeros inteiros (centavos para dinheiro), para comparar variacoes.
 *
 * @return array<string, int>
 */
function numerosDoMes(int $ano, int $mes, string $servico): array
{
    $r = F::em(F::LOJA_A, fn () => StoreReport::build(Period::month($ano, $mes)));
    $servicos = array_column($r->services, 'items', 'service');

    return [...$r->counts, ...$r->position, 'customers' => $r->customers, 'service' => $servicos[$servico] ?? 0,
        'cash' => $r->receipts['cash']->cents(), 'pix' => $r->receipts['pix']->cents(), 'revenue' => $r->result->revenue->cents(),
        'receivable' => $r->receivable->cents(), 'charged' => $r->charged->cents()];
}

it('G5-02: recebimento, conclusao, pagamento e entrega contam cada um no seu mes, uma vez por OS', function () {
    $y = $this->ano;
    $servico = 'troca de bateria '.RF::sufixo();
    $antes = array_map(fn (int $m) => numerosDoMes($y, $m, $servico), [1 => 1, 2 => 2, 3 => 3, 4 => 4]);
    $admin = X::admin();
    $tec = X::tecnico();

    $this->travelTo(RF::local("$y-01-10 10:00"));
    $cliente = C::criar(F::LOJA_A);
    $os = S::criar(F::LOJA_A, [], $cliente);
    S::criar(F::LOJA_A, [], $cliente);                                   // mesmo cliente: 2 recebidas, 1 cliente
    S::atribuir($os, $tec);
    $os = X::agir($tec, X::recarregar($os), T::StartDiagnosis);
    $this->travelTo(RF::local("$y-02-10 10:00"));
    $os = RF::concluida($admin, $servico, emDiagnostico: $os);           // cobrado 200,00
    $this->travelTo(RF::local("$y-03-10 10:00"));
    M::pagar($admin, $os, '50,00', metodo: 'cash');
    M::pagar($admin, $os, '60,00');
    M::pagar($admin, $os, '40,00');
    $this->travelTo(RF::local("$y-04-10 10:00"));
    $versao = X::recarregar($os)->version;
    F::em(F::LOJA_A, fn () => app(DeliverServiceOrder::class)->handle($admin, $os->id, 'Maria', $versao));

    $variacao = [];
    foreach ([1, 2, 3, 4] as $m) {
        $agora = numerosDoMes($y, $m, $servico);
        $variacao[$m] = array_filter(array_combine(array_keys($agora), array_map(fn (string $k) => $agora[$k] - $antes[$m][$k], array_keys($agora))));
    }

    expect($variacao)->toBe([
        1 => ['received' => 2, 'in_progress' => 2, 'customers' => 1],
        2 => ['completed' => 1, 'in_progress' => 2, 'service' => 1],
        3 => ['in_progress' => 2, 'cash' => 5000, 'pix' => 10000, 'revenue' => 15000],
        4 => ['delivered' => 1, 'in_progress' => 1, 'receivable' => 5000, 'charged' => 20000],
    ]);
});
