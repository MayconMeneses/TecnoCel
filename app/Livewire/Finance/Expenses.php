<?php

namespace App\Livewire\Finance;

use App\Domain\Finance\Actions\RecordStoreExpense;
use App\Domain\Finance\Actions\VoidStoreEntry;
use App\Domain\Finance\Enums\ExpenseCategory;
use App\Domain\Finance\Models\StoreExpense;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\RecentPasswordRequiredException;
use App\Support\Money\Money;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Despesas gerais da loja (D-42): aluguel, energia, salarios e afins, so administrador. Lanca com o dia escolhido
 * (nunca no futuro) e lista as do mes escolhido; anular pede senha recente e motivo. Os totais vem de SUM(numeric) no banco.
 */
#[Layout('layouts.app')]
#[Title('Despesas')]
final class Expenses extends Component
{
    use PicksMonth;

    private const POR_PAGINA = 50;

    public string $category = '';

    public string $description = '';

    public string $amount = '';

    public string $day = '';

    /** @var array<int, string> motivo da anulacao por id da despesa */
    public array $voidReasons = [];

    public string $feedback = '';

    public function mount(): void
    {
        Gate::authorize('viewAny', StoreExpense::class);
        $this->day = CarbonImmutable::now('America/Fortaleza')->format('Y-m-d');
    }

    public function record(RecordStoreExpense $lancar): void
    {
        $this->feedback = '';
        $this->resetErrorBag();
        $despesa = $lancar->handle($this->ator(), $this->category, $this->description, $this->amount, $this->day);
        $this->reset('description', 'amount');
        $this->feedback = 'Despesa lançada: '.$despesa->amount->format().'.';
    }

    public function void(int $expenseId, VoidStoreEntry $anular): void
    {
        $this->feedback = '';
        $this->resetErrorBag();
        try {
            $anular->handle($this->ator(), StoreExpense::class, $expenseId, $this->voidReasons[$expenseId] ?? '');
        } catch (RecentPasswordRequiredException) {
            session()->put('url.intended', route('despesas.index', ['mes' => $this->mesEscolhido()->format('Y-m')]));
            $this->redirectRoute('password.confirm');

            return;
        }
        unset($this->voidReasons[$expenseId]);
        $this->feedback = 'Despesa anulada.';
    }

    public function render(): View
    {
        Gate::authorize('viewAny', StoreExpense::class);
        $inicio = $this->mesEscolhido();
        $doMes = fn () => StoreExpense::query()->where('spent_at', '>=', $inicio->utc())->where('spent_at', '<', $inicio->addMonth()->utc());
        $soma = (clone $doMes())->whereNull('voided_at')->sum('amount');

        return view('livewire.finance.expenses', [
            'expenses' => $doMes()->orderByDesc('spent_at')->orderByDesc('id')->paginate(self::POR_PAGINA, ['*'], 'pagina', $this->paginaEscolhida()),
            'total' => Money::fromDecimalString(is_string($soma) ? $soma : '0.00'),
            'month' => $inicio,
            'categories' => ExpenseCategory::cases(),
        ]);
    }

    private function ator(): User
    {
        $ator = auth()->user();
        abort_unless($ator instanceof User, 403);

        return $ator;
    }
}
