<?php

namespace App\Livewire\ServiceOrders;

use App\Domain\Customers\Actions\CreateCustomer;
use App\Domain\Customers\Actions\FindPossibleDuplicates;
use App\Domain\Customers\Actions\SearchCustomers;
use App\Domain\Customers\Data\CustomerData;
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

    /** D-105: cliente novo aqui mesmo, so com nome e telefone; o resto se completa depois no cadastro. */
    public bool $adding = false;

    public string $name = '';

    public string $phone = '';

    public function mount(): void
    {
        Gate::authorize('create', ServiceOrder::class);
        Gate::authorize('viewAny', Customer::class);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    /** Leva o que ja foi pesquisado: numero vira telefone, texto vira nome. */
    public function startCustomer(): void
    {
        Gate::authorize('create', Customer::class);
        $texto = trim(mb_substr($this->search, 0, 120));
        $numero = preg_match('/^[\d\s()+-]{8,}$/', $texto) === 1;
        $this->resetErrorBag();
        $this->name = $numero ? '' : $texto;
        $this->phone = $numero ? $texto : '';
        $this->adding = true;
    }

    public function createCustomer(CreateCustomer $criar): void
    {
        $cliente = $criar->handle($this->ator(), CustomerData::make($this->name, $this->phone, '', '', ''));
        $this->redirectRoute('ordens.abrir', ['customer' => $cliente->public_id]);
    }

    public function render(SearchCustomers $busca, FindPossibleDuplicates $repetidos): View
    {
        $ator = $this->ator();

        return view('livewire.service-orders.choose-customer', [
            'customers' => $busca->handle($ator, mb_substr($this->search, 0, 120)),
            'canCreate' => Gate::allows('create', Customer::class),
            'duplicates' => $this->adding ? $repetidos->handle($ator, $this->phone) : collect(),
        ]);
    }

    private function ator(): User
    {
        $ator = auth()->user();
        abort_unless($ator instanceof User, 403);

        return $ator;
    }
}
