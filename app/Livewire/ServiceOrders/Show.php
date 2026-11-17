<?php

namespace App\Livewire\ServiceOrders;

use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\ServiceOrders\Models\ServiceOrderEvent;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Detalhe somente leitura da OS: recebimento (lote 2.1) e linha do tempo dos eventos (lote 2.2). */
#[Layout('layouts.app')]
#[Title('Ordem de serviço')]
final class Show extends Component
{
    #[Locked]
    public int $orderId;

    public function mount(ServiceOrder $order): void
    {
        $os = ServiceOrder::query()->findOrFail($order->id);
        Gate::authorize('view', $os);
        $this->orderId = $os->id;
    }

    public function render(): View
    {
        $os = ServiceOrder::query()->with(['customer', 'receivedBy'])->findOrFail($this->orderId);
        Gate::authorize('view', $os);

        $eventos = ServiceOrderEvent::query()->with('actor')
            ->where('service_order_id', $os->id)
            ->orderBy('occurred_at')->orderBy('id')
            ->get();

        return view('livewire.service-orders.show', ['order' => $os, 'events' => $eventos]);
    }
}
