<?php

namespace App\Domain\Reports;

use App\Support\Money\Money;

/**
 * Evolucao mensal do resultado (D-38): os 12 meses que terminam no mes do fim do periodo (no relatorio anual, janeiro
 * a dezembro). Cada mes vem de FinancialIndicators (result e operations), o mesmo calculo dos blocos da tela, entao o
 * grafico nao diverge dos numeros. D-42: receita = faturamento das OS + vendas; gastos = custos das OS (diretos e de
 * garantia) + custo das vendas + despesas da loja; resultado = lucro liquido.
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
            $periodo = Period::month($mes->year, $mes->month);
            $r = $this->fin->result($periodo);
            $op = $this->fin->operations($periodo, $r);
            $nome = self::NOMES[$mes->month - 1];
            $pontos[] = [
                'label' => $nome,
                'title' => $nome.'/'.$mes->year,
                'revenue' => $op->totalRevenue,
                'costs' => $op->totalCosts($r),
                'result' => $op->netResult,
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
