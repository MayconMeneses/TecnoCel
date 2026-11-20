<?php

namespace App\Domain\Reports;

use App\Support\Money\Money;

/**
 * Evolucao mensal do resultado (D-38): os 12 meses que terminam no mes do fim do periodo (no relatorio anual, janeiro
 * a dezembro). Cada mes vem de FinancialIndicators::result, o mesmo calculo do bloco Financeiro, entao o grafico nao
 * diverge dos numeros da tela. Custos = custos diretos + custos de garantia; nao ha despesas gerais da loja no sistema.
 */
final class MonthlyTrend
{
    public const MESES = 12;

    private const NOMES = ['jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez'];

    public function __construct(private readonly FinancialIndicators $fin) {}

    /** @return list<array{label: string, title: string, revenue: Money, costs: Money, result: Money}> */
    public function build(Period $p): array
    {
        $ultimo = $p->end->subDay()->startOfMonth();
        $pontos = [];
        for ($i = self::MESES - 1; $i >= 0; $i--) {
            $mes = $ultimo->subMonths($i);
            $r = $this->fin->result(Period::month($mes->year, $mes->month));
            $nome = self::NOMES[$mes->month - 1];
            $pontos[] = [
                'label' => $nome,
                'title' => $nome.'/'.$mes->year,
                'revenue' => $r->revenue,
                'costs' => $r->directCost->add($r->warrantyCost),
                'result' => $r->grossResult,
            ];
        }

        return $pontos;
    }

    /** @param  list<array{revenue: Money, costs: Money, result: Money}>  $pontos */
    public static function isEmpty(array $pontos): bool
    {
        foreach ($pontos as $p) {
            if (! $p['revenue']->isZero() || ! $p['costs']->isZero() || ! $p['result']->isZero()) {
                return false;
            }
        }

        return true;
    }
}
