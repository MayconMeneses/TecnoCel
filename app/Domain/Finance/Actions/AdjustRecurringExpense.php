<?php

namespace App\Domain\Finance\Actions;

use App\Domain\AuditTrail\Actions\RecordAuditEntry;
use App\Domain\AuditTrail\Enums\AuditAction;
use App\Domain\Finance\Models\StoreExpense;
use App\Domain\Finance\Models\StoreRecurringExpense;
use App\Domain\Identity\Models\User;
use App\Support\Money\Money;
use App\Support\Money\MoneyParser;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Reajuste anual da despesa fixa (D-51): novo valor ou percentual (ex.: 4,5), ou "manter" o valor (confirma o reajuste
 * do ano sem mudar). Vale para os proximos lancamentos; os ja lancados nao mudam. O antes e o depois ficam na auditoria.
 */
class AdjustRecurringExpense
{
    public function __construct(private readonly RecordAuditEntry $auditoria) {}

    public function handle(User $ator, int $id, string $newAmount, string $percent): StoreRecurringExpense
    {
        Gate::forUser($ator)->authorize('create', StoreExpense::class);

        return DB::transaction(function () use ($ator, $id, $newAmount, $percent): StoreRecurringExpense {
            $fixa = StoreRecurringExpense::query()->lockForUpdate()->findOrFail($id);
            if ($fixa->ended_at !== null) {
                throw ValidationException::withMessages(['adjust' => 'Esta despesa fixa está encerrada.']);
            }
            $antes = $fixa->only(['amount', 'due_day', 'adjustment_month']);
            $fixa->forceFill(['amount' => $this->novoValor($fixa->amount, $newAmount, $percent), 'last_adjusted_year' => CarbonImmutable::now(StoreRecurringExpense::TIMEZONE)->year])->save();
            $this->auditoria->handle($ator, AuditAction::RecurringExpenseAdjusted, $fixa->id, $fixa->public_id, $fixa->description, $antes, $fixa->only(['amount', 'due_day', 'adjustment_month']));

            return $fixa->refresh();
        });
    }

    private function novoValor(Money $atual, string $newAmount, string $percent): Money
    {
        if (trim($newAmount) !== '') {
            $valor = MoneyParser::tryParse($newAmount);
            if ($valor === null || ! $valor->isPositive() || $valor->cents() > RecordStoreExpense::MAX_CENTS) {
                throw ValidationException::withMessages(['adjust' => 'Informe o novo valor de R$ 0,01 a R$ 1.000.000,00.']);
            }

            return $valor;
        }
        $limpo = str_replace([' ', '%'], '', trim($percent));
        if ($limpo === '') {
            return $atual;   // manter o valor
        }
        if (preg_match('/^-?\d{1,3}(,\d{1,2})?$/', $limpo) !== 1) {
            throw ValidationException::withMessages(['adjust' => 'Informe o percentual com até duas casas (ex.: 4,5) ou o novo valor.']);
        }
        [$inteiro, $fracao] = array_pad(explode(',', ltrim($limpo, '-')), 2, '0');
        $pontos = (int) $inteiro * 100 + (int) str_pad($fracao, 2, '0');
        $pontos = str_starts_with($limpo, '-') ? -$pontos : $pontos;
        $novo = $atual->add($atual->percentage($pontos));
        if (! $novo->isPositive() || $novo->cents() > RecordStoreExpense::MAX_CENTS) {
            throw ValidationException::withMessages(['adjust' => 'O reajuste deixa o valor fora de R$ 0,01 a R$ 1.000.000,00.']);
        }

        return $novo;
    }
}
