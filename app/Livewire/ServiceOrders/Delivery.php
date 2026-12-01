<?php

namespace App\Livewire\ServiceOrders;

use App\Domain\Credit\Actions\MarkServiceOrderCredit;
use App\Domain\Credit\CreditSplit;
use App\Domain\Finance\OrderBalanceCalculator;
use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Actions\DeliverServiceOrder;
use App\Domain\ServiceOrders\AvailableTransitions;
use App\Domain\ServiceOrders\Delivery\ChargedBaseAmount;
use App\Domain\ServiceOrders\Enums\ServiceOrderStatus;
use App\Domain\ServiceOrders\Enums\ServiceOrderTransition;
use App\Domain\ServiceOrders\Exceptions\StaleServiceOrderException;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Support\Money\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Entrega da OS (lote 2.8): o balcao informa quem retirou; o valor cobrado e mostrado, calculado no servidor, e nao
 * existe como campo editavel. Depois da entrega o bloco mostra quem retirou, quem entregou, data e hora e o valor.
 */
final class Delivery extends Component
{
    #[Locked]
    public int $orderId;

    #[Locked]
    public int $loadedVersion = 0;

    #[Locked]
    public string $requestKey = '';

    public string $deliveredToName = '';

    /** D-72: deixar o saldo no fiado, com a data combinada (opcional). */
    public bool $credit = false;

    public string $creditDueOn = '';

    public function mount(int $orderId): void
    {
        $this->orderId = $orderId;
        $this->loadedVersion = $this->ordem()->version;
        $this->requestKey = bin2hex(random_bytes(16));
    }

    public function deliver(DeliverServiceOrder $entregar): void
    {
        $this->resetErrorBag();
        $this->ordem();
        if ($this->credit) {
            CreditSplit::dueDate($this->creditDueOn);   // confere a data antes de entregar
        }
        try {
            $os = $entregar->handle($this->ator(), $this->orderId, $this->deliveredToName, $this->loadedVersion, $this->requestKey);
        } catch (StaleServiceOrderException) {
            $this->addError('os', 'A ordem foi alterada por outra pessoa. Recarregue a página e confira o estado atual antes de continuar.');

            return;
        }
        $fiado = '';
        if ($this->credit && OrderBalanceCalculator::for($os)->receivable?->isPositive()) {
            app(MarkServiceOrderCredit::class)->handle($this->ator(), $os->id, $this->creditDueOn);
            $fiado = ' O saldo ficou no fiado.';
        }
        session()->flash('delivery_status', 'Entrega registrada.'.$fiado);
        $this->redirectRoute('ordens.show', ['order' => $os->public_id]);
    }

    public function render(): View
    {
        $os = $this->ordem();
        $os->load('deliveredBy');
        $ator = $this->ator();
        $pode = $os->status === ServiceOrderStatus::ReadyForPickup
            && AvailableTransitions::among($ator, $os, [ServiceOrderTransition::RegisterDelivery]) !== [];
        // G2-10 / G-17: sem service_order.view_values o valor nem sai do servidor (o tecnico ve a entrega sem valor).
        $veValores = $ator->hasPermission(Permission::ServiceOrderViewValues);

        return view('livewire.service-orders.delivery', [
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
