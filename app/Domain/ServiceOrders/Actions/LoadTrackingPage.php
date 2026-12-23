<?php

namespace App\Domain\ServiceOrders\Actions;

use App\Domain\Customers\PhoneNumber;
use App\Domain\Quotes\Enums\QuoteStatus;
use App\Domain\Quotes\Models\QuoteVersion;
use App\Domain\ServiceOrders\DeliverySlot;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\ServiceOrders\Models\ServiceOrderTrackingLink;
use App\Domain\ServiceOrders\Tracking\TrackingPage;
use App\Domain\ServiceOrders\Tracking\TrackingProgress;
use App\Domain\ServiceOrders\Tracking\TrackingValidity;
use App\Domain\Settings\Models\StoreSettings;
use App\Domain\Settings\StoreLogo;
use App\Domain\Stores\Models\Store;
use Carbon\CarbonInterface;

/** Monta a pagina do cliente (D-99), ja dentro do contexto da loja. Null: link cancelado, vencido ou sem OS. So le. */
final class LoadTrackingPage
{
    public function handle(int $linkId): ?TrackingPage
    {
        $link = ServiceOrderTrackingLink::query()->whereNull('revoked_at')->find($linkId);
        $os = $link === null ? null : ServiceOrder::query()->with('customer')->find($link->service_order_id);
        if ($os === null || ! TrackingValidity::open($os)) {
            return null;
        }
        $loja = StoreSettings::query()->first();
        $nome = trim((string) $loja?->trade_name);
        [$contato, $rotulo] = $this->contact($loja?->phone, $os);

        return new TrackingPage(
            storeName: $nome !== '' ? $nome : (string) Store::query()->whereKey($os->store_id)->value('name'),
            storeLogo: StoreLogo::dataUri($os->store_id),
            contactUrl: $contato,
            contactLabel: $rotulo,
            protocol: $os->protocol(),
            device: trim($os->device_brand.' '.$os->device_model),
            status: $os->status->label(),
            message: TrackingProgress::message($os->status, $os->outcome),
            steps: TrackingProgress::steps($os->status, $os->outcome),
            receivedOn: $this->day($os->received_at),
            expectedOn: $os->expected_at === null || TrackingValidity::closed($os) ? null : DeliverySlot::label($os->expected_at),
            deliveredOn: $os->delivered_at === null ? null : $this->day($os->delivered_at),
            quote: $this->quote($os->id),
        );
    }

    /** A versao enviada ou aprovada mais nova; rascunho, recusado e substituido nao aparecem. */
    private function quote(int $orderId): ?QuoteVersion
    {
        return QuoteVersion::query()->with('items')->where('service_order_id', $orderId)
            ->whereIn('status', [QuoteStatus::Sent, QuoteStatus::Approved])->orderByDesc('number')->first();
    }

    /** @return array{?string, ?string} celular abre o WhatsApp da loja; telefone fixo, a ligacao */
    private function contact(?string $telefone, ServiceOrder $os): array
    {
        $digitos = $telefone === null ? null : PhoneNumber::digits($telefone);
        if ($digitos === null) {
            return [null, null];
        }

        return strlen($digitos) === 13
            ? ['https://wa.me/'.$digitos.'?text='.rawurlencode('Olá! Quero falar sobre a ordem de serviço '.$os->protocol().'.'), 'Falar com a loja no WhatsApp']
            : ['tel:'.PhoneNumber::e164($digitos), 'Ligar para a loja'];
    }

    private function day(CarbonInterface $momento): string
    {
        return $momento->copy()->timezone(DeliverySlot::FUSO)->format('d/m/Y');
    }
}
