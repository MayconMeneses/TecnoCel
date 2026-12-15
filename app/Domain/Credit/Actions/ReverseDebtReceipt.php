<?php

namespace App\Domain\Credit\Actions;

use App\Domain\Credit\Models\CustomerDebt;
use App\Domain\Credit\Models\CustomerDebtReceipt;
use App\Domain\Credit\Models\CustomerDebtReceiptReversal;
use App\Domain\Finance\MoneyInput;
use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Estorna um recebimento de fiado lancado errado (D-78): as mesmas exigencias do estorno de pagamento da OS
 * (payment.refund, senha recente e motivo), o recebimento inteiro e uma vez so. Trava a divida; a quitada reabre. O
 * dinheiro sai do faturamento na data do estorno. A divida continua barrando a anulacao da venda.
 */
final class ReverseDebtReceipt
{
    public function handle(User $ator, string $receiptPublicId, string $reason): CustomerDebtReceiptReversal
    {
        if (! $ator->hasPermission(Permission::PaymentRefund)) {
            throw new AuthorizationException;
        }
        MoneyInput::requireRecentPassword();
        $motivo = MoneyInput::reason($reason, 'reversalReason');

        return DB::transaction(function () use ($ator, $receiptPublicId, $motivo): CustomerDebtReceiptReversal {
            $recebimento = CustomerDebtReceipt::query()->where('public_id', Str::isUuid($receiptPublicId) ? $receiptPublicId : null)->firstOrFail();
            $divida = CustomerDebt::query()->lockForUpdate()->findOrFail($recebimento->debt_id);
            if (CustomerDebtReceiptReversal::query()->where('receipt_id', $recebimento->id)->exists()) {
                throw ValidationException::withMessages(['reversalReason' => 'Este recebimento já foi estornado.']);
            }
            $estorno = (new CustomerDebtReceiptReversal)->forceFill([
                'store_id' => $recebimento->store_id, 'receipt_id' => $recebimento->id, 'reason' => $motivo,
                'recorded_by_user_id' => $ator->id, 'created_at' => Carbon::now(),
            ]);
            $estorno->save();
            if ($divida->closed_at !== null) {
                $divida->forceFill(['closed_at' => null, 'closed_reason' => null])->save();
            }

            return $estorno->refresh();
        });
    }
}
