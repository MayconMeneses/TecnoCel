<?php

namespace App\Livewire\Warranty;

use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\Warranty\Actions\SearchWarranties;
use App\Domain\Warranty\WarrantyTermCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Aba Garantias (D-66): lista das OS entregues com garantia, com a pesquisa por protocolo, cliente ou aparelho, a
 * situacao (vigente, vencida ou prazo a definir) e os links da OS e do termo. So interface: a busca e a regra de
 * visibilidade estao em SearchWarranties; o prazo, em WarrantyTermCalculator.
 */
#[Layout('layouts.app')]
#[Title('Garantias')]
final class Index extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function render(SearchWarranties $busca): View
    {
        $ator = auth()->user();
        abort_unless($ator instanceof User, 403);
        $ordens = $busca->handle($ator, $this->search);
        $hoje = CarbonImmutable::now(WarrantyTermCalculator::TIMEZONE)->startOfDay();
        $linhas = collect($ordens->items())->map(function (ServiceOrder $os) use ($hoje): array {
            $termo = WarrantyTermCalculator::for($os);
            $fim = $termo->contractualEndsOn ?? $termo?->legalEndsOn;

            return [
                'order' => $os,
                'deliveredAt' => $termo?->deliveredAt,
                'endsOn' => $fim,
                'situacao' => $fim === null ? 'a_definir' : ($fim->lt($hoje) ? 'vencida' : 'vigente'),
            ];
        })->all();

        return view('livewire.warranty.index', [
            'orders' => $ordens,
            'rows' => $linhas,
            'canDownloadTerm' => $ator->hasPermission(Permission::ServiceOrderViewValues),
        ]);
    }
}
