<?php

namespace App\Livewire\ServiceOrders;

use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Actions\CreateTrackingLink;
use App\Domain\ServiceOrders\Actions\RevokeTrackingLink;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\ServiceOrders\Models\ServiceOrderTrackingLink;
use App\Domain\ServiceOrders\Tracking\TrackingToken;
use App\Domain\ServiceOrders\Tracking\TrackingValidity;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Link para o cliente acompanhar a OS (D-99): criar, enviar pelo WhatsApp da propria loja, copiar e cancelar. */
final class TrackingLink extends Component
{
    #[Locked]
    public int $orderId;

    public string $feedback = '';

    public function mount(int $orderId): void
    {
        $this->orderId = $orderId;
        $this->ordem();
    }

    public function createLink(CreateTrackingLink $criar): void
    {
        $this->ordem();
        $criar->handle($this->ator(), $this->orderId);
        $this->feedback = 'Link criado. Envie para o cliente.';
    }

    public function revokeLink(RevokeTrackingLink $cancelar): void
    {
        $this->ordem();
        $cancelar->handle($this->ator(), $this->orderId);
        $this->feedback = 'Link cancelado. O endereço enviado não abre mais.';
    }

    public function render(): View
    {
        $os = $this->ordem();
        $pode = Gate::allows('shareTracking', $os);
        $link = $pode && TrackingValidity::open($os)
            ? ServiceOrderTrackingLink::query()->where('service_order_id', $os->id)->whereNull('revoked_at')->first() : null;
        $url = $link === null ? null : route('acompanhar', ['token' => TrackingToken::make($link->store_id, $link->id)]);

        return view('livewire.service-orders.tracking-link', [
            'can' => $pode && ($link !== null || ! TrackingValidity::closed($os)),
            'url' => $url,
            'whatsappUrl' => $url === null ? null : $this->whatsapp($os, $url),
            'days' => TrackingValidity::DAYS_AFTER_CLOSED,
        ]);
    }

    private function whatsapp(ServiceOrder $os, string $url): string
    {
        $texto = 'Olá! Acompanhe o conserto do seu aparelho '.trim($os->device_brand.' '.$os->device_model)
            .' (ordem '.$os->protocol().') por este link: '.$url;

        return 'https://wa.me/'.$os->customer->phone_digits.'?text='.rawurlencode($texto);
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
