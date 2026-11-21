<?php

use App\Domain\Identity\Models\User;
use App\Domain\Quotes\Actions\ApproveQuote;
use App\Domain\Quotes\Actions\RefuseQuote;
use App\Domain\Quotes\Enums\ApprovalPart;
use App\Domain\Quotes\Enums\QuoteDecisionChannel;
use App\Domain\Reports\FinancialIndicators;
use App\Domain\Reports\OrderIndicators;
use App\Domain\Reports\Period;
use App\Domain\Reports\ServiceIndicators;
use App\Domain\ServiceOrders\Actions\DeliverServiceOrder;
use App\Domain\ServiceOrders\Enums\ServiceOrderTransition as T;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use Carbon\CarbonImmutable;
use Tests\Support\AuthFixture as A;
use Tests\Support\FinanceFixture as M;
use Tests\Support\QuoteFixture as Q;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\TransitionFixture as X;

// Lote 5.2 (D-29, REQUISITOS REQ-029 a REQ-031, G5-03): consultas da camada Reports contra um cenario montado a mao.
// A suite nao limpa o banco: cada teste usa um ano sorteado e compara a VARIACAO de cada indicador (resultado depois
// menos resultado antes), o que e deterministico mesmo com dados de outras execucoes.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
    $this->ano = (int) (getenv('PERIODO_ANO_FIXO') ?: random_int(2200, 2900));
});

afterEach(fn () => $this->travelBack());

function quando(object $t, string $mesDiaHora): void
{
    $t->travelTo(CarbonImmutable::parse("{$t->ano}-$mesDiaHora", 'America/Fortaleza'));
}

/**
 * Foto de todos os indicadores de um mes, na loja informada.
 *
 * @return array<string, mixed>
 */
function foto(int $loja, int $ano, int $mes): array
{
    return F::em($loja, function () use ($ano, $mes): array {
        $p = Period::month($ano, $mes);
        $fin = app(FinancialIndicators::class);

        return [
            'counts' => app(OrderIndicators::class)->counts($p),
            'position' => app(OrderIndicators::class)->positionAtEnd($p),
            'customers' => app(ServiceIndicators::class)->customersServed($p),
            'returns' => app(ServiceIndicators::class)->warrantyReturns($p),
            'services' => collect(app(ServiceIndicators::class)->services($p))->keyBy('service')->map(fn ($s) => $s['items'])->all(),
            'pix' => $fin->receiptsByMethod($p)['pix']->cents(),
            'receivable' => $fin->receivableAtEnd($p)->cents(),
            'charged' => $fin->chargedInPeriod($p)->cents(),
            'revenue' => $fin->result($p)->revenue->cents(),
        ];
    });
}

/**
 * Diferenca entre duas fotos, campo a campo (listas por chave).
 *
 * @param  array<string, mixed>  $depois
 * @param  array<string, mixed>  $antes
 * @return array<string, mixed>
 */
function diferenca(array $depois, array $antes): array
{
    $d = [];
    foreach ($depois as $k => $v) {
        $d[$k] = is_array($v) ? diferenca($v, $antes[$k] ?? []) : $v - ($antes[$k] ?? 0);
    }

    return array_filter($d, fn ($v) => $v !== 0 && $v !== []);
}

function aprovarOrcamentoDe(User $admin, ServiceOrder $os): ServiceOrder
{
    $v = Q::enviar($admin, Q::rascunho($admin, $os));
    $versao = Q::versaoDaOs($v);
    F::em(F::LOJA_A, fn () => app(ApproveQuote::class)->handle($admin, $v->id, QuoteDecisionChannel::InPerson, 'Maria', ApprovalPart::Available, $versao));

    return X::recarregar($os);
}

