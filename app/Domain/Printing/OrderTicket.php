<?php

namespace App\Domain\Printing;

use App\Domain\Printing\EscPos\Ticket;
use App\Domain\Quotes\Enums\QuoteStatus;
use App\Domain\Quotes\Models\QuoteVersion;
use App\Domain\ServiceOrders\DeliverySlot;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\ServiceOrders\Models\ServiceOrderTrackingLink;
use App\Domain\ServiceOrders\Tracking\TrackingProgress;
use App\Domain\ServiceOrders\Tracking\TrackingToken;
use Illuminate\Support\Str;

/**
 * Cupom da ordem de servico (D-114), para o cliente levar. As etapas sao as do momento da impressao; o QR abre a pagina
 * de acompanhamento (D-99), sempre atual. Nunca leva senha do aparelho, IMEI nem observacao interna.
 */
final class OrderTicket
{
    public static function build(ServiceOrder $os, Ticket $t, bool $segundaVia): string
    {
        StoreHeader::put($t, $os->store_id)->center()->line('ORDEM DE SERVIÇO')->big($os->protocol());
        if ($segundaVia) {
            $t->bold('2ª VIA');
        }
        $t->left()->pair('Entrada', $os->received_at->copy()->timezone(DeliverySlot::FUSO)->format('d/m/Y H:i'))->rule()
            ->bold('CLIENTE')->line($os->customer->name)->line($os->customer->phone)
            ->bold('APARELHO')->line(trim($os->device_brand.' '.$os->device_model))
            ->line('Defeito: '.Str::limit(Str::squish($os->reported_defect), 160))->rule();
        self::value($os, $t);
        if ($os->expected_at !== null) {
            $t->line('Entrega: '.DeliverySlot::label($os->expected_at));
        }
        self::steps($os, $t->rule());
        self::tracking($os, $t);

        return $t->center()->line('Guarde este papel. Ele não é nota fiscal nem garantia.')->finish();
    }

    private static function value(ServiceOrder $os, Ticket $t): void
    {
        $q = QuoteVersion::query()->where('service_order_id', $os->id)->whereIn('status', [QuoteStatus::Sent, QuoteStatus::Approved])->orderByDesc('number')->first();
        if ($q === null) {
            $t->bold('VALOR INICIAL', 'a definir')->line($os->kind === 'warranty_return' ? 'Retorno em garantia: a loja vai avaliar.' : 'O valor sai depois da avaliação.');

            return;
        }
        $t->bold($q->number > 1 ? 'VALOR ATUAL' : 'VALOR INICIAL', $q->total_amount->format())
            ->line($q->status === QuoteStatus::Approved ? 'Aprovado pelo cliente.' : 'Aguardando a sua aprovação.');
    }

    private static function steps(ServiceOrder $os, Ticket $t): void
    {
        $etapas = TrackingProgress::steps($os->status, $os->outcome);
        if ($etapas === []) {
            $t->bold('ORDEM CANCELADA')->rule();

            return;
        }
        $t->bold('ETAPAS DO CONSERTO');
        foreach ($etapas as $e) {
            match ($e['state']) {
                'done' => $t->line('[x] '.$e['label']),
                'current' => $t->bold('[>] '.$e['label'], 'AGORA'),
                default => $t->line('[ ] '.$e['label']),
            };
        }
        $t->rule();
    }

    private static function tracking(ServiceOrder $os, Ticket $t): void
    {
        $link = ServiceOrderTrackingLink::query()->where('service_order_id', $os->id)->whereNull('revoked_at')->first();
        if ($link !== null) {
            $t->center()->bold('ACOMPANHE PELO CELULAR')->line('Aponte a câmera para o código')
                ->qr(route('acompanhar', ['token' => TrackingToken::make($link->store_id, $link->id)]));
        }
    }
}
