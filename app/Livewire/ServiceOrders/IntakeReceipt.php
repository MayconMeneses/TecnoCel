<?php

namespace App\Livewire\ServiceOrders;

use App\Domain\Identity\Models\User;
use App\Domain\Printing\Actions\PrintOrderTicket;
use App\Domain\Printing\Models\PrintDevice;
use App\Domain\ServiceOrders\Actions\SignIntakeReceipt;
use App\Domain\ServiceOrders\Enums\ServiceOrderStatus;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\ServiceOrders\Models\ServiceOrderSignature;
use App\Domain\Settings\Models\StoreSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Comprovante de entrada (D-101): imprimir e colher a assinatura do cliente na tela. O desenho vem de assinatura.js. */
final class IntakeReceipt extends Component
{
    #[Locked]
    public int $orderId;

    public string $signerName = '';

    /** PNG em data URI desenhado no quadro; conferido e refeito no servidor (SignatureImage). */
    public string $signature = '';

    public string $feedback = '';

    public function mount(int $orderId): void
    {
        $this->orderId = $orderId;
        $os = $this->ordem();
        if (Gate::allows('intakeReceipt', $os)) {
            $this->signerName = $os->customer->name;
        }
    }

    public function sign(SignIntakeReceipt $assinar): void
    {
        $this->feedback = '';
        $this->resetErrorBag();
        $this->ordem();
        $assinar->handle($this->ator(), $this->orderId, $this->signerName, $this->signature);
        $this->reset('signature');
        $this->feedback = 'Assinatura guardada no comprovante.';
    }

    /** D-114: cupom de 58 mm de novo; a primeira via sai sozinha ao abrir a ordem. */
    public function printTicket(PrintOrderTicket $imprimir): void
    {
        $this->feedback = '';
        $this->resetErrorBag();
        $this->ordem();
        $imprimir->again($this->ator(), $this->orderId);
        $this->feedback = 'Cupom na fila. Ele sai no aparelho ligado à impressora.';
    }

    public function render(): View
    {
        $os = $this->ordem();
        $assinatura = ServiceOrderSignature::query()->select(['id', 'service_order_id', 'signer_name', 'signed_at', 'purged_at'])->where('service_order_id', $os->id)->first();

        $aberta = ! in_array($os->status, [ServiceOrderStatus::Delivered, ServiceOrderStatus::Cancelled], true);

        return view('livewire.service-orders.intake-receipt', [
            'can' => Gate::allows('intakeReceipt', $os),
            'url' => route('ordens.comprovante', ['order' => $os->public_id]),
            'labelUrl' => $aberta && StoreSettings::query()->first()?->order_label_size !== null ? route('ordens.etiqueta', ['order' => $os->public_id]) : null,
            'ticket' => $aberta && PrintDevice::query()->whereNull('archived_at')->exists(),
            'signed' => $assinatura,
            'canSign' => $assinatura === null && $aberta,
        ]);
    }

    private function ator(): User
    {
        $ator = auth()->user();
        abort_unless($ator instanceof User, 403);

        return $ator;
    }

    private function ordem(): ServiceOrder
    {
        $os = ServiceOrder::query()->with('customer')->findOrFail($this->orderId);
        abort_unless(Gate::allows('view', $os), 404);

        return $os;
    }
}
