<?php

namespace App\Livewire\ServiceOrders;

use App\Domain\Customers\Actions\SearchCustomers;
use App\Domain\Customers\Models\Customer;
use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

/** Primeiro passo de "Abrir ordem de serviço": escolher o cliente (busca na lista de clientes da loja). */
#[Layout('layouts.app')]
#[Title('Abrir ordem de serviço')]
final class ChooseCustomer extends Component
{
    use WithPagination;

    public string $search = '';

    public function mount(): void
    {
        Gate::authorize('create', ServiceOrder::class);
        Gate::authorize('viewAny', Customer::class);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function render(SearchCustomers $busca): View
    {
        $ator = auth()->user();
        abort_unless($ator instanceof User, 403);

        return view('livewire.service-orders.choose-customer', [
            'customers' => $busca->handle($ator, mb_substr($this->search, 0, 120)),
        ]);
    }
}
