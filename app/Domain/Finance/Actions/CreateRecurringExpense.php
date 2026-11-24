<?php

namespace App\Domain\Finance\Actions;

use App\Domain\AuditTrail\Actions\RecordAuditEntry;
use App\Domain\AuditTrail\Enums\AuditAction;
use App\Domain\Finance\Enums\ExpenseCategory;
use App\Domain\Finance\Models\StoreExpense;
use App\Domain\Finance\Models\StoreRecurringExpense;
use App\Domain\Identity\Models\User;
use App\Support\Money\MoneyParser;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Cadastra uma despesa fixa (D-51), so administrador (expense.record). O primeiro lancamento e no mes atual se o dia do
 * vencimento ainda nao passou, senao no mes seguinte (a despesa deste mes, se ja paga, se lanca a mao). Se o mes do
 * reajuste ja chegou neste ano, o reajuste deste ano conta como feito (o valor acabou de ser informado).
 */
class CreateRecurringExpense
{
    public function __construct(private readonly RecordAuditEntry $auditoria) {}

    public function handle(User $ator, string $category, string $description, string $amount, string $dueDay, string $adjustmentMonth): StoreRecurringExpense
    {
        Gate::forUser($ator)->authorize('create', StoreExpense::class);
        $erros = [];
        $categoria = ExpenseCategory::tryFrom($category);
        if ($categoria === null) {
            $erros['fixedCategory'] = 'Escolha a categoria.';
        }
        $descricao = trim((string) preg_replace('/\s+/u', ' ', $description));
        if (mb_strlen($descricao) < 2 || mb_strlen($descricao) > 200) {
            $erros['fixedDescription'] = 'Descreva a despesa com 2 a 200 caracteres.';
        }
        $valor = MoneyParser::tryParse($amount);
        if ($valor === null || ! $valor->isPositive() || $valor->cents() > RecordStoreExpense::MAX_CENTS) {
            $erros['fixedAmount'] = 'Informe o valor de R$ 0,01 a R$ 1.000.000,00 (ex.: 1.200,00).';
        }
        $dia = ctype_digit(trim($dueDay)) ? (int) $dueDay : 0;
        if ($dia < 1 || $dia > 31) {
            $erros['fixedDueDay'] = 'Informe o dia do vencimento, de 1 a 31.';
        }
        $mesReajuste = ctype_digit(trim($adjustmentMonth)) ? (int) $adjustmentMonth : 0;
        if ($mesReajuste < 1 || $mesReajuste > 12) {
            $erros['fixedAdjustmentMonth'] = 'Escolha o mês do reajuste anual.';
        }
        if ($erros !== [] || $valor === null) {
            throw ValidationException::withMessages($erros);
        }

        return DB::transaction(function () use ($ator, $categoria, $descricao, $valor, $dia, $mesReajuste): StoreRecurringExpense {
            $hoje = CarbonImmutable::now(StoreRecurringExpense::TIMEZONE);
            $vence = $hoje->startOfMonth()->setDay(min($dia, $hoje->daysInMonth));
            $primeiro = $hoje->day <= $vence->day ? $hoje->startOfMonth() : $hoje->startOfMonth()->addMonthNoOverflow();
            $fixa = (new StoreRecurringExpense)->forceFill([
                'store_id' => $ator->store_id,
                'category' => $categoria,
                'description' => $descricao,
                'amount' => $valor,
                'due_day' => $dia,
                'adjustment_month' => $mesReajuste,
                'first_month' => $primeiro->format('Y-m-d'),
                'last_adjusted_year' => $mesReajuste <= $hoje->month ? $hoje->year : null,
                'created_by_user_id' => $ator->id,
            ]);
            $fixa->save();
            $fixa->refresh();
            $this->auditoria->handle($ator, AuditAction::RecurringExpenseCreated, $fixa->id, $fixa->public_id, $descricao, [], $fixa->only(['amount', 'due_day', 'adjustment_month']));

            return $fixa;
        });
    }
}
