<?php

namespace App\Livewire\Finance;

use App\Domain\Finance\Actions\AdjustRecurringExpense;
use App\Domain\Finance\Actions\CreateRecurringExpense;
use App\Domain\Finance\Actions\EndRecurringExpense;
use App\Domain\Finance\Enums\ExpenseCategory;
use App\Domain\Finance\Models\StoreExpense;
use App\Domain\Finance\Models\StoreRecurringExpense;
use App\Domain\Identity\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

/**
 * Despesas fixas na tela Despesas (D-51): cadastrar, ver o proximo lancamento, avisar o reajuste anual, reajustar
 * (novo valor, percentual ou manter) e encerrar. So administrador; as Actions validam e reautorizam.
 */
final class RecurringExpenses extends Component
{
    public const MESES = ['janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];

    public string $fixedCategory = 'rent';

    public string $fixedDescription = '';

    public string $fixedAmount = '';

    public string $fixedDueDay = '10';

    public string $fixedAdjustmentMonth = '1';

    /** @var array<int, string> */
    public array $newAmount = [];

    /** @var array<int, string> */
    public array $percent = [];

    public string $fixedFeedback = '';

    public function create(CreateRecurringExpense $cadastrar): void
    {
        $this->fixedFeedback = '';
        $this->resetErrorBag();
        $fixa = $cadastrar->handle($this->ator(), $this->fixedCategory, $this->fixedDescription, $this->fixedAmount, $this->fixedDueDay, $this->fixedAdjustmentMonth);
        $this->reset('fixedDescription', 'fixedAmount');
        $this->fixedFeedback = 'Despesa fixa cadastrada. Primeiro lançamento em '.$fixa->dueDateIn($fixa->firstMonth())->format('d/m/Y').'.';
    }

    public function adjust(int $id, AdjustRecurringExpense $reajustar): void
    {
        $this->fixedFeedback = '';
        $this->resetErrorBag();
        $fixa = $reajustar->handle($this->ator(), $id, $this->newAmount[$id] ?? '', $this->percent[$id] ?? '');
        unset($this->newAmount[$id], $this->percent[$id]);
        $this->fixedFeedback = 'Reajuste salvo: '.$fixa->description.' passa a '.$fixa->amount->format().'.';
    }

    public function end(int $id, EndRecurringExpense $encerrar): void
    {
        $this->fixedFeedback = '';
        $fixa = $encerrar->handle($this->ator(), $id);
        $this->fixedFeedback = 'Despesa fixa encerrada: '.$fixa->description.'.';
    }

    public function render(): View
    {
        Gate::authorize('create', StoreExpense::class);
        $agora = CarbonImmutable::now();

        return view('livewire.finance.recurring-expenses', [
            'fixed' => StoreRecurringExpense::query()->whereNull('ended_at')->orderBy('due_day')->orderBy('id')->limit(100)->get(),
            'categories' => ExpenseCategory::cases(),
            'months' => self::MESES,
            'now' => $agora,
        ]);
    }

    private function ator(): User
    {
        $ator = auth()->user();
        abort_unless($ator instanceof User, 403);

        return $ator;
    }
}
