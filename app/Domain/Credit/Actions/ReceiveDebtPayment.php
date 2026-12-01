<?php

namespace App\Domain\Credit\Actions;

use App\Domain\Credit\Models\CustomerDebt;
use App\Domain\Credit\Models\CustomerDebtReceipt;
use App\Domain\Finance\Card\PaymentChoice;
use App\Domain\Finance\Card\PaymentDetails;
use App\Domain\Finance\Enums\PaymentMethod;
use App\Domain\Finance\MoneyInput;
use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Recebe parte ou todo o fiado de uma venda (D-72). Quem registra pagamento (atendente e administrador). Trava a divida,
 * repete o resultado da mesma chave (duplo clique nao recebe duas vezes), nao passa do saldo e fecha a divida quando
 * zera. Maquininha, Pix e troco valem como na venda (D-67). Data e responsavel vem do servidor.
 */
final class ReceiveDebtPayment
{
    public function handle(User $ator, string $debtPublicId, string $method, string $amount, string $idempotencyKey, PaymentChoice $escolha = new PaymentChoice): CustomerDebtReceipt
    {
        if (! $ator->hasPermission(Permission::PaymentRecord)) {
            throw new AuthorizationException;
        }
        $chave = MoneyInput::key($idempotencyKey);

        return DB::transaction(function () use ($ator, $debtPublicId, $method, $amount, $chave, $escolha): CustomerDebtReceipt {
            $divida = CustomerDebt::query()->where('public_id', Str::isUuid($debtPublicId) ? $debtPublicId : '')->lockForUpdate()->firstOrFail();
            $anterior = CustomerDebtReceipt::query()->where('idempotency_key', $chave)->first();
            if ($anterior !== null) {
                return $anterior;
            }
            if ($divida->closed_at !== null) {
                throw ValidationException::withMessages(['amount' => 'Este fiado já foi quitado.']);
            }
            $forma = PaymentMethod::tryFrom($method);
            if ($forma === null) {
                throw ValidationException::withMessages(['method' => 'Escolha a forma de pagamento.']);
            }
            $valor = MoneyInput::positive($amount, 'amount');
            $saldo = $divida->balance();
            if ($valor->greaterThan($saldo)) {
                throw ValidationException::withMessages(['amount' => 'O valor passa do que o cliente deve ('.$saldo->format().').']);
            }
            $recebimento = (new CustomerDebtReceipt)->forceFill([
                'store_id' => $divida->store_id, 'public_id' => (string) Str::uuid(), 'debt_id' => $divida->id, 'amount' => $valor, 'method' => $forma,
                ...PaymentDetails::resolve($forma, $valor, $escolha)->columns(),
                'occurred_at' => Carbon::now(), 'recorded_by_user_id' => $ator->id, 'idempotency_key' => $chave,
            ]);
            $recebimento->save();
            if ($saldo->subtract($valor)->isZero()) {
                $divida->forceFill(['closed_at' => Carbon::now(), 'closed_reason' => 'quitado'])->save();
            }

            return $recebimento->refresh();
        });
    }
}
