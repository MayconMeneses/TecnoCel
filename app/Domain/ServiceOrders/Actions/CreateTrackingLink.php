<?php

namespace App\Domain\ServiceOrders\Actions;

use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\ServiceOrders\Models\ServiceOrderTrackingLink;
use App\Domain\ServiceOrders\Tracking\TrackingValidity;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** Cria o link de acompanhamento da OS (D-99). Se ja houver um ativo, devolve o mesmo: o endereco enviado nao muda. */
final class CreateTrackingLink
{
    public function handle(User $ator, int $orderId): ServiceOrderTrackingLink
    {
        return DB::transaction(function () use ($ator, $orderId): ServiceOrderTrackingLink {
            $os = ServiceOrder::query()->lockForUpdate()->findOrFail($orderId);
            if (! Gate::forUser($ator)->allows('shareTracking', $os)) {
                throw new AuthorizationException('Você não tem permissão para esta ação.');
            }
            $ativo = ServiceOrderTrackingLink::query()->where('service_order_id', $os->id)->whereNull('revoked_at')->first();
            if ($ativo !== null) {
                return $ativo;
            }
            if (TrackingValidity::closed($os)) {
                throw ValidationException::withMessages(['tracking' => 'Esta ordem já foi encerrada.']);
            }
            $link = new ServiceOrderTrackingLink;
            $link->forceFill([
                'store_id' => $os->store_id,
                'service_order_id' => $os->id,
                'created_by_user_id' => $ator->id,
                'created_at' => Carbon::now(),
            ])->save();

            return $link;
        });
    }
}
