<?php

namespace App\Livewire\ServiceOrders;

use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Actions\SearchServiceOrders;
use App\Domain\ServiceOrders\Enums\ServiceOrderStatus;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Ordens de serviço')]
final class Index extends Component
{
    use WithPagination;

    public string $search = '';

    // Filtros no endereco (D-35): o painel leva direto para uma etapa (?status=...) ou para a fila (?assignment=none).
    #[Url(except: '')]
    public string $status = '';

    #[Url(except: '')]
    public string $assignment = '';

    public function mount(): void
    {
        Gate::authorize('viewAny', ServiceOrder::class);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function updatedAssignment(): void
    {
        $this->resetPage();
    }

    public function render(SearchServiceOrders $busca): View
    {
        $ator = auth()->user();
        abort_unless($ator instanceof User, 403);

        $podeAtribuir = $ator->hasPermission(Permission::ServiceOrderAssign);

        return view('livewire.service-orders.index', [
            'orders' => $busca->handle($ator, mb_substr($this->search, 0, 120), $this->status === '' ? null : $this->status, semTecnico: $podeAtribuir && $this->assignment === 'none'),
            'statuses' => ServiceOrderStatus::cases(),
            'canCreate' => $ator->hasPermission(Permission::ServiceOrderCreate),
            'canAssign' => $podeAtribuir,
        ]);
    }
}
