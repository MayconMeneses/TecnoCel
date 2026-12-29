<?php

namespace App\Domain\Printing\Actions;

use App\Domain\Identity\Models\User;
use App\Domain\Printing\Models\PrintDevice;
use App\Domain\Printing\Models\PrintJob;
use App\Domain\Printing\QueuePrint;
use App\Domain\ServiceOrders\Actions\CreateTrackingLink;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\ServiceOrders\Tracking\TrackingValidity;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** Cupom da ordem (D-114): a primeira via sai sozinha quando a ordem e aberta; as outras, so quando alguem pede. */
final class PrintOrderTicket
{
    public function __construct(private readonly CreateTrackingLink $link) {}

    /** Dentro da transacao da abertura: se a ordem nao for gravada, nao ha cupom. Sem impressora marcada, nao faz nada. */
    public function onOpening(User $ator, ServiceOrder $os): void
    {
        if (PrintDevice::query()->whereNull('archived_at')->where('auto_orders', true)->doesntExist() || QueuePrint::orderAlreadyQueued($os)) {
            return;
        }
        if (Gate::forUser($ator)->allows('shareTracking', $os)) {
            $this->link->handle($ator, $os->id);
        }
        QueuePrint::order($os, $ator->id, false);
    }

    public function again(User $ator, int $orderId): PrintJob
    {
        return DB::transaction(function () use ($ator, $orderId): PrintJob {
            $os = ServiceOrder::query()->lockForUpdate()->findOrFail($orderId);
            Gate::forUser($ator)->authorize('intakeReceipt', $os);
            $erro = match (true) {
                TrackingValidity::closed($os) => 'Esta ordem já foi encerrada.',
                PrintDevice::query()->whereNull('archived_at')->doesntExist() => 'Cadastre a impressora de cupom antes.',
                PrintJob::query()->where('service_order_id', $os->id)->where('status', 'pending')->exists() => 'O cupom desta ordem já está na fila.',
                default => null,
            };
            if ($erro !== null) {
                throw ValidationException::withMessages(['ticket' => $erro]);
            }
            $this->link->handle($ator, $os->id);

            return QueuePrint::order($os, $ator->id, QueuePrint::orderAlreadyQueued($os));
        });
    }
}
