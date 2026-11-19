<?php

namespace App\Domain\Finance;

use App\Domain\Finance\Data\PeriodResult;
use App\Domain\Finance\Enums\PaymentType;
use App\Domain\Finance\Models\Payment;
use App\Domain\Finance\Models\ServiceOrderCost;
use App\Support\Money\Money;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Faturamento, custos e resultado bruto de um periodo da loja do contexto (lote 3.3, FIN-D01, FIN-D12). O periodo e
 * dado em dias do fuso da loja (America/Fortaleza na v1, T-11) e vira intervalo UTC [inicio, fim). Cada lancamento
 * conta no periodo da sua data; o estorno conta na data dele; o custo anulado sai no periodo da anulacao (formula 7,
 * leitura de T-11). Somas por SUM(numeric) no banco, sem SQL cru. Custo de garantia = 0 ate o lote 3.5.
 */
final class PeriodResultCalculator
{
    public const TIMEZONE = 'America/Fortaleza';

    public static function month(int $ano, int $mes): PeriodResult
    {
        $inicio = CarbonImmutable::create($ano, $mes, 1, 0, 0, 0, self::TIMEZONE);

        return self::between($inicio, $inicio->addMonth());
    }

    /** Intervalo [inicio, fim) em instantes locais da loja. */
    public static function between(CarbonImmutable $inicio, CarbonImmutable $fim): PeriodResult
    {
        // Com o deslocamento explicito, o banco nao depende do TimeZone da sessao para entender o instante.
        $de = $inicio->utc()->format('Y-m-d H:i:sP');
        $ate = $fim->utc()->format('Y-m-d H:i:sP');
        $noPeriodo = fn (Builder $q, string $coluna): Builder => $q->where($coluna, '>=', $de)->where($coluna, '<', $ate);

        $pagos = self::soma($noPeriodo(Payment::query()->where('type', PaymentType::Payment), 'occurred_at'));
        $estornos = self::soma($noPeriodo(Payment::query()->where('type', PaymentType::Refund), 'occurred_at'));
        $lancados = self::soma($noPeriodo(ServiceOrderCost::query(), 'incurred_at'));
        $anulados = self::soma($noPeriodo(ServiceOrderCost::query()->whereNotNull('voided_at'), 'voided_at'));

        $faturamento = $pagos->subtract($estornos);
        $custos = $lancados->subtract($anulados);
        $garantia = Money::zero();

        return new PeriodResult($pagos, $estornos, $faturamento, $custos, $garantia, $faturamento->subtract($custos)->subtract($garantia));
    }

    /** @param  Builder<covariant \Illuminate\Database\Eloquent\Model>  $q */
    private static function soma(Builder $q): Money
    {
        $valor = $q->sum('amount');

        return Money::fromDecimalString(is_string($valor) ? $valor : '0.00');
    }
}
