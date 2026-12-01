<?php

namespace App\Domain\Credit\Actions;

use App\Domain\Credit\Models\CustomerDebt;
use App\Domain\Credit\Models\CustomerDebtWriteoff;
use App\Domain\Finance\MoneyInput;
use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\RecentPasswordConfirmation;
use App\Domain\Identity\RecentPasswordRequiredException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Abate (perdoa) parte ou todo o saldo do fiado (D-72): so quem faz ajuste financeiro (administrador), com senha recente
 * e motivo. Nao e dinheiro recebido: nao entra no faturamento. Fecha a divida quando zera.
 */
final class WriteOffDebt
{
    public function handle(User $ator, string $debtPublicId, string $amount, string $reason): CustomerDebtWriteoff
    {
        if (! $ator->hasPermission(Permission::FinancialAdjustmentRecord)) {
            throw new AuthorizationException;
        }
        if (! RecentPasswordConfirmation::isFresh()) {
            throw RecentPasswordRequiredException::make();
        }
        $motivo = MoneyInput::reason($reason, 'writeoffReason');

        return DB::transaction(function () use ($ator, $debtPublicId, $amount, $motivo): CustomerDebtWriteoff {
            $divida = CustomerDebt::query()->where('public_id', Str::isUuid($debtPublicId) ? $debtPublicId : '')->lockForUpdate()->firstOrFail();
            if ($divida->closed_at !== null) {
                throw ValidationException::withMessages(['writeoffAmount' => 'Este fiado já foi fechado.']);
            }
            $valor = MoneyInput::positive($amount, 'writeoffAmount');
            $saldo = $divida->balance();
            if ($valor->greaterThan($saldo)) {
                throw ValidationException::withMessages(['writeoffAmount' => 'O abatimento passa do que o cliente deve ('.$saldo->format().').']);
            }
            $abate = (new CustomerDebtWriteoff)->forceFill([
                'store_id' => $divida->store_id, 'debt_id' => $divida->id, 'amount' => $valor, 'reason' => $motivo,
                'recorded_by_user_id' => $ator->id, 'created_at' => Carbon::now(),
            ]);
            $abate->save();
            if ($saldo->subtract($valor)->isZero()) {
                $divida->forceFill(['closed_at' => Carbon::now(), 'closed_reason' => 'quitado'])->save();
            }

            return $abate->refresh();
        });
    }
}
