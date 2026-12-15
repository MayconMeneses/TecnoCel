<?php

namespace App\Livewire\Finance;

use App\Domain\Finance\Actions\VoidStoreEntry;
use App\Domain\Finance\Models\StoreSale;
use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\RecentPasswordRequiredException;
use App\Support\Money\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Vendas no balcao (D-42, D-50, D-74): toda venda passa pelo carrinho (Cart), com um ou varios itens e um pagamento
 * so. Aqui ficam as vendas do mes escolhido e a anulacao (sale.void e senha recente). Os totais vem de SUM(numeric) no banco.
 */
#[Layout('layouts.app')]
#[Title('Vendas')]
final class Sales extends Component
{
    use PicksMonth;

    private const POR_PAGINA = 50;

    /** @var array<int, string> motivo da anulacao por id da venda */
    public array $voidReasons = [];

    public string $feedback = '';

    public function mount(): void
    {
        Gate::authorize('viewAny', StoreSale::class);
    }

    /** O carrinho fechou uma venda: atualiza a lista e o total do mes. */
    #[On('venda-registrada')]
    public function vendaDoCarrinho(): void
    {
        $this->mes = '';
        $this->mes = $this->mesEscolhido()->format('Y-m');
        $this->pagina = 1;
        $this->feedback = '';
    }

    public function void(int $saleId, VoidStoreEntry $anular): void
    {
        $this->feedback = '';
        $this->resetErrorBag();
        try {
            $anular->handle($this->ator(), StoreSale::class, $saleId, $this->voidReasons[$saleId] ?? '');
        } catch (RecentPasswordRequiredException) {
            session()->put('url.intended', route('vendas.index', ['mes' => $this->mesEscolhido()->format('Y-m')]));
            $this->redirectRoute('password.confirm');

            return;
        }
        unset($this->voidReasons[$saleId]);
        $this->feedback = 'Venda anulada.';
    }

    public function render(): View
    {
        Gate::authorize('viewAny', StoreSale::class);
        $inicio = $this->mesEscolhido();
        $doMes = fn () => StoreSale::query()->where('sold_at', '>=', $inicio->utc())->where('sold_at', '<', $inicio->addMonth()->utc());
        $soma = (clone $doMes())->whereNull('voided_at')->sum('amount');

        return view('livewire.finance.sales', [
            'sales' => $doMes()->with('checkout')->orderByDesc('sold_at')->orderByDesc('id')->paginate(self::POR_PAGINA, ['*'], 'pagina', $this->paginaEscolhida()),
            'total' => Money::fromDecimalString(is_string($soma) ? $soma : '0.00'),
            'month' => $inicio,
            'canVoid' => $this->ator()->hasPermission(Permission::SaleVoid),
            'showFee' => $this->ator()->hasPermission(Permission::ReportView),
        ]);
    }

    private function ator(): User
    {
        $ator = auth()->user();
        abort_unless($ator instanceof User, 403);

        return $ator;
    }
}
