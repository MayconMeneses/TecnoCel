<?php

namespace App\Livewire\Customers;

use App\Domain\Customers\Actions\CreateCustomer;
use App\Domain\Customers\Actions\FindPossibleDuplicates;
use App\Domain\Customers\Actions\UpdateCustomer;
use App\Domain\Customers\Data\CustomerData;
use App\Domain\Customers\Models\Customer;
use App\Domain\Identity\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Criar (sem id) ou editar (com id) um cliente. CPF nao faz parte do cadastro; endereco e opcional (D-73). */
#[Layout('layouts.app')]
#[Title('Cliente')]
final class Form extends Component
{
    #[Locked]
    public ?int $customerId = null;

    public string $name = '';

    public string $phone = '';

    public string $whatsapp = '';

    public string $notes = '';

    public string $address = '';

    public function mount(?Customer $customer = null): void
    {
        if ($customer === null) {
            Gate::authorize('create', Customer::class);

            return;
        }
        $c = Customer::query()->findOrFail($customer->id);
        Gate::authorize('update', $c);
        $this->customerId = $c->id;
        $this->name = $c->name;
        $this->phone = $c->phone;
        $this->whatsapp = $c->whatsapp_phone ?? '';
        $this->notes = $c->notes ?? '';
        $this->address = $c->address ?? '';
    }

    public function save(CreateCustomer $create, UpdateCustomer $update): void
    {
        $ator = $this->actor();
        $dados = CustomerData::make($this->name, $this->phone, $this->whatsapp, $this->notes, $this->address);
        if ($this->customerId === null) {
            $c = $create->handle($ator, $dados);
            $mensagem = 'Cliente cadastrado.';
        } else {
            $c = $update->handle($ator, $this->customerId, $dados);
            $mensagem = 'Cliente atualizado.';
        }
        session()->flash('status', $mensagem);
        $this->redirectRoute('clientes.show', ['customer' => $c->public_id]);
    }

    public function render(FindPossibleDuplicates $duplicados): View
    {
        return view('livewire.customers.form', [
            'editing' => $this->customerId !== null,
            'duplicates' => $duplicados->handle($this->actor(), $this->phone, $this->customerId),
        ]);
    }

    private function actor(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
