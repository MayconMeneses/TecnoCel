<?php

namespace App\Livewire\Finance;

use App\Domain\Finance\Actions\RecordPayment;
use App\Domain\Finance\Actions\RefundPayment;
use App\Domain\Finance\Enums\PaymentMethod;
use App\Domain\Finance\Models\Payment;
use App\Domain\Finance\OrderBalanceCalculator;
use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\RecentPasswordRequiredException;
use App\Domain\ServiceOrders\AvailableTransitions;
use App\Domain\ServiceOrders\Enums\ServiceOrderStatus;
use App\Domain\ServiceOrders\Enums\ServiceOrderTransition;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Support\Money\MoneyParser;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Pagamentos da OS (lote 3.2): saldo calculado no servidor, recebimento e estorno. So para quem ve valores (o tecnico
 * nem recebe o bloco). A chave de operacao travada torna o duplo clique idempotente; ela so muda depois de gravar.
 */
final class Payments extends Component
{
    use TakesPayment;

    #[Locked]
    public int $orderId;

    #[Locked]
    public string $requestKey = '';

    public string $method = '';

    public string $amount = '';

    public ?int $refundOf = null;

    public string $refundAmount = '';

    public string $refundReason = '';

    public string $feedback = '';

    public function mount(int $orderId): void
    {
        $this->orderId = $orderId;
        $this->requestKey = bin2hex(random_bytes(16));
        Gate::authorize('viewAny', [Payment::class, $this->ordem()]);
        $this->suggestAmount();
    }

    public function record(RecordPayment $receber): void
    {
        $this->inicio();
        $receber->handle($this->ator(), $this->ordem()->id, $this->method, $this->amount, $this->requestKey, $this->paymentChoice());
        $this->reset('method', 'amount');
        $this->resetPayment();
        $this->concluir('Pagamento registrado.');
    }

    public function startRefund(int $paymentId): void
    {
        $this->inicio();
        $this->refundOf = Payment::query()->where('service_order_id', $this->ordem()->id)->findOrFail($paymentId)->id;
    }

    public function refund(RefundPayment $estornar): void
    {
        $this->inicio();
        $original = Payment::query()->where('service_order_id', $this->ordem()->id)->findOrFail((int) $this->refundOf);
        try {
            $estornar->handle($this->ator(), $original->id, $this->refundAmount, $this->refundReason, $this->requestKey);
        } catch (RecentPasswordRequiredException) {
            session()->put('url.intended', route('ordens.show', ['order' => $this->ordem()->public_id]));
            $this->redirectRoute('password.confirm');

            return;
        }
        $this->reset('refundOf', 'refundAmount', 'refundReason');
        $this->concluir('Estorno registrado.');
    }

    public function render(): View
    {
        $os = $this->ordem();
        Gate::authorize('viewAny', [Payment::class, $os]);

        return view('livewire.finance.payments', [
            ...$this->paymentPanel($this->ator(), $this->method, MoneyParser::tryParse($this->amount), 'os-pay'),
            'balance' => OrderBalanceCalculator::for($os),
            'payments' => Payment::query()->with('recordedBy')->where('service_order_id', $os->id)->orderBy('occurred_at')->orderBy('id')->get(),
            'methods' => PaymentMethod::cases(),
            'canRecord' => Gate::allows('create', [Payment::class, $os]),
            // D-105: com o aparelho pronto, o recebimento fica no quadro da entrega; aqui, so para receber antes.
            'deliveryReceives' => $os->status === ServiceOrderStatus::ReadyForPickup
                && AvailableTransitions::among($this->ator(), $os, [ServiceOrderTransition::RegisterDelivery]) !== [],
            // So para exibir o botao; a Action reautoriza pela Policy sobre o pagamento real.
            'canRefund' => $this->ator()->hasPermission(Permission::PaymentRefund),
        ]);
    }

    private function inicio(): void
    {
        $this->feedback = '';
        $this->resetErrorBag();
    }

    private function concluir(string $mensagem): void
    {
        $this->requestKey = bin2hex(random_bytes(16));
        $this->feedback = $mensagem;
        $this->suggestAmount();
        $this->dispatch('payment-changed');
    }

    /** D-105: o valor ja vem com o que falta receber; a forma fica em branco, entao nada e registrado sem escolher. */
    private function suggestAmount(): void
    {
        $os = $this->ordem();
        $this->amount = Gate::allows('create', [Payment::class, $os]) ? $this->amountDue(OrderBalanceCalculator::for($os)) : '';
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
