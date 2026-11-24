<?php

namespace App\Domain\Finance\Actions;

use App\Domain\Finance\Models\StoreExpense;
use App\Domain\Finance\Models\StoreRecurringExpense;
use App\Support\Tenancy\StoreContext;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Lanca as despesas fixas do mes de UMA loja (D-51), chamado todo dia pelo agendador. Para cada despesa fixa ativa ja
 * iniciada, se o dia do vencimento deste mes chegou e ainda nao ha lancamento do mes, grava a despesa com a data do
 * vencimento (meio-dia local), o valor atual e quem cadastrou a despesa fixa. O banco aceita um lancamento por despesa
 * fixa e mes: rodar de novo, ou duas vezes ao mesmo tempo, nao duplica. Se a pessoa anulou o lancamento do mes, ele
 * nao volta sozinho.
 */
final class PostRecurringExpenses
{
    /** Quantos meses para tras o lancamento recupera, se o agendador ficou parado. */
    public const MESES_ATRAS = 3;

    public function __construct(private readonly StoreContext $contexto) {}

    /** @return int quantos lancamentos foram feitos */
    public function handle(int $storeId, CarbonImmutable $agora): int
    {
        return $this->contexto->run($storeId, function () use ($agora): int {
            $atual = $agora->setTimezone(StoreRecurringExpense::TIMEZONE)->startOfMonth();
            $feitos = 0;
            $fixas = StoreRecurringExpense::query()->whereNull('ended_at')->where('first_month', '<=', $atual->format('Y-m-d'))->orderBy('id')->get();
            foreach ($fixas as $fixa) {
                // Mes atual e os anteriores que ficaram para tras (agendador parado), ate MESES_ATRAS meses.
                $inicio = $fixa->firstMonth()->max($atual->subMonthsNoOverflow(self::MESES_ATRAS));
                for ($mes = $inicio; $mes->lessThanOrEqualTo($atual); $mes = $mes->addMonthNoOverflow()) {
                    $feitos += $this->lancar($fixa, $mes, $agora) ? 1 : 0;
                }
            }

            return $feitos;
        });
    }

    private function lancar(StoreRecurringExpense $fixa, CarbonImmutable $mes, CarbonImmutable $agora): bool
    {
        $vence = $fixa->dueDateIn($mes);
        $periodo = $mes->format('Y-m-d');
        if ($agora->lessThan($vence->startOfDay()) || StoreExpense::query()->where('recurring_expense_id', $fixa->id)->where('period_month', $periodo)->exists()) {
            return false;
        }
        try {
            DB::transaction(fn () => (new StoreExpense)->forceFill([
                'store_id' => $fixa->store_id,
                'category' => $fixa->category,
                'description' => $fixa->description,
                'amount' => $fixa->amount,
                'spent_at' => $vence,
                'recorded_by_user_id' => $fixa->created_by_user_id,
                'recurring_expense_id' => $fixa->id,
                'period_month' => $periodo,
            ])->save());
        } catch (UniqueConstraintViolationException) {
            return false;   // outro processo lancou o mesmo mes ao mesmo tempo
        }

        return true;
    }
}
