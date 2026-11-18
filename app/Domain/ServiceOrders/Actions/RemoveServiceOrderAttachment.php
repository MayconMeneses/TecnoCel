<?php

namespace App\Domain\ServiceOrders\Actions;

use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Enums\ServiceOrderEventType;
use App\Domain\ServiceOrders\Models\ServiceOrderAttachment;
use App\Domain\ServiceOrders\Models\ServiceOrderEvent;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Remocao logica da foto (DB-M01): grava deleted_at, quem removeu e o motivo, e o evento attachment_removed.
 * O arquivo fisico permanece ate o job de retencao (prazo pendente, G-16); depois de removida, a foto nao e mais servida.
 */
final class RemoveServiceOrderAttachment
{
    public function handle(User $ator, int $attachmentId, string $motivo): void
    {
        $motivo = trim($motivo);
        if ($motivo === '' || mb_strlen($motivo) > 200) {
            throw ValidationException::withMessages(['reason' => 'Informe o motivo da remoção (até 200 caracteres).']);
        }

        DB::transaction(function () use ($ator, $attachmentId, $motivo): void {
            // 404 para anexo de outra loja ou ja removido.
            $anexo = ServiceOrderAttachment::query()->lockForUpdate()->whereNull('deleted_at')->findOrFail($attachmentId);
            Gate::forUser($ator)->authorize('delete', $anexo);

            $agora = Carbon::now();
            ServiceOrderAttachment::query()->whereKey($anexo->id)->update([
                'deleted_at' => $agora->format('Y-m-d H:i:sP'),
                'deleted_by_user_id' => $ator->id,
                'deleted_reason' => $motivo,
            ]);

            (new ServiceOrderEvent)->forceFill([
                'store_id' => $anexo->store_id,
                'service_order_id' => $anexo->service_order_id,
                'type' => ServiceOrderEventType::AttachmentRemoved,
                'actor_user_id' => $ator->id,
                'occurred_at' => $agora,
                'reason' => $motivo,
                'payload' => json_encode(['attachment_id' => $anexo->id], JSON_THROW_ON_ERROR),
            ])->save();
        });
    }
}
