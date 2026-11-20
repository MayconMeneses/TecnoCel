<?php

namespace App\Livewire\Finance;

use App\Domain\Finance\Actions\RecordStoreSale;
use App\Domain\Finance\Actions\VoidStoreEntry;
use App\Domain\Finance\Enums\PaymentMethod;
use App\Domain\Finance\Enums\SaleKind;
use App\Domain\Finance\Models\StoreSale;
use App\Domain\Identity\Enums\Permission;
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
 * Vendas avulsas de pecas e acessorios no balcao (D-42), sem estoque e sem nota fiscal. Lanca e lista as vendas do mes;
 * anular so com sale.void e senha recente. A tela valida pela Action; os totais vem de SUM(numeric) no banco.
 */
#[Layout('layouts.app')]
#[Title('Vendas')]
final class Sales extends Component
{
    public string $kind = 'accessory';

    public string $description = '';

    public string $quantity = '1';

    public string $unitPrice = '';

    public string $unitCost = '';

    public string $method = 'pix';

    /** @var array<int, string> motivo da anulacao por id da venda */
    public array $voidReasons = [];

    public string $feedback = '';

    public function mount(): void
    {
        Gate::authorize('viewAny', StoreSale::class);
    }

    public function record(RecordStoreSale $lancar): void
    {
        $this->feedback = '';
        $this->resetErrorBag();
        $venda = $lancar->handle($this->ator(), $this->kind, $this->description, $this->quantity, $this->unitPrice, $this->unitCost, $this->method);
        $this->reset('description', 'unitPrice', 'unitCost');
        $this->quantity = '1';
        $this->feedback = 'Venda registrada: '.$venda->amount->format().'.';
    }

    public function void(int $saleId, VoidStoreEntry $anular): void
    {
        $this->feedback = '';
        $this->resetErrorBag();
        try {
            $anular->handle($this->ator(), StoreSale::class, $saleId, $this->voidReasons[$saleId] ?? '');
        } catch (RecentPasswordRequiredException) {
            session()->put('url.intended', route('vendas.index'));
            $this->redirectRoute('password.confirm');

            return;
        }
        unset($this->voidReasons[$saleId]);
        $this->feedback = 'Venda anulada.';
    }

    public function render(): View
    {
        Gate::authorize('viewAny', StoreSale::class);
        $inicio = CarbonImmutable::now('America/Fortaleza')->startOfMonth();
        $doMes = fn () => StoreSale::query()->where('sold_at', '>=', $inicio->utc())->where('sold_at', '<', $inicio->addMonth()->utc());
        $soma = (clone $doMes())->whereNull('voided_at')->sum('amount');

        return view('livewire.finance.sales', [
            'sales' => $doMes()->orderByDesc('sold_at')->orderByDesc('id')->limit(200)->get(),
            'total' => Money::fromDecimalString(is_string($soma) ? $soma : '0.00'),
            'month' => $inicio,
            'kinds' => SaleKind::cases(),
            'methods' => PaymentMethod::cases(),
            'canVoid' => $this->ator()->hasPermission(Permission::SaleVoid),
        ]);
    }

    private function ator(): User
    {
        $ator = auth()->user();
        abort_unless($ator instanceof User, 403);

        return $ator;
    }
}
