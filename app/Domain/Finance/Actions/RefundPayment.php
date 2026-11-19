<?php

namespace App\Domain\Finance\Actions;

use App\Domain\Finance\Enums\PaymentType;
use App\Domain\Finance\Models\Payment;
use App\Domain\Finance\MoneyInput;
use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Support\Money\Money;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Estorno total ou parcial de um pagamento (lote 3.2, FIN-009, EX-02): motivo obrigatorio, payment.refund e senha
 * recente (REAUTH). Trava a OS do pagamento; a soma dos estornos nunca passa do valor do original. O estorno
 * conta na data dele; o mes do pagamento nao muda (D-04). Mesmo metodo do pagamento original.
 */
class RefundPayment
{
    public function handle(User $ator, int $paymentId, string $amount, string $reason, string $idempotencyKey): Payment
    {
        $chave = MoneyInput::key($idempotencyKey);

        return DB::transaction(function () use ($ator, $paymentId, $amount, $reason, $chave): Payment {
            // A trava da OS serializa todo lancamento de dinheiro dela; o pagamento e lido depois da trava (o app
            // nao tem UPDATE em payments, entao nao usa FOR UPDATE na linha do pagamento).
            $os = ServiceOrder::query()->lockForUpdate()->findOrFail(Payment::query()->findOrFail($paymentId)->service_order_id);
            $original = Payment::query()->findOrFail($paymentId);
            Gate::forUser($ator)->authorize('refund', $original);
            MoneyInput::requireRecentPassword();
            $anterior = Payment::query()->where('idempotency_key', $chave)->first();
            if ($anterior !== null) {
                return MoneyInput::repeated($anterior, $os, PaymentType::Refund);
            }
            if ($original->type !== PaymentType::Payment) {
                throw ValidationException::withMessages(['refundAmount' => 'Só um pagamento pode ser estornado.']);
            }

            $valor = MoneyInput::positive($amount, 'refundAmount');
            $motivo = MoneyInput::reason($reason, 'refundReason');
            $estornado = Money::fromDecimalString(self::texto(Payment::query()->where('refund_of_payment_id', $original->id)->sum('amount')));
            $disponivel = $original->amount->subtract($estornado);
            if ($valor->greaterThan($disponivel)) {
                throw ValidationException::withMessages(['refundAmount' => "O estorno passa do saldo estornável deste pagamento ({$disponivel->format()})."]);
            }

            $estorno = (new Payment)->forceFill([
                'store_id' => $os->store_id,
                'service_order_id' => $os->id,
                'type' => PaymentType::Refund,
                'amount' => $valor,
                'method' => $original->method,
                'occurred_at' => Carbon::now(),
                'recorded_by_user_id' => $ator->id,
                'refund_of_payment_id' => $original->id,
                'reason' => $motivo,
                'idempotency_key' => $chave,
            ]);
            $estorno->save();

            return $estorno->refresh();
        });
    }

    private static function texto(mixed $soma): string
    {
        return is_string($soma) ? $soma : '0.00';
    }
}
