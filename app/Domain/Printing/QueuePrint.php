<?php

namespace App\Domain\Printing;

use App\Domain\Finance\Models\StoreCheckout;
use App\Domain\Printing\Models\PrintDevice;
use App\Domain\Printing\Models\PrintJob;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use Illuminate\Support\Carbon;

/** Poe um cupom na fila da loja. A primeira via da ordem e o comprovante da venda so entram uma vez. */
final class QueuePrint
{
    public const MINUTOS = 15;

    public static function receipt(StoreCheckout $f, int $userId): PrintJob
    {
        return self::add(['kind' => 'receipt', 'checkout_id' => $f->id, 'requested_by_user_id' => $userId]);
    }

    /** Venda sem nota: uma vez por venda, e so com impressora marcada para imprimir vendas. */
    public static function saleReceipt(StoreCheckout $f, int $userId): void
    {
        if (PrintDevice::query()->whereNull('archived_at')->where('auto_sales', true)->exists() && PrintJob::query()->where('checkout_id', $f->id)->doesntExist()) {
            self::receipt($f, $userId);
        }
    }

    public static function orderAlreadyQueued(ServiceOrder $os): bool
    {
        return PrintJob::query()->where('service_order_id', $os->id)->where('kind', 'service_order')->where('reprint', false)->exists();
    }

    public static function order(ServiceOrder $os, int $userId, bool $segundaVia): PrintJob
    {
        return self::add(['kind' => 'service_order', 'service_order_id' => $os->id, 'reprint' => $segundaVia, 'requested_by_user_id' => $userId]);
    }

    public static function test(PrintDevice $aparelho, int $userId): PrintJob
    {
        return self::add(['kind' => 'test', 'device_id' => $aparelho->id, 'requested_by_user_id' => $userId]);
    }

    /** @param array<string, mixed> $dados */
    private static function add(array $dados): PrintJob
    {
        $j = (new PrintJob)->forceFill([...$dados, 'expires_at' => Carbon::now()->addMinutes(self::MINUTOS), 'created_at' => Carbon::now()]);
        $j->save();

        return $j->refresh();
    }
}
