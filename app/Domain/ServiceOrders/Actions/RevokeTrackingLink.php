<?php

namespace App\Domain\ServiceOrders\Actions;

use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\ServiceOrders\Models\ServiceOrderTrackingLink;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/** Cancela o link ativo da OS (D-99): o endereco para de abrir na hora. Um link novo tem outro endereco. */
final class RevokeTrackingLink
{
    public function handle(User $ator, int $orderId): void
    {
        DB::transaction(function () use ($ator, $orderId): void {
            $os = ServiceOrder::query()->lockForUpdate()->findOrFail($orderId);
            if (! Gate::forUser($ator)->allows('shareTracking', $os)) {
                throw new AuthorizationException('Você não tem permissão para esta ação.');
            }
            ServiceOrderTrackingLink::query()->where('service_order_id', $os->id)->whereNull('revoked_at')
                ->update(['revoked_at' => Carbon::now(), 'revoked_by_user_id' => $ator->id]);
        });
    }
}
