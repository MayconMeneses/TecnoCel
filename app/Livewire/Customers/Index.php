<?php

namespace App\Livewire\Customers;

use App\Domain\Customers\Actions\SearchCustomers;
use App\Domain\Customers\Models\Customer;
use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Clientes')]
final class Index extends Component
{
    use WithPagination;

    public string $search = '';

    public function mount(): void
    {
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

        return view('livewire.customers.index', [
            'customers' => $busca->handle($ator, mb_substr($this->search, 0, 120)),
            'canManage' => $ator->hasPermission(Permission::CustomersManage),
        ]);
    }
}
