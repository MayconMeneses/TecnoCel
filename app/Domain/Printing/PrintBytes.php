<?php

namespace App\Domain\Printing;

use App\Domain\Finance\Models\StoreCheckout;
use App\Domain\Printing\EscPos\Ticket;
use App\Domain\Printing\Models\PrintDevice;
use App\Domain\Printing\Models\PrintJob;
use App\Domain\ServiceOrders\Models\ServiceOrder;

/** Monta os bytes do cupom na hora da entrega, com as preferencias da impressora que pediu. */
final class PrintBytes
{
    public static function of(PrintJob $job, PrintDevice $aparelho): string
    {
        $t = new Ticket($aparelho->charset, $aparelho->native_qr);
        if ($aparelho->opens_drawer && $job->kind === 'receipt' && ! $job->reprint) {
            $t->drawer();
        }

        return match ($job->kind) {
            'receipt' => PlainTickets::receipt(StoreCheckout::query()->findOrFail($job->checkout_id), $t),
            'service_order' => OrderTicket::build(ServiceOrder::query()->with('customer')->findOrFail($job->service_order_id), $t, self::printedBefore($job)),
            default => PlainTickets::test($aparelho, $t),
        };
    }

    /** So e 2a via se outro cupom da mesma ordem ja saiu: a primeira via perdida nao vira "2a" no papel do cliente. */
    private static function printedBefore(PrintJob $job): bool
    {
        return PrintJob::query()->where('service_order_id', $job->service_order_id)->where('id', '<>', $job->id)->where('status', 'printed')->exists();
    }
}
