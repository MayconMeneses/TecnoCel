<?php

namespace App\Livewire\ServiceOrders;

use App\Domain\Credit\CreditSplit;
use App\Domain\Finance\Enums\PaymentMethod;
use App\Domain\Finance\Models\Payment;
use App\Domain\Finance\OrderBalanceCalculator;
use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Actions\ReceiveAndDeliver;
use App\Domain\ServiceOrders\AvailableTransitions;
use App\Domain\ServiceOrders\Data\DeliveryPayment;
use App\Domain\ServiceOrders\Delivery\ChargedBaseAmount;
use App\Domain\ServiceOrders\Enums\ServiceOrderStatus;
use App\Domain\ServiceOrders\Enums\ServiceOrderTransition;
use App\Domain\ServiceOrders\Exceptions\StaleServiceOrderException;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Livewire\Finance\TakesPayment;
use App\Support\Money\Money;
use App\Support\Money\MoneyParser;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Entrega da OS (lote 2.8): o balcao informa quem retirou; o valor cobrado e mostrado, calculado no servidor, e nao
 * existe como campo editavel. D-105: o que falta receber entra no mesmo quadro, com escolha explicita entre receber
 * agora e entregar sem receber. Depois da entrega o bloco mostra quem retirou, quem entregou, data e hora e o valor.
 */
final class Delivery extends Component
{
    use TakesPayment;

    #[Locked]
    public int $orderId;

    #[Locked]
    public int $loadedVersion = 0;

    #[Locked]
    public string $requestKey = '';

    /** Chave do pagamento, separada da chave da entrega. */
    #[Locked]
    public string $paymentKey = '';

    public string $deliveredToName = '';

    /** now = recebe e entrega; later = entrega com o saldo pendente. */
    public string $receive = 'now';

    public string $method = '';

    public string $amount = '';

    /** D-72: deixar o saldo no fiado, com a data combinada (opcional). */
    public bool $credit = false;

    public string $creditDueOn = '';

    public function mount(int $orderId): void
    {
        $this->orderId = $orderId;
        $this->loadedVersion = $this->ordem()->version;
        $this->requestKey = bin2hex(random_bytes(16));
        $this->paymentKey = bin2hex(random_bytes(16));
        if ($this->podeEntregar($this->ordem())) {
            $this->deliveredToName = $this->ordem()->customer->name;
        }
        $this->refreshAmount();
    }

    /** Escolhida a forma, o aviso de que ela faltava some na hora. */
    public function updatedMethod(): void
    {
        $this->resetErrorBag('method');
    }

    /** O bloco de pagamentos registrou algo: o valor sugerido aqui acompanha o saldo novo. */
    #[On('payment-changed')]
    public function refreshAmount(): void
    {
        $os = $this->ordem();
        $this->amount = $this->podeReceber($os) ? $this->amountDue(OrderBalanceCalculator::for($os)) : '';
    }

    public function deliver(ReceiveAndDeliver $entregar): void
    {
        $this->resetErrorBag();
        $atual = $this->ordem();
        // Valor preenchido ou saldo a receber: passa pelo registro do pagamento, que recusa forma ou valor em branco.
        $pagamento = $this->receive !== 'later' && ($this->amount !== '' || $this->podeReceber($atual))
            ? new DeliveryPayment($this->method, $this->amount, $this->paymentKey, $this->paymentChoice()) : null;
        if ($this->credit) {
            CreditSplit::dueDate($this->creditDueOn);   // confere a data antes de entregar
        }
        try {
            $os = $entregar->handle($this->ator(), $this->orderId, $this->deliveredToName, $this->loadedVersion, $this->requestKey, $pagamento, $this->credit ? $this->creditDueOn : null);
        } catch (StaleServiceOrderException) {
            $this->addError('os', 'A ordem foi alterada por outra pessoa. Recarregue a página e confira o estado atual antes de continuar.');

            return;
        }
        $extra = $pagamento === null ? '' : ' Pagamento registrado.';
        if ($this->credit && OrderBalanceCalculator::for($os)->receivable?->isPositive()) {
            $extra .= ' O saldo ficou no fiado.';
        }
        session()->flash('delivery_status', 'Entrega registrada.'.$extra);
        $this->redirectRoute('ordens.show', ['order' => $os->public_id]);
    }

    public function render(): View
    {
        $os = $this->ordem();
        $os->load('deliveredBy');
        $ator = $this->ator();
        $pode = $this->podeEntregar($os);
        $recebe = $this->podeReceber($os);
        // G2-10 / G-17: sem service_order.view_values o valor nem sai do servidor (o tecnico ve a entrega sem valor).
        $veValores = $ator->hasPermission(Permission::ServiceOrderViewValues);

        return view('livewire.service-orders.delivery', [
            ...$this->paymentPanel($ator, $recebe && $this->receive !== 'later' ? $this->method : '', MoneyParser::tryParse($this->amount), 'entrega-pay'),
            'canReceive' => $recebe,
            'methods' => PaymentMethod::cases(),
            'order' => $os,
            'canDeliver' => $pode,
            'canSeeValues' => $veValores,
            'canCredit' => $pode && $ator->hasPermission(Permission::PaymentRecord),
            'charged' => $pode && $veValores ? $this->valorPrevisto($os) : null,
            'chargedFixed' => ! $veValores || $os->charged_base_amount === null ? null : Money::fromDecimalString($os->charged_base_amount),
        ]);
    }

    /** Mesmo calculo da Action; sem versao aprovada mostra o aviso no lugar do valor. */
    private function valorPrevisto(ServiceOrder $os): ?Money
    {
        try {
            return ChargedBaseAmount::for($os);
        } catch (ValidationException) {
            return null;
        }
    }

    private function podeEntregar(ServiceOrder $os): bool
    {
        return $os->status === ServiceOrderStatus::ReadyForPickup
            && AvailableTransitions::among($this->ator(), $os, [ServiceOrderTransition::RegisterDelivery]) !== [];
    }

    /** So oferece receber a quem entrega, ve valores e registra pagamento, com saldo a receber. RecordPayment reautoriza. */
    private function podeReceber(ServiceOrder $os): bool
    {
        return $this->podeEntregar($os) && $this->ator()->hasPermission(Permission::ServiceOrderViewValues)
            && Gate::allows('create', [Payment::class, $os]) && $this->amountDue(OrderBalanceCalculator::for($os)) !== '';
    }

    private function ator(): User
    {
        $ator = auth()->user();
        abort_unless($ator instanceof User, 403);

        return $ator;
    }

    private function ordem(): ServiceOrder
    {
        $os = ServiceOrder::query()->findOrFail($this->orderId);
        abort_unless(Gate::allows('view', $os), 404);

        return $os;
    }
}
