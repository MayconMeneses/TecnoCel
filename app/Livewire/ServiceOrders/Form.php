<?php

namespace App\Livewire\ServiceOrders;

use App\Domain\Customers\Models\Customer;
use App\Domain\Identity\Models\User;
use App\Domain\Printing\QueuePrint;
use App\Domain\ServiceOrders\Actions\ListAssignableTechnicians;
use App\Domain\ServiceOrders\Actions\OpenServiceOrderAtCounter;
use App\Domain\ServiceOrders\Data\IntakeData;
use App\Domain\ServiceOrders\Enums\LockAccessStatus;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\ServiceOrders\UnlockSecretVault;
use App\Livewire\Devices\PicksDevice;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Recebimento do aparelho para o cliente da rota. Nao ha campo de senha, PIN ou padrao (D-06). D-39: os campos opcionais
 * ficam recolhidos e o orcamento (mao de obra e peca com o valor cobrado) pode entrar ja na abertura.
 * D-98: ate 4 fotos do aparelho recebido (IntakePhotos).
 * D-61: tipo, marca, modelo e armazenamento pela mesma escolha da venda e do estoque.
 */
#[Layout('layouts.app')]
#[Title('Abrir ordem de serviço')]
final class Form extends Component
{
    use IntakePhotos;
    use PicksDevice;

    #[Locked]
    public int $customerId;

    /** Chave de idempotencia da criacao (duplo clique); gerada no servidor ao abrir o formulario. */
    #[Locked]
    public string $creationKey = '';

    /** D-105: marca e modelo so aparecem quando a pessoa pede ou quando o aparelho nao esta na lista. */
    public bool $typedDevice = false;

    public string $brand = '';

    public string $model = '';

    public string $imei = '';

    public string $color = '';

    public string $storage = '';

    public string $physicalCondition = '';

    public string $accessories = '';

    public string $lockStatus = 'not_informed';

    /** D-70: senha ou padrao informado pelo cliente; so vai para o cofre (criptografado) e some na entrega. */
    public string $unlockCode = '';

    public string $reportedDefect = '';

    public string $expectedDate = '';

    /** D-77: hora combinada da entrega; com ela, o sistema avisa 60 minutos antes. */
    public string $expectedTime = '';

    public CounterQuoteForm $quote;

    public function mount(Customer $customer): void
    {
        Gate::authorize('create', ServiceOrder::class);
        $c = Customer::query()->findOrFail($customer->id);
        Gate::authorize('view', $c);
        $this->customerId = $c->id;
        $this->creationKey = bin2hex(random_bytes(16));
        $this->quote->approvedByName = $c->name;
    }

    public function save(OpenServiceOrderAtCounter $abrir): void
    {
        $ator = auth()->user();
        abort_unless($ator instanceof User, 403);
        // Os erros do aparelho e do orcamento voltam juntos: no celular a pessoa corrige tudo de uma vez.
        $erros = [];
        $dados = $orcamento = null;
        $this->markInformedWhenCodeGiven();
        try {
            $dados = IntakeData::make($this->brand, $this->model, $this->imei, $this->color, $this->physicalCondition, $this->accessories, $this->lockStatus, $this->reportedDefect, $this->expectedDate, $this->deviceType, $this->storage, $this->expectedTime);
        } catch (ValidationException $e) {
            $erros += $e->errors();
        }
        try {
            $orcamento = $this->quote->toData();
        } catch (ValidationException $e) {
            $erros += $e->errors();
        }
        try {
            UnlockSecretVault::clean($this->unlockCode);
        } catch (ValidationException $e) {
            $erros += $e->errors();
        }
        if ($erros !== [] || $dados === null) {
            throw ValidationException::withMessages($erros);
        }
        $senha = $this->lockStatus === LockAccessStatus::InformedByCustomer->value ? $this->unlockCode : '';
        $os = $abrir->handle($ator, $this->customerId, $dados, $this->creationKey, $orcamento, $senha);
        $this->unlockCode = '';
        session()->flash('status', 'Ordem de serviço '.$os->protocol().' aberta.'.(QueuePrint::orderAlreadyQueued($os) ? ' O cupom do cliente sai na impressora do balcão.' : '').$this->storePhotos($ator, $os));
        $this->redirectRoute('ordens.show', ['order' => $os->public_id]);
    }

    public function typeDevice(): void
    {
        $this->typedDevice = true;
    }

    /** Quem comecou a escrever continua vendo os campos, mesmo se limpar a pesquisa. */
    public function updatedBrand(): void
    {
        $this->typedDevice = true;
    }

    public function updatedModel(): void
    {
        $this->typedDevice = true;
    }

    /** Mudou para "nao informado" ou "desbloqueado": a senha digitada sai da tela na hora. */
    public function updatedLockStatus(): void
    {
        if ($this->lockStatus !== LockAccessStatus::InformedByCustomer->value) {
            $this->unlockCode = '';
        }
    }

    /** D-76: o campo fica sempre na tela; escrever a senha ja marca "cliente informou o desbloqueio". */
    public function updatedUnlockCode(): void
    {
        $this->markInformedWhenCodeGiven();
    }

    private function markInformedWhenCodeGiven(): void
    {
        if (trim($this->unlockCode) !== '') {
            $this->lockStatus = LockAccessStatus::InformedByCustomer->value;
        }
    }

    /** @return array{brand: string, model: string, storage: string, imei: string} */
    protected function deviceFields(): array
    {
        return ['brand' => 'brand', 'model' => 'model', 'storage' => 'storage', 'imei' => 'imei'];
    }

    public function render(ListAssignableTechnicians $tecnicos): View
    {
        $c = Customer::query()->findOrFail($this->customerId);
        Gate::authorize('view', $c);
        $lista = $this->quote->enabled ? $tecnicos->handle() : collect();
        if ($lista->count() === 1) {
            $this->quote->technicianId = (string) $lista->first()?->id;   // D-105: um tecnico so ja vem escolhido
        }

        return view('livewire.service-orders.form', [
            'customer' => $c,
            'lockOptions' => LockAccessStatus::cases(),
            'technicians' => $lista,
            'picker' => $this->devicePicker(),
            'canAddPhotos' => auth()->user() instanceof User && $this->canAddPhotos(auth()->user()),
        ]);
    }
}