it('cenario de novembro e dezembro: cada indicador conta o evento certo, uma vez, no mes certo', function () {
    $admin = X::admin();
    $nov0 = foto(F::LOJA_A, $this->ano, 11);
    $dez0 = foto(F::LOJA_A, $this->ano, 12);

    quando($this, '11-03 10:00');
    $a = aprovarOrcamentoDe($admin, Q::osEmDiagnostico());                        // A: recebida e aprovada em 03/11
    quando($this, '11-05 10:00');
    $b = Q::osEmDiagnostico();                                         // B: recebida em 05/11
    quando($this, '11-06 10:00');
    X::agir($admin, X::recarregar($b), T::Cancel, motivo: 'Cliente desistiu');
    quando($this, '11-07 10:00');
    $c = Q::osEmDiagnostico();                                         // C: recebida em 07/11, recusada em 08/11
    $vc = Q::enviar($admin, Q::rascunho($admin, $c));
    $versaoC = Q::versaoDaOs($vc);
    quando($this, '11-08 10:00');
    F::em(F::LOJA_A, fn () => app(RefuseQuote::class)->handle($admin, $vc->id, $versaoC));
    quando($this, '11-10 10:00');
    $a = X::agir($admin, X::recarregar($a), T::CompleteService);       // primeira conclusao de A
    quando($this, '11-12 10:00');
    Q::enviar($admin, Q::rascunho($admin, Q::osEmDiagnostico()));      // D: aguardando aprovacao no fim de novembro
    quando($this, '11-15 10:00');
    M::pagar($admin, $a, '300,00');                                    // sinal de A por Pix
    quando($this, '11-20 10:00');
    $a = X::agir($admin, X::recarregar($a), T::BackToRepair, motivo: 'Falhou no teste final');
    quando($this, '12-01 10:00');
    $a = X::agir($admin, X::recarregar($a), T::CompleteService);       // segunda conclusao (nao conta de novo, R-2)
    quando($this, '12-02 10:00');
    $versaoA = X::recarregar($a)->version;
    F::em(F::LOJA_A, fn () => app(DeliverServiceOrder::class)->handle($admin, $a->id, 'Maria', $versaoA));

    expect(diferenca(foto(F::LOJA_A, $this->ano, 11), $nov0))->toBe([
        'counts' => ['received' => 4, 'completed' => 1, 'finished_not_repaired' => 1, 'cancelled' => 1],
        'position' => ['in_progress' => 3, 'awaiting_approval' => 1],
        'customers' => 4,
        'services' => ['troca de tela' => 1, 'bateria' => 1],   // D-48: pecas tambem contam
        'pix' => 30000,
        'revenue' => 30000,
    ])->and(diferenca(foto(F::LOJA_A, $this->ano, 12), $dez0))->toBe([
        'counts' => ['delivered' => 1],
        'position' => ['in_progress' => 2, 'awaiting_approval' => 1],
        'receivable' => 25000,
        'charged' => 55000,
    ]);
});

it('G5-03: os lancamentos da loja B nao aparecem em nenhum indicador da loja A', function () {
    $antesA = foto(F::LOJA_A, $this->ano, 11);
    $antesB = foto(F::LOJA_B, $this->ano, 11);

    quando($this, '11-10 10:00');
    $os = M::entregue(X::admin(F::LOJA_B), F::LOJA_B);
    M::pagar(X::admin(F::LOJA_B), $os, '100,00');

    expect(diferenca(foto(F::LOJA_A, $this->ano, 11), $antesA))->toBe([])
        ->and(diferenca(foto(F::LOJA_B, $this->ano, 11), $antesB))->toMatchArray(['customers' => 1, 'pix' => 10000, 'revenue' => 10000]);
});

it('periodo: mes, ano e intervalo de dias no fuso da loja; intervalo invertido e recusado', function () {
    $nov = Period::month(2026, 11);
    expect($nov->from())->toBe('2026-11-01 03:00:00+00:00')->and($nov->until())->toBe('2026-12-01 03:00:00+00:00')
        ->and(Period::year(2026)->until())->toBe('2027-01-01 03:00:00+00:00')
        ->and(Period::days('2026-11-10', '2026-11-10')->until())->toBe('2026-11-11 03:00:00+00:00')
        ->and(fn () => Period::days('2026-11-10', '2026-11-09'))->toThrow(InvalidArgumentException::class)
        ->and(fn () => Period::days('2026-02-30', '2026-03-01'))->toThrow(InvalidArgumentException::class);
});
