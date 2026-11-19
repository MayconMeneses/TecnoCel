<?php

use App\Domain\Reports\OrderIndicators;
use App\Domain\Reports\Period;
use Tests\Support\AuthFixture as A;
use Tests\Support\QuoteFixture as Q;
use Tests\Support\ReportFixture as RF;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;

// G5-04 (REPORTS_CATALOG regra 1, EX-08, T-11): virada de mes, de ano e de fuso. Um aparelho recebido as 23:30 em
// Fortaleza ja e o dia seguinte em UTC, mas conta no dia, mes e ano locais. Comparacao pela variacao (EV-FIX-05).
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
    $this->ano = random_int(2200, 2900);
});

afterEach(fn () => $this->travelBack());

/**
 * Aparelhos recebidos em cada periodo, na loja A.
 *
 * @param  array<string, Period>  $periodos
 * @param  array<string, int>  $antes  contagem anterior, para devolver a variacao
 * @return array<string, int>
 */
function recebidosEm(array $periodos, array $antes = []): array
{
    $agora = F::em(F::LOJA_A, fn () => array_map(fn (Period $p) => app(OrderIndicators::class)->counts($p)['received'], $periodos));
    foreach ($agora as $k => $n) {
        $agora[$k] = $n - ($antes[$k] ?? 0);
    }

    return $agora;
}

it('G5-04: 23:30 do ultimo dia do mes conta no mes local, nao no seguinte', function () {
    $y = $this->ano;
    $periodos = ['nov' => Period::month($y, 11), 'dez' => Period::month($y, 12), 'dia30' => Period::days("$y-11-30", "$y-11-30"), 'dia01' => Period::days("$y-12-01", "$y-12-01")];
    $antes = recebidosEm($periodos);

    $this->travelTo(RF::local("$y-11-30 23:30"));
    Q::osEmDiagnostico();

    expect(recebidosEm($periodos, $antes))->toBe(['nov' => 1, 'dez' => 0, 'dia30' => 1, 'dia01' => 0]);
});

it('G5-04: 23:30 de 31 de dezembro conta no ano e no mes locais; 00:30 de 1o de janeiro conta no ano seguinte', function () {
    $y = $this->ano;
    $z = $y + 1;
    $periodos = ['ano' => Period::year($y), 'dez' => Period::month($y, 12), 'proximo' => Period::year($z), 'jan' => Period::month($z, 1)];
    $antes = recebidosEm($periodos);

    $this->travelTo(RF::local("$y-12-31 23:30"));
    Q::osEmDiagnostico();
    expect(recebidosEm($periodos, $antes))->toBe(['ano' => 1, 'dez' => 1, 'proximo' => 0, 'jan' => 0]);

    $this->travelTo(RF::local("$z-01-01 00:30"));
    Q::osEmDiagnostico();
    expect(recebidosEm($periodos, $antes))->toBe(['ano' => 1, 'dez' => 1, 'proximo' => 1, 'jan' => 1]);
});

it('G5-04: o intervalo de um dia vai da meia-noite as 23:59:59 locais', function () {
    $p = Period::days('2026-11-10', '2026-11-10');
    expect($p->from())->toBe('2026-11-10 03:00:00+00:00')->and($p->until())->toBe('2026-11-11 03:00:00+00:00')
        ->and(fn () => Period::days('', '2026-11-10'))->toThrow(InvalidArgumentException::class)
        ->and(fn () => Period::days('10/11/2026', '2026-11-10'))->toThrow(InvalidArgumentException::class);
});
