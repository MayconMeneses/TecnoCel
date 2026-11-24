<?php

namespace App\Livewire\Customers;

use App\Domain\Customers\Actions\FindPossibleDuplicates;
use App\Domain\Customers\Models\Customer;
use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Actions\SearchServiceOrders;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Cliente')]
final class Show extends Component
{
    #[Locked]
    public int $customerId;

    public function mount(Customer $customer): void
    {
        $c = Customer::query()->findOrFail($customer->id);
        Gate::authorize('view', $c);
        $this->customerId = $c->id;
    }

    public function render(FindPossibleDuplicates $duplicados, SearchServiceOrders $ordens): View
    {
        $ator = auth()->user();
        abort_unless($ator instanceof User, 403);
        $c = Customer::query()->findOrFail($this->customerId);
        Gate::authorize('view', $c);
        $podeVerOrdens = $ator->can('viewAny', ServiceOrder::class);

        return view('livewire.customers.show', [
            'customer' => $c,
            'duplicates' => $duplicados->handle($ator, $c->phone, $c->id),
            'canManage' => $c->anonymized_at === null && $ator->hasPermission(Permission::CustomersManage),
            'canDelete' => $c->anonymized_at === null && $ator->hasPermission(Permission::CustomersDelete),
            'canSeeOrders' => $podeVerOrdens,
            'canOpenOrder' => $c->anonymized_at === null && $ator->can('create', ServiceOrder::class),
            'orders' => $podeVerOrdens ? $ordens->handle($ator, customerId: $c->id, porPagina: 10) : null,
        ]);
    }
}
