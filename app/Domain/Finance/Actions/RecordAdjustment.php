<?php

namespace App\Domain\Finance\Actions;

use App\Domain\Finance\Models\FinancialAdjustment;
use App\Domain\Finance\Models\Payment;
use App\Domain\Finance\MoneyInput;
use App\Domain\Finance\OrderBalanceCalculator;
use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Ajuste de cobranca (lote 3.2, FINANCIAL_RULES secao 2, EX-06): abatimento ou acrescimo com motivo, por quem tem
 * financial_adjustment.record e senha recente (REAUTH). Exige orcamento aprovado; o cobrado resultante nunca fica
 * negativo nem abaixo do recebido. Correcao so por novo ajuste.
 */
class RecordAdjustment
{
    public function handle(User $ator, int $orderId, string $direction, string $amount, string $reason): FinancialAdjustment
    {
        return DB::transaction(function () use ($ator, $orderId, $direction, $amount, $reason): FinancialAdjustment {
            $os = ServiceOrder::query()->lockForUpdate()->findOrFail($orderId);
            Gate::forUser($ator)->authorize('adjust', [Payment::class, $os]);
            MoneyInput::requireRecentPassword();
            if (! in_array($direction, ['discount', 'surcharge'], true)) {
                throw ValidationException::withMessages(['adjustmentDirection' => 'Escolha abatimento ou acréscimo.']);
            }
            $valor = MoneyInput::positive($amount, 'adjustmentAmount');
            $motivo = MoneyInput::reason($reason, 'adjustmentReason');
            $assinado = $direction === 'discount' ? $valor->negate() : $valor;

            $saldo = OrderBalanceCalculator::for($os);
            if (! $saldo->acceptsMoney || $saldo->approved === null) {
                throw ValidationException::withMessages(['adjustmentAmount' => 'Esta ordem não aceita ajuste: é preciso orçamento aprovado e a ordem não pode estar sem conserto nem ser retorno coberto pela garantia.']);
            }
            $teto = $saldo->limit->add($saldo->received)->add($assinado);
            if ($teto->isNegative() || $teto->lessThan($saldo->received)) {
                throw ValidationException::withMessages(['adjustmentAmount' => 'O abatimento deixaria o valor cobrado negativo ou abaixo do que já foi recebido.']);
            }

            $ajuste = (new FinancialAdjustment)->forceFill([
                'store_id' => $os->store_id,
                'service_order_id' => $os->id,
                'amount' => $assinado,
                'reason' => $motivo,
                'created_by_user_id' => $ator->id,
                // Mesmo relogio dos outros livros (occurred_at, incurred_at, voided_at, delivered_at): a data do ajuste
                // decide o periodo do relatorio (D-29), entao nao pode vir de outro relogio (EV-5.4).
                'created_at' => Carbon::now(),
            ]);
            $ajuste->save();

            return $ajuste->refresh();
        });
    }
}
