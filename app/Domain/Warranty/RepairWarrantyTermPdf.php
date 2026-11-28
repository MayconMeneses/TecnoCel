<?php

namespace App\Domain\Warranty;

use App\Domain\Quotes\Enums\QuoteStatus;
use App\Domain\Quotes\Models\QuoteVersion;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\Settings\Models\StoreSettings;
use App\Domain\Settings\StoreLogo;
use App\Domain\Settings\StoreLogoWatermark;
use App\Support\Pdf\SafePdf;
use Carbon\CarbonImmutable;
use InvalidArgumentException;

/**
 * Termo de garantia do conserto (D-66), em PDF: dados da loja e logotipo, OS, cliente, aparelho, servicos e pecas do
 * orcamento aprovado com os totais, o prazo da garantia (legal e contratual, por item) e o termo da loja gravado na
 * entrega, com as assinaturas. So para OS entregue e consertada, que e quando a garantia existe (lote 3.4). Os valores
 * vem do orcamento aprovado e do valor fixado na entrega (D-17); nada e recalculado aqui.
 */
final class RepairWarrantyTermPdf
{
    public function render(ServiceOrder $os): string
    {
        return SafePdf::render($this->html($os));
    }

    public function html(ServiceOrder $os): string
    {
        $termo = WarrantyTermCalculator::for($os);
        if ($termo === null) {
            throw new InvalidArgumentException('Termo de garantia so para OS entregue e consertada.');
        }
        $aprovada = QuoteVersion::query()->with('items')->where('service_order_id', $os->id)
            ->where('status', QuoteStatus::Approved)->orderByDesc('number')->first();

        return view('pdf.termo-conserto', [
            'order' => $os,
            'term' => $termo,
            'quote' => $aprovada,
            'store' => StoreSettings::query()->first(),
            'customer' => $os->customer,
            'issuedAt' => CarbonImmutable::now(WarrantyTermCalculator::TIMEZONE),
            'logo' => StoreLogo::termDataUri($os->store_id),
            'watermark' => StoreLogoWatermark::for($os->store_id),
        ])->render();
    }

    public static function fileName(ServiceOrder $os): string
    {
        return 'termo-garantia-os-'.str_replace('/', '-', $os->protocol()).'.pdf';
    }
}
