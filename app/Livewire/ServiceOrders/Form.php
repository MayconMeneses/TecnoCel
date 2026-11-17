<?php

namespace App\Livewire\ServiceOrders;

use App\Domain\Customers\Models\Customer;
use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Actions\OpenServiceOrder;
use App\Domain\ServiceOrders\Data\IntakeData;
use App\Domain\ServiceOrders\Enums\LockAccessStatus;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Recebimento do aparelho para o cliente da rota. Nao ha campo de senha, PIN ou padrao (D-06). */
#[Layout('layouts.app')]
#[Title('Abrir ordem de serviço')]
final class Form extends Component
{
    #[Locked]
    public int $customerId;

    /** Chave de idempotencia da criacao (duplo clique); gerada no servidor ao abrir o formulario. */
    #[Locked]
    public string $creationKey = '';

    public string $brand = '';

    public string $model = '';

    public string $imei = '';

    public string $color = '';

    public string $physicalCondition = '';

    public string $accessories = '';

    public string $lockStatus = 'not_informed';

    public string $reportedDefect = '';

    public string $expectedDate = '';

    public function mount(Customer $customer): void
    {
        Gate::authorize('create', ServiceOrder::class);
        $c = Customer::query()->findOrFail($customer->id);
        Gate::authorize('view', $c);
        $this->customerId = $c->id;
        $this->creationKey = bin2hex(random_bytes(16));
    }

    public function save(OpenServiceOrder $abrir): void
    {
        $ator = auth()->user();
        abort_unless($ator instanceof User, 403);
        $dados = IntakeData::make($this->brand, $this->model, $this->imei, $this->color, $this->physicalCondition, $this->accessories, $this->lockStatus, $this->reportedDefect, $this->expectedDate);
        $os = $abrir->handle($ator, $this->customerId, $dados, $this->creationKey);
        session()->flash('status', 'Ordem de serviço '.$os->protocol().' aberta.');
        $this->redirectRoute('ordens.show', ['order' => $os->public_id]);
    }

    public function render(): View
    {
        $c = Customer::query()->findOrFail($this->customerId);
        Gate::authorize('view', $c);

        return view('livewire.service-orders.form', [
            'customer' => $c,
            'lockOptions' => LockAccessStatus::cases(),
        ]);
    }
}
