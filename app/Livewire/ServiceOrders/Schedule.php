<?php

namespace App\Livewire\ServiceOrders;

use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Actions\ScheduleDelivery;
use App\Domain\ServiceOrders\DeliverySlot;
use App\Domain\ServiceOrders\Enums\ServiceOrderStatus as S;
use App\Domain\ServiceOrders\Exceptions\StaleServiceOrderException;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Marcar, remarcar ou desmarcar a entrega combinada na tela da OS (D-77). */
final class Schedule extends Component
{
    #[Locked]
    public int $orderId;

    #[Locked]
    public int $loadedVersion;

    public string $date = '';

    public string $time = '';

    public function mount(int $orderId): void
    {
        $this->orderId = $orderId;
        $os = $this->ordem();
        $this->loadedVersion = $os->version;
        if ($os->expected_at !== null) {
            $local = $os->expected_at->copy()->timezone(DeliverySlot::FUSO);
            $this->date = $local->format('Y-m-d');
            $this->time = DeliverySlot::hasTime($local) ? $local->format('H:i') : '';
        }
    }

    public function save(ScheduleDelivery $marcar): void
    {
        $ator = auth()->user();
        abort_unless($ator instanceof User, 403);
        $this->resetErrorBag();
        $this->ordem();
        try {
            $os = $marcar->handle($ator, $this->orderId, $this->date, $this->time, $this->loadedVersion);
        } catch (StaleServiceOrderException) {
            $this->addError('date', 'A ordem foi alterada por outra pessoa. Recarregue a página e confira antes de continuar.');

            return;
        }
        session()->flash('status', $os->expected_at === null ? 'Entrega desmarcada.' : 'Entrega marcada para '.DeliverySlot::label($os->expected_at).'.');
        $this->redirectRoute('ordens.show', ['order' => $os->public_id]);
    }

    public function render(): View
    {
        $os = $this->ordem();

        return view('livewire.service-orders.schedule', [
            'can' => ! in_array($os->status, [S::Delivered, S::Cancelled], true) && Gate::allows('scheduleDelivery', $os),
            'scheduled' => $os->expected_at !== null,
        ]);
    }

    private function ordem(): ServiceOrder
    {
        $os = ServiceOrder::query()->findOrFail($this->orderId);
        abort_unless(Gate::allows('view', $os), 404);

        return $os;
    }
}
