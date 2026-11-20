<?php

namespace App\Support\Ui;

use App\Support\Money\Money;

/**
 * Geometria dos graficos do relatorio (D-38), desenhados em SVG pelo servidor: sem biblioteca, sem script e sem estilo
 * inline (CSP). So contas inteiras sobre centavos (sem float, AGENTS secao 8). Os valores exatos ficam na tabela.
 */
final class ReportCharts
{
    public const LARGURA = 720;

    public const ALTURA = 250;

    private const TOPO = 14;

    private const BASE = 214;

    /**
     * Barras horizontais do periodo, proporcionais ao maior valor absoluto (escala comeca em zero).
     *
     * @param  array<string, Money>  $valores
     * @return array<string, array{width: int, negative: bool}>
     */
    public static function bars(array $valores, int $largura): array
    {
        $maior = 0;
        foreach ($valores as $v) {
            $maior = max($maior, $v->abs()->cents());
        }
        $out = [];
        foreach ($valores as $chave => $v) {
            $out[$chave] = [
                'width' => $maior === 0 ? 0 : max($v->isZero() ? 0 : 2, intdiv($v->abs()->cents() * $largura, $maior)),
                'negative' => $v->isNegative(),
            ];
        }

        return $out;
    }

    /**
     * Colunas de faturamento e custos por mes e a linha do resultado bruto, com a linha do zero.
     *
     * @param  list<array{label: string, title: string, revenue: Money, costs: Money, result: Money}>  $pontos
     * @return array{zero: int, groups: list<array{x: int, cx: int, label: string, title: string, revenue: array{y: int, h: int}, costs: array{y: int, h: int}, result: int}>, line: string}
     */
    public static function months(array $pontos): array
    {
        $max = 0;
        $min = 0;
        foreach ($pontos as $p) {
            $max = max($max, $p['revenue']->cents(), $p['costs']->cents(), $p['result']->cents());
            $min = min($min, $p['result']->cents());
        }
        $faixa = max(1, $max - $min);
        $y = fn (int $c): int => self::TOPO + intdiv(($max - $c) * (self::BASE - self::TOPO), $faixa);
        $zero = $y(0);
        $coluna = fn (int $c): array => ['y' => min($y($c), $zero), 'h' => max($c > 0 ? 1 : 0, abs($zero - $y($c)))];

        $passo = intdiv(self::LARGURA, max(1, count($pontos)));
        $grupos = [];
        $linha = [];
        foreach ($pontos as $i => $p) {
            $x = $i * $passo;
            $cx = $x + intdiv($passo, 2);
            $grupos[] = [
                'x' => $x, 'cx' => $cx, 'label' => $p['label'], 'title' => $p['title'],
                'revenue' => $coluna($p['revenue']->cents()), 'costs' => $coluna($p['costs']->cents()), 'result' => $y($p['result']->cents()),
            ];
            $linha[] = $cx.','.$y($p['result']->cents());
        }

        return ['zero' => $zero, 'groups' => $grupos, 'line' => implode(' ', $linha)];
    }
}
