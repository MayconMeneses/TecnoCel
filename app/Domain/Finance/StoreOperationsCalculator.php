<?php

namespace App\Domain\Finance;

use App\Domain\Credit\Models\CustomerDebtReceipt;
use App\Domain\Finance\Data\PeriodResult;
use App\Domain\Finance\Data\StoreOperations;
use App\Domain\Finance\Models\StoreExpense;
use App\Domain\Finance\Models\StoreSale;
use App\Support\Money\Money;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Vendas avulsas e despesas da loja do contexto num periodo [inicio, fim) (D-42). Mesma regra do livro de custos
 * (FINANCIAL_RULES secao 4, leitura de T-11): o lancamento conta na sua data e a anulacao sai no periodo da anulacao,
 * entao mes fechado nao muda. Somas por SUM(numeric) no banco, sem SQL cru.
 */
final class StoreOperationsCalculator
{
    public static function between(CarbonImmutable $inicio, CarbonImmutable $fim, PeriodResult $os): StoreOperations
    {
        $de = $inicio->utc()->format('Y-m-d H:i:sP');
        $ate = $fim->utc()->format('Y-m-d H:i:sP');
        $noPeriodo = fn (Builder $q, string $coluna): Builder => $q->where($coluna, '>=', $de)->where($coluna, '<', $ate);
        $liquido = fn (string $modelo, string $data, string $coluna): Money => self::soma($noPeriodo($modelo::query(), $data), $coluna)
            ->subtract(self::soma($noPeriodo($modelo::query()->whereNotNull('voided_at'), 'voided_at'), $coluna));

        return StoreOperations::from(
            $os,
            // D-72: so o pago na hora; a parte fiada entra quando for recebida (D-04).
            $liquido(StoreSale::class, 'sold_at', 'amount')->subtract($liquido(StoreSale::class, 'sold_at', 'credit_amount')),
            $liquido(StoreSale::class, 'sold_at', 'cost_amount'),
            $liquido(StoreExpense::class, 'spent_at', 'amount'),
            // D-78: o estorno sai na data dele, pelo valor do recebimento.
            self::soma($noPeriodo(CustomerDebtReceipt::query(), 'occurred_at'), 'amount')
                ->subtract(self::soma(CustomerDebtReceipt::query()->whereHas('reversal', fn (Builder $q) => $noPeriodo($q, 'created_at')), 'amount')),
        );
    }

    /** @param  Builder<covariant \Illuminate\Database\Eloquent\Model>  $q */
    private static function soma(Builder $q, string $coluna): Money
    {
        $valor = $q->sum($coluna);

        return Money::fromDecimalString(is_string($valor) ? $valor : '0.00');
    }
}
